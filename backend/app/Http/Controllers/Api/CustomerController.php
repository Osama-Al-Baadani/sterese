<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\AuthorizesCustomer;
use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\CustomerAddress;
use App\Models\CustomerAuthToken;
use App\Models\Order;
use App\Models\WelcomeOfferClaim;
use App\Services\FcmService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/*
 * الملف: CustomerController.php
 * العمليات داخل الملف (14 عملية API + دالة مساعدة):
 * 1. إدارة حساب العميل: findByPhone, createCustomer, getCustomer, updateCustomer, deleteCustomer
 * 2. المحفظة الإلكترونية: walletBalance, walletCredit, walletDebit
 * 3. إشعارات الجوال (FCM): saveFcmToken
 * 4. العرض الترحيبي والكوبونات: welcomeOffer, generateWelcomeCoupon
 * 5. الطلبات القديمة في WooCommerce: woo, getOrder, updateOrderItems, cancelOrder
 */
class CustomerController extends Controller
{
    use AuthorizesCustomer;

    // ── 1. إدارة حساب العميل (Account & Profile) ───────────────────────────────

    // [من ضمن عمليات: إدارة حساب العميل] | اسم الدالة: findByPhone | الرابط: GET /api/customers/find?phone=05xxxxxxxx
    // الوظيفة: البحث عن عميل برقم الجوال بعد توحيد صيغته؛ تُرجع البيانات الكاملة لصاحب الرقم فقط، أو حالة الطلبات السابقة لغيره لحماية الخصوصية.
    public function findByPhone(Request $request)
    {
        $phone = $request->query('phone');
        if (!$phone) {
            return response()->json(['message' => 'phone required'], 422);
        }

        $normalized = preg_replace('/^(00966|\+966|0)/', '', $phone);
        $localPhone = "0$normalized";

        $hasOrders = Order::whereIn('status', ['paid', 'shipped', 'delivered', 'confirmed', 'cod'])
            ->where('customer_phone', 'like', "%$normalized")
            ->exists();

        $ownerPhone = $this->verifiedPhone($request);
        $isOwner = $ownerPhone !== null
            && static::normalizePhoneForAuth($ownerPhone) === static::normalizePhoneForAuth($localPhone);

        $customer = Customer::where('phone', $localPhone)->first();

        if ($customer && !$isOwner) {
            return response()->json([
                'has_previous_orders' => $hasOrders || $customer->has_previous_orders,
            ]);
        }

        if ($customer) {
            $data = $customer->toApiArray();
            $data['has_previous_orders'] = $hasOrders || $customer->has_previous_orders;
            return response()->json($data);
        }

        if ($hasOrders) {
            return response()->json(['has_previous_orders' => true]);
        }

        return response()->json(null);
    }

    // [من ضمن عمليات: إدارة حساب العميل] | اسم الدالة: createCustomer | الرابط: POST /api/customers
    // الوظيفة: إنشاء حساب عميل جديد بعد التحقق من البيانات والتأكد من عدم تسجيل رقم الجوال مسبقاً.
    public function createCustomer(Request $request)
    {
        $data = $request->validate([
            'first_name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'email' => 'nullable|email|max:255',
        ]);

        $existing = Customer::where('phone', $data['phone'])->first();
        if ($existing) {
            return response()->json(['code' => 'customer_exists', 'message' => 'الحساب موجود مسبقاً'], 400);
        }

        $customer = Customer::create($data);
        return response()->json($customer->toApiArray(), 201);
    }

    // [من ضمن عمليات: إدارة حساب العميل] | اسم الدالة: getCustomer | الرابط: GET /api/customers/{id}
    // الوظيفة: جلب بيانات الملف الشخصي للعميل بعد التحقق من هويته.
    public function getCustomer(Request $request, int $id)
    {
        $this->authorizeCustomer($request, $id);

        $customer = Customer::find($id);
        if (!$customer) {
            return response()->json(['message' => 'العميل غير موجود'], 404);
        }

        return response()->json($customer->toApiArray());
    }

