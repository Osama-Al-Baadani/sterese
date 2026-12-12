import { cache } from "react";
import { backendFetch } from "./backend";
import { descendantIds } from "./category-tree";
import type { AppConfig, Brand, Category, HomeDepartment, HomeSection, Product, StoreSettings } from "./types";

const DEFAULT_STORE_SETTINGS: StoreSettings = {
  delivery_fee: 0,
  free_shipping_threshold: 0,
  min_order_value: 0,
  whatsapp_phone: "",
  support_phone: "",
  support_email: "",
  working_hours_weekday: "",
  working_hours_friday: "",
  announcement_active: false,
  announcement_text: "",
  badges: [],
  free_delivery_near_branch: {
    enabled: false,
    branch_lat: 24.598,
    branch_lng: 46.639308,
    radius_km: 5,
    fee: 0,
    free_threshold: null,
  },
  cod: { enabled: false, fee_enabled: false, fee_amount: 0 },
  default_max_qty: 10,
};

const EMPTY_APP_CONFIG: AppConfig = {
  webCarouselBanners: [],
  gridTileBanners: [],
  gridStackBanners: [],
  promoCards: [],
  promoBottomCards: [],
  storeSettings: DEFAULT_STORE_SETTINGS,
  deliveryZones: [],
  faqs: [],
  policies: {},
  productQtyLimits: {},
};

/**
 * The site is only as good as the admin-managed content behind it, but it
 * still has to render something reasonable if the backend is briefly
 * unreachable (e.g. a deploy in progress) — every read here fails soft
 * into an empty/default shape instead of crashing the page.
 */
const MEM_TTL_MS = 60_000;
let appConfigCache: { data: AppConfig; at: number } | null = null;
let categoriesCache: { data: Category[]; at: number } | null = null;
const productCache = new Map<number, { data: Product; at: number }>();

export const getAppConfig = cache(async (): Promise<AppConfig> => {
  if (appConfigCache && Date.now() - appConfigCache.at < MEM_TTL_MS) {
    return appConfigCache.data;
  }
  try {
    const data = await backendFetch<Record<string, unknown>>("app-config", { revalidate: 300 });
    const normalized: AppConfig = {
      webCarouselBanners: (data.webCarouselBanners as AppConfig["webCarouselBanners"]) ?? [],
      gridTileBanners: (data.gridTileBanners as AppConfig["gridTileBanners"]) ?? [],
      gridStackBanners: (data.gridStackBanners as AppConfig["gridStackBanners"]) ?? [],
      promoCards: (data.promoCards as AppConfig["promoCards"]) ?? [],
      promoBottomCards: (data.promoBottomCards as AppConfig["promoBottomCards"]) ?? [],
      storeSettings: { ...DEFAULT_STORE_SETTINGS, ...(data.storeSettings as Partial<StoreSettings>) },
      deliveryZones: (data.deliveryZones as AppConfig["deliveryZones"]) ?? [],
      faqs: (data.faqs as AppConfig["faqs"]) ?? [],
      policies: (data.policies as AppConfig["policies"]) ?? {},
      productQtyLimits: (data.productQtyLimits as AppConfig["productQtyLimits"]) ?? {},
    };
    appConfigCache = { data: normalized, at: Date.now() };
    return normalized;
  } catch {
    return appConfigCache?.data ?? EMPTY_APP_CONFIG;
  }
});

export const getCategories = cache(async (): Promise<Category[]> => {
  if (categoriesCache && Date.now() - categoriesCache.at < MEM_TTL_MS) {
    return categoriesCache.data;
  }
  try {
    const data = await backendFetch<Category[]>("v2/categories", { v2Auth: true, revalidate: 300 });
    const list = Array.isArray(data) ? data : [];
    if (list.length > 0) {
      categoriesCache = { data: list, at: Date.now() };
    }
    return list;
  } catch {
    return categoriesCache?.data ?? [];
  }
});

export async function getBrands(): Promise<Brand[]> {
  try {
    const data = await backendFetch<Brand[]>("v2/brands", { v2Auth: true, revalidate: 300 });
    return Array.isArray(data) ? data : [];
  } catch {
    return [];
  }
}

// Empty result means no admin curation yet — the homepage department grid
// falls back to root categories only.
export async function getHomeDepartments(): Promise<HomeDepartment[]> {
  try {
    const data = await backendFetch<{ departments: HomeDepartment[] }>("home-departments", { revalidate: 300 });
    const list = data.departments ?? [];
    return list.filter((d) => d.id > 0);
  } catch {
    return [];
  }
}

// Same admin-curated homepage blocks already live in the app — a product
// carousel per section (category/tag/bestsellers/featured), each with its
// own optional banner.
export async function getHomeSections(): Promise<HomeSection[]> {
  try {
    const data = await backendFetch<{ sections: HomeSection[] }>("home-sections", { revalidate: 300 });
    return data.sections ?? [];
  } catch {
    return [];
  }
}

