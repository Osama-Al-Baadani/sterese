<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\HomeDepartment;
use Illuminate\Http\JsonResponse;

class HomeDepartmentController extends Controller
{
    // GET /api/home-departments
    // Empty result means no admin curation yet — the app falls back to
    // showing root categories only.
// [من ضمن عمليات: الصفحة الرئيسية] | اسم الدالة: index | الرابط: GET /api/home-departments
// الوظيفة: جلب الأقسام الظاهرة في الصفحة الرئيسية مرتّبة حسب sort_order؛ وفي حال كانت فارغة يعرض التطبيق التصنيفات الرئيسية تلقائياً.
    public function index(): JsonResponse
    {
        $departments = HomeDepartment::where('visible', true)
            ->orderBy('sort_order')
            ->get()
            ->map(fn($d) => [
                'source_type' => $d->source_type,
                'id' => $d->category_id,
                'title' => $d->title,
                'icon' => $d->icon,
                'image_url' => $d->icon_image_url,
            ]);

        return response()->json(['departments' => $departments]);
    }
}