    // [من ضمن عمليات: إدارة حساب العميل] | اسم الدالة: updateCustomer | الرابط: PUT /api/customers/{id}
    // الوظيفة: تحديث بيانات العميل الشخصية (الاسم الأول، الاسم الأخير، البريد الإلكتروني) بعد التحقق من هويته.
    public function updateCustomer(Request $request, int $id)
    {
        $this->authorizeCustomer($request, $id);

        $customer = Customer::find($id);
        if (!$customer) {
            return response()->json(['message' => 'العميل غير موجود'], 404);
        }

        $data = $request->validate([
            'first_name' => 'sometimes|string|max:255',
            'last_name' => 'sometimes|nullable|string|max:255',
            'email' => 'sometimes|nullable|email|max:255',
        ]);

        $customer->update($data);

        return response()->json($customer->fresh()->toApiArray());
    }

    // [من ضمن عمليات: إدارة حساب العميل] | اسم الدالة: deleteCustomer | الرابط: DELETE /api/customers/{id}
    // الوظيفة: حذف حساب العميل نهائياً مع مسح توكنات الدخول، العناوين المحفوظة، ورمز الإشعارات (متوافق مع شروط App Store).
    public function deleteCustomer(Request $request, int $id)
    {
        $this->authorizeCustomer($request, $id);

        $customer = Customer::find($id);
        if (!$customer) {
            return response()->json(['message' => 'العميل غير موجود'], 404);
        }

        CustomerAuthToken::where('customer_id', $id)->delete();
        CustomerAddress::where('phone', $customer->phone)->delete();
        DB::table('customer_fcm_tokens')->where('phone', $customer->phone)->delete();
        $customer->delete();

        return response()->json(['ok' => true]);
    }

    // ── 2. المحفظة الإلكترونية (Wallet) ─────────────────────────────────────────

    // [من ضمن عمليات: المحفظة الإلكترونية] | اسم الدالة: walletBalance | الرابط: GET /api/wallet/{id}
    // الوظيفة: الاستعلام عن الرصيد الحالي لمحفظة العميل بعد التحقق من هويته.
    public function walletBalance(Request $request, int $id)
    {
        $this->authorizeCustomer($request, $id);

        $customer = Customer::find($id);
        if (!$customer) {
            return response()->json(['message' => 'العميل غير موجود'], 404);
        }

        return response()->json(['balance' => $customer->wallet_balance]);
    }

    // [من ضمن عمليات: المحفظة الإلكترونية] | اسم الدالة: walletCredit | الرابط: POST /api/wallet/{id}/credit
    // الوظيفة: إضافة رصيد إلى محفظة العميل وإرسال إشعار فوري لجواله عبر Firebase بالرصيد الجديد.
    public function walletCredit(Request $request, int $id)
    {
        $this->authorizeCustomer($request, $id);
        $request->validate(['amount' => 'required|numeric|min:0.01', 'note' => 'nullable|string']);

        $customer = Customer::find($id);
        if (!$customer) {
            return response()->json(['message' => 'العميل غير موجود'], 404);
        }

        $customer->increment('wallet_balance', $request->amount);
        $balance = $customer->fresh()->wallet_balance;

        $fcmToken = DB::table('customer_fcm_tokens')->where('phone', $customer->phone)->value('fcm_token');
        if ($fcmToken) {
            rescue(fn() => (new FcmService())->sendToDevice(
                $fcmToken,
                '💰 تم إضافة رصيد للمحفظة',
                "تمت إضافة {$request->amount} ر.س إلى محفظتك. رصيدك الحالي: {$balance} ر.س",
                ['type' => 'wallet', 'route' => '/profile'],
            ));
        }

        return response()->json(['balance' => $balance]);
    }

