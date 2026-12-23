<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Api\AppConfigController;
use App\Http\Controllers\Api\HomeDepartmentController;
use App\Http\Controllers\Api\HomeSectionController;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Services\ImageThumb;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class StorefrontController extends Controller
{
    /**
     * GET /api/v2/storefront-init
     * Unified cached bootstrap payload for Next.js (appConfig, categories, brands,
     * departments, and resolved homepage product sections) in a single round-trip.
     */
    public function init(): JsonResponse
    {
        $payload = Cache::remember('api_v2_storefront_init', 300, function () {
            $version = Cache::remember('storefront_version', 3600, fn () => (string) (int) round(microtime(true) * 1000));
            $appConfig = app(AppConfigController::class)->index()->getData(true);
            $categories = app(CategoryController::class)->index()->getData(true);
            $brands = app(BrandController::class)->index()->getData(true);
            $departmentsData = app(HomeDepartmentController::class)->index()->getData(true);
            $sectionsData = app(HomeSectionController::class)->index()->getData(true);

            $rawSections = $sectionsData['sections'] ?? [];
            $sectionsWithProducts = [];

            foreach ($rawSections as $sec) {
                $products = $this->resolveSectionProducts($sec, $categories);
                $sectionsWithProducts[] = [
                    'section' => $sec,
                    'products' => $products,
                ];
            }

            // Fallback when no curated home sections have products: show up to 10 non-empty root categories
            $hasAnyProducts = collect($sectionsWithProducts)->contains(fn ($s) => !empty($s['products']));
            if (!$hasAnyProducts) {
                $sectionsWithProducts = [];
                foreach ($categories as $cat) {
                    if (($cat['parent'] ?? 0) !== 0) {
                        continue;
                    }
                    if (count($sectionsWithProducts) >= 10) {
                        break;
                    }
                    $catId = (int) $cat['id'];
                    $fallbackSec = [
                        'id' => -$catId,
                        'title' => $cat['name'],
                        'icon' => '',
                        'source_type' => 'category',
                        'source_id' => $catId,
                        'source_ids' => [$catId],
                        'product_ids' => [],
                        'products_limit' => 10,
                        'banner_url' => '',
                        'banner_link' => '',
                        'banner_url_web' => '',
                        'banner_link_web' => '',
                        'banners' => [],
                        'banners_web' => [],
                    ];
                    $products = $this->resolveSectionProducts($fallbackSec, $categories);
                    if (!empty($products)) {
                        $sectionsWithProducts[] = [
                            'section' => $fallbackSec,
                            'products' => $products,
                        ];
                    }
                }
            }

            return [
                'version' => $version,
                'appConfig' => $appConfig,
                'categories' => $categories,
                'brands' => $brands,
                'departments' => $departmentsData['departments'] ?? [],
                'sectionsWithProducts' => $sectionsWithProducts,
            ];
        });

        return response()
            ->json($payload)
            ->header('Cache-Control', 'public, max-age=60, s-maxage=300, stale-while-revalidate=600');
    }

    /**
     * GET /api/v2/category-sections?parent_id=17&per_page=8
     * Returns all non-empty direct subcategories with their preview products in one call.
     */
    public function categorySections(Request $request): JsonResponse
    {
        $parentId = (int) $request->query('parent_id', 0);
        $limit = min(max((int) $request->query('per_page', 8), 1), 24);

        if ($parentId <= 0) {
            return response()->json([]);
        }

        $sections = Cache::remember("api_v2_category_sections:{$parentId}:{$limit}", 300, function () use ($parentId, $limit) {
            $children = Category::query()
                ->where('is_active', true)
                ->where('parent_id', $parentId)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();

            if ($children->isEmpty()) {
                return [];
            }

            $productController = app(ProductController::class);
            $result = [];

            foreach ($children as $child) {
                $subRequest = Request::create('/api/v2/products', 'GET', [
                    'category' => (string) $child->id,
                    'per_page' => $limit,
                    'orderby' => 'popularity',
                    'order' => 'desc',
                ]);
                $products = $productController->index($subRequest)->getData(true);

                if (!empty($products)) {
                    $result[] = [
                        'category' => [
                            'id' => $child->id,
                            'name' => $child->name,
                            'name_en' => $child->name_en,
                            'slug' => $child->slug,
                            'parent' => $child->parent_id ?? 0,
                            'description' => $child->description,
                            'image' => $child->image_path ? [
                                'src' => Storage::disk('public')->url($child->image_path),
                                'thumbnail' => ImageThumb::url($child->image_path, 150),
                            ] : null,
                            'count' => count($products),
                        ],
                        'products' => $products,
                    ];
                }
            }

            return $result;
        });

        return response()
            ->json($sections)
            ->header('Cache-Control', 'public, max-age=60, s-maxage=300, stale-while-revalidate=600');
    }

    /**
     * يوسّع معرّفات الأقسام الرئيسية لتشمل جميع الأقسام الفرعية التابعة لها
     * حتى تجلب أقسام الرئيسية المنتجات المربوطة بالأقسام الفرعية.
     *
     * @param  int[]  $seedIds
     * @param  array<int, array<string, mixed>>  $categories
     * @return int[]
     */
    private function expandCategoryIds(array $seedIds, array $categories): array
    {
        $childrenByParent = [];
        foreach ($categories as $c) {
            $pid = (int) ($c['parent'] ?? 0);
            if ($pid > 0) {
                $childrenByParent[$pid][] = (int) $c['id'];
            }
        }

        $all = array_fill_keys($seedIds, true);
        $frontier = $seedIds;
        for ($depth = 0; $depth < 6 && !empty($frontier); $depth++) {
            $next = [];
            foreach ($frontier as $pid) {
                foreach ($childrenByParent[$pid] ?? [] as $cid) {
                    if (!isset($all[$cid])) {
                        $all[$cid] = true;
                        $next[] = $cid;
                    }
                }
            }
            $frontier = $next;
        }

        return array_keys($all);
    }

    private function resolveSectionProducts(array $section, array $categories = []): array
    {
        $limit = min(max((int) ($section['products_limit'] ?? 12), 1), 40);
        $query = [
            'per_page' => $limit,
            'stock_status' => 'instock',
            'orderby' => 'popularity',
            'order' => 'desc',
        ];

        $productIds = array_values(array_filter(array_map('intval', $section['product_ids'] ?? []), fn ($id) => $id > 0));
        if (!empty($productIds)) {
            $query['include'] = implode(',', $productIds);
        } else {
            $sourceType = (string) ($section['source_type'] ?? '');
            $sourceIds = array_values(array_filter(array_map('intval', $section['source_ids'] ?? []), fn ($id) => $id > 0));

            switch ($sourceType) {
                case 'category':
                    if (empty($sourceIds)) {
                        return [];
                    }
                    $expanded = !empty($categories) ? $this->expandCategoryIds($sourceIds, $categories) : $sourceIds;
                    $query['category'] = implode(',', $expanded);
                    break;
                case 'tag':
                    if (empty($sourceIds)) {
                        return [];
                    }
                    $query['tag'] = implode(',', $sourceIds);
                    break;
                case 'featured':
                    $query['featured'] = 'true';
                    break;
                case 'on_sale':
                    $query['on_sale'] = 'true';
                    break;
                case 'bestsellers':
                    break;
                default:
                    return [];
            }
        }

        $subRequest = Request::create('/api/v2/products', 'GET', $query);
        $data = app(ProductController::class)->index($subRequest)->getData(true);

        return is_array($data) ? $data : [];
    }
}