/** Resolves a home section's actual product list — a manual product_ids
 * pick always wins (matches the admin form: it's only offered as an
 * override on top of category/tag sources), otherwise falls back to the
 * section's source_type. A category source expands to its descendants too
 * (same rule as /browse) — a parent category picked here otherwise shows
 * nothing, since products sit on its leaf children. Out-of-stock products
 * are excluded outright here (unlike /browse, which still lists them, just
 * pushed last) — the homepage is a curated shop-window, not a search
 * result, so there's no reason to promote something a customer can't buy. */
export async function getHomeSectionProducts(section: HomeSection, categories: Category[]): Promise<Product[]> {
  if (section.product_ids.length > 0) {
    return getProducts({ include: section.product_ids.join(","), perPage: section.products_limit, inStockOnly: true });
  }
  switch (section.source_type) {
    case "category": {
      if (section.source_ids.length === 0) return [];
      const ids = new Set<number>();
      for (const id of section.source_ids) {
        for (const d of descendantIds(categories, id)) ids.add(d);
      }
      return getProducts({
        category: Array.from(ids).join(","),
        perPage: section.products_limit,
        inStockOnly: true,
      });
    }
    case "tag":
      return section.source_ids.length > 0
        ? getProducts({ tag: section.source_ids.join(","), perPage: section.products_limit, inStockOnly: true })
        : [];
    case "bestsellers":
      return getProducts({ orderby: "popularity", order: "desc", perPage: section.products_limit, inStockOnly: true });
    case "featured":
      return getProducts({ featured: true, perPage: section.products_limit, inStockOnly: true });
    default:
      return [];
  }
}

export interface ProductFilters {
  category?: string;
  tag?: string;
  brand?: string;
  search?: string;
  /** Comma-separated product IDs — restricts results to exactly these
   * products (e.g. for rendering a saved favorites list). */
  include?: string;
  orderby?: "popularity" | "date" | "price" | "sort_order";
  order?: "asc" | "desc";
  onSale?: boolean;
  featured?: boolean;
  minPrice?: number;
  maxPrice?: number;
  inStockOnly?: boolean;
  page?: number;
  perPage?: number;
  fresh?: boolean;
}

export async function getProducts(filters: ProductFilters = {}): Promise<Product[]> {
  try {
    const data = await backendFetch<Product[]>("v2/products", {
      v2Auth: true,
      query: {
        category: filters.category,
        tag: filters.tag,
        "pwb-brand": filters.brand,
        search: filters.search,
        include: filters.include,
        orderby: filters.orderby ?? "popularity",
        order: filters.order ?? "desc",
        on_sale: filters.onSale ? "true" : undefined,
        featured: filters.featured ? "true" : undefined,
        min_price: filters.minPrice,
        max_price: filters.maxPrice,
        stock_status: filters.inStockOnly ? "instock" : undefined,
        page: filters.page ?? 1,
        per_page: filters.perPage ?? 24,
      },
      // Search results change often and are cheap to refetch — skip ISR caching for them.
      revalidate: filters.search || filters.fresh ? false : 300,
    });
    const list = Array.isArray(data) ? data : [];
    const now = Date.now();
    for (const p of list) {
      if (p && typeof p.id === "number") {
        if (productCache.size >= 500) {
          const firstKey = productCache.keys().next().value;
          if (firstKey !== undefined) productCache.delete(firstKey);
        }
        productCache.set(p.id, { data: p, at: now });
      }
    }
    return list;
  } catch {
    return [];
  }
}

/**
 * Pulls the WHOLE catalog matching `filters`, one page at a time.
 * sitemap.ts and the Google Merchant feed route both need every product
 * rather than one page. Deliberately sequential, not concurrent, despite
 * looking like the obvious thing to parallelize — measured directly
 * against the production server (2 vCPUs, shared with PHP-FPM/MySQL/
 * Meilisearch/this same Node process): firing requests concurrently made
 * each one slower (contention on 2 cores), so 5-concurrent finished a
 * batch in MORE wall-clock time than 5 sequential, not less. Sequential
 * at ~0.35-0.5s/page was never the real problem — see next.config.ts's
 * staticPageGenerationTimeout for the actual fix (the 60s default was
 * just barely too tight for this catalog's ~174 pages, not a
 * fundamentally slow fetch).
 */
export async function getAllProducts(
  filters: Omit<ProductFilters, "page" | "perPage"> = {},
  { maxPages = 300 }: { maxPages?: number } = {},
): Promise<Product[]> {
  const perPage = 100;
  const all: Product[] = [];
  for (let page = 1; page <= maxPages; page++) {
    const products = await getProducts({ ...filters, perPage, page });
    if (products.length === 0) break;
    all.push(...products);
    if (products.length < perPage) break;
  }
  return all;
}

export const getProduct = cache(async (id: number): Promise<Product | null> => {
  const cached = productCache.get(id);
  if (cached && Date.now() - cached.at < MEM_TTL_MS) {
    return cached.data;
  }
  try {
    const product = await backendFetch<Product>(`v2/products/${id}`, { v2Auth: true, revalidate: 300 });
    if (product) {
      if (productCache.size >= 500) {
        const firstKey = productCache.keys().next().value;
        if (firstKey !== undefined) productCache.delete(firstKey);
      }
      productCache.set(id, { data: product, at: Date.now() });
    }
    return product;
  } catch {
    return null;
  }
});