    // [من ضمن عمليات: المحفظة الإلكترونية] | اسم الدالة: walletDebit | الرابط: POST /api/wallet/{id}/debit
    // الوظيفة: الخصم من رصيد محفظة العميل بعد التحقق من هويته ومن كفاية الرصيد.
    public function walletDebit(Request $request, int $id)
    {
        $this->authorizeCustomer($request, $id);
        $request->validate(['amount' => 'required|numeric|min:0.01', 'note' => 'nullable|string']);

        $customer = Customer::find($id);
        if (!$customer) {
            return response()->json(['message' => 'العميل غير موجود'], 404);
        }

        if ($customer->wallet_balance < $request->amount) {
            return response()->json(['message' => 'الرصيد غير كافٍ'], 422);
        }

        $customer->decrement('wallet_balance', $request->amount);

        return response()->json(['balance' => $customer->fresh()->wallet_balance]);
    }

    // ── 3. إشعارات الجوال (Push Notifications - FCM) ───────────────────────────

    // [من ضمن عمليات: إشعارات الجوال (FCM)] | اسم الدالة: saveFcmToken | الرابط: POST /api/fcm-token
    // الوظيفة: حفظ أو تحديث رمز إشعارات Firebase لجهاز العميل وربطه برقم جواله بعد التحقق من ملكية الرقم.
    public function saveFcmToken(Request $request)
    {
        $request->validate([
            'phone' => 'required|string',
            'fcm_token' => 'required|string',
        ]);

        $this->authorizeCustomerPhone($request, $request->phone);

        DB::table('customer_fcm_tokens')->updateOrInsert(
            ['phone' => $request->phone],
            ['fcm_token' => $request->fcm_token, 'updated_at' => now(), 'created_at' => now()],
        );

        return response()->json(['ok' => true]);
    }

    // ── 4. العرض الترحيبي والكوبونات (Welcome Offer) ────────────────────────────

    // [من ضمن عمليات: العرض الترحيبي والكوبونات] | اسم الدالة: welcomeOffer | الرابط: GET /api/welcome-offer
    // الوظيفة: جلب حالة وتفاصيل العرض الترحيبي للعملاء الجدد (نسبة/قيمة الخصم، الحد الأدنى، مدة الصلاحية، أو بيانات الهدية).
    public function welcomeOffer()
    {
        $s = AppSetting::current();
        if (!$s->welcome_offer_active) {
            return response()->json(['active' => false]);
        }

        return response()->json([
            'active' => true,
            'type' => $s->welcome_offer_type,
            'discount_percent' => $s->welcome_offer_discount_percent,
            'discount_amount' => $s->welcome_offer_discount_amount,
            'min_order' => $s->welcome_offer_discount_min_order,
            'expiry_days' => $s->welcome_offer_expiry_days,
            'gift_product_id' => $s->welcome_offer_gift_product_id,
            'gift_product_name' => $s->welcome_offer_gift_product_name,
            'gift_image' => $s->welcome_offer_gift_image,
        ]);
    }

    // [من ضمن عمليات: العرض الترحيبي والكوبونات] | اسم الدالة: generateWelcomeCoupon | الرابط: POST /api/welcome-offer/generate-coupon
    // الوظيفة: توليد كوبون خصم ترحيبي محلي فريد (WELCOME-...) صالح للاستخدام مرة واحدة فقط لكل رقم جوال.
    public function generateWelcomeCoupon(Request $request)
    {
        $request->validate(['phone' => 'nullable|string|max:20']);

        $s = AppSetting::current();
        if (!$s->welcome_offer_active || !in_array($s->welcome_offer_type, ['discount', 'fixed_discount'])) {
            return response()->json(['message' => 'offer not active'], 422);
        }

        $phone = $request->phone;

        if ($phone && WelcomeOfferClaim::where('phone', $phone)->exists()) {
            return response()->json(['message' => 'سبق أن استخدمت العرض الترحيبي'], 422);
        }

        $isFixed = $s->welcome_offer_type === 'fixed_discount';
        $code = 'WELCOME-' . strtoupper(Str::random(8));
        $expiry = now()->addDays($s->welcome_offer_expiry_days);

        Coupon::create([
            'code' => $code,
            'description' => 'كوبون العرض الترحيبي',
            'type' => $isFixed ? 'fixed' : 'percent',
            'amount' => $isFixed ? $s->welcome_offer_discount_amount : $s->welcome_offer_discount_percent,
            'min_order_value' => $s->welcome_offer_discount_min_order > 0 ? $s->welcome_offer_discount_min_order : null,
            'usage_limit' => 1,
            'usage_limit_per_customer' => 1,
            'expires_at' => $expiry,
            'is_active' => true,
        ]);

        if ($phone) {
            try {
                WelcomeOfferClaim::create(['phone' => $phone, 'coupon_code' => $code]);
            } catch (QueryException $e) {
                return response()->json(['message' => 'سبق أن استخدمت العرض الترحيبي'], 422);
            }
        }

        return response()->json([
            'code' => $code,
            'type' => $isFixed ? 'fixed_discount' : 'discount',
            'percent' => $s->welcome_offer_discount_percent,
            'amount' => $s->welcome_offer_discount_amount,
            'expires_at' => $expiry->format('Y-m-d'),
            'min_order' => $s->welcome_offer_discount_min_order,
        ]);
    }

