<?php

namespace App\Http\Middleware;

use App\Models\ApiKey;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpFoundation\Response;

class VerifyApiKey
{
    public function handle(Request $request, Closure $next): Response
    {
        // الاستعلام على  المفاتيح من قاعده البيانات 
        $key = $request->getUser();
        $secret = $request->getPassword();

        if (!$key || !$secret) {
            return response()->json(['message' => 'API key required'], 401);
        }

        // كان قبل ينفذ الاستعلام مباشره 
        //   $apiKey = ApiKey::where('key', $key)->where('is_active', true)->first();
        // 1. البحث في الكاش السريع أولاً بدلاً من قاعدة البيانات
        $cacheKey = 'api_key_auth:' . hash('sha256', $key . ':' . $secret);
        $apiKeyId = Cache::get($cacheKey);
        // 2. إذا لم يكن في الكاش، نفحصه من قاعدة البيانات مرة واحدة ثم نحفظه لـ 30 دقيقة
        if (!$apiKeyId) {
            $apiKey = ApiKey::where('key', $key)->where('is_active', true)->first();

            if (!$apiKey || !Hash::check($secret, $apiKey->secret_hash)) {
                return response()->json(['message' => 'Invalid API key'], 401);
            }

            $apiKeyId = $apiKey->id;
            Cache::put($cacheKey, $apiKeyId, now()->addMinutes(30));
        }
        // 3. تحديث last_used_at مرة واحدة كل 15 دقيقة فقط لمنع قفل الصف
        if (Cache::add("api_key_last_used:{$apiKeyId}", true, now()->addMinutes(15))) {
            ApiKey::where('id', $apiKeyId)->update(['last_used_at' => now()]);
        }
        return $next($request);
    }
}