    // ── 5. الطلبات القديمة في WooCommerce (Legacy Orders) ──────────────────────

    // [من ضمن عمليات: الطلبات القديمة في WooCommerce] | اسم الدالة: woo | النوع: دالة مساعدة داخلية (private)
    // الوظيفة: تجهيز عميل HTTP متصل بواجهة WooCommerce API بصيغة JSON لخدمة الطلبات القديمة فقط.
    private function woo(): PendingRequest
    {
        return Http::withBasicAuth(
            config('services.woocommerce.key'),
            config('services.woocommerce.secret')
        )->baseUrl(rtrim(config('services.woocommerce.url'), '/') . '/wp-json/wc/v3/')
            ->asJson();
    }

    // [من ضمن عمليات: الطلبات القديمة في WooCommerce] | اسم الدالة: getOrder | الرابط: GET /api/orders/{id}
    // الوظيفة: جلب تفاصيل طلب قديم مسجل في WooCommerce بعد التحقق من ملكيته محلياً وتحديث حالته من لوحة التحكم.
    public function getOrder(Request $request, $id)
    {
        $local = Order::where('woo_order_id', (string) $id)->first();
        if (!$local) {
            return response()->json(['message' => 'الطلب غير موجود'], 404);
        }
        $this->authorizeCustomerPhone($request, $local->customer_phone);

        $res = $this->woo()->get("orders/$id");
        $data = $res->json();

        if ($local->delivery_status) {
            $data['status'] = $local->delivery_status;
        }

        return response()->json($data, $res->status());
    }

    // [من ضمن عمليات: الطلبات القديمة في WooCommerce] | اسم الدالة: updateOrderItems | الرابط: PUT /api/orders/{id}/items
    // الوظيفة: تعديل كميات المنتجات في طلب قديم على WooCommerce (جعل الكمية 0 يحذف المنتج) بعد التحقق من ملكية الطلب.
    public function updateOrderItems($id, Request $request)
    {
        $local = Order::where('woo_order_id', (string) $id)->first();
        if (!$local) {
            return response()->json(['message' => 'الطلب غير موجود'], 404);
        }
        $this->authorizeCustomerPhone($request, $local->customer_phone);

        $res = $this->woo()->put("orders/$id", [
            'line_items' => $request->input('line_items', []),
        ]);

        return response()->json($res->json(), $res->status());
    }

    // [من ضمن عمليات: الطلبات القديمة في WooCommerce] | اسم الدالة: cancelOrder | الرابط: DELETE /api/orders/{id}
    // الوظيفة: إلغاء طلب قديم على WooCommerce وتحويل حالته إلى cancelled بعد التحقق من ملكية الطلب.
    public function cancelOrder(Request $request, $id)
    {
        $local = Order::where('woo_order_id', (string) $id)->first();
        if (!$local) {
            return response()->json(['message' => 'الطلب غير موجود'], 404);
        }
        $this->authorizeCustomerPhone($request, $local->customer_phone);

        $res = $this->woo()->put("orders/$id", ['status' => 'cancelled']);

        return response()->json($res->json(), $res->status());
    }
}