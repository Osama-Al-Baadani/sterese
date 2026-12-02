"use client";

import { useParams } from "next/navigation";
import { Gift, Star } from "lucide-react";
import { useLocale, useTranslations } from "next-intl";
import Breadcrumbs from "@/components/Breadcrumbs";
import FavoriteButton from "@/components/FavoriteButton";
import ProductGallery from "@/components/ProductGallery";
import ProductVariationsBox from "@/components/ProductVariationsBox";
import ShareButton from "@/components/ShareButton";
import { bundleLabel, stripHtml } from "@/lib/format";
import { localizedName } from "@/lib/i18n-helpers";
import { getPreviewProduct } from "@/lib/product-preview-cache";
import type { StoreSettings } from "@/lib/types";

const FALLBACK_STORE_SETTINGS: StoreSettings = {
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

const EMPTY_QTY_LIMITS: Record<string, number> = {};

function ProductContentSkeleton() {
  return (
    <main className="flex-1" aria-busy="true">
      <div className="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <div className="mb-6 flex items-center gap-2">
          <div className="h-3.5 w-14 animate-pulse rounded bg-navy-900/10" />
          <div className="h-3.5 w-3 animate-pulse rounded bg-navy-900/5" />
          <div className="h-3.5 w-24 animate-pulse rounded bg-navy-900/10" />
          <div className="h-3.5 w-3 animate-pulse rounded bg-navy-900/5" />
          <div className="h-3.5 w-40 animate-pulse rounded bg-navy-900/10" />
        </div>

        <div className="grid grid-cols-1 gap-10 lg:grid-cols-2">
          <div>
            <div className="aspect-square w-full animate-pulse rounded-2xl border border-navy-900/5 bg-slate-100" />
            <div className="mt-3 flex gap-2.5">
              {Array.from({ length: 4 }).map((_, i) => (
                <div
                  key={i}
                  className="h-16 w-16 animate-pulse rounded-xl border border-navy-900/5 bg-slate-100"
                />
              ))}
            </div>
          </div>

          <div className="space-y-4">
            <div className="flex items-start justify-between gap-3">
              <div className="flex-1 space-y-2.5">
                <div className="h-4 w-24 animate-pulse rounded bg-brand-600/20" />
                <div className="h-8 w-4/5 animate-pulse rounded-lg bg-navy-900/10" />
                <div className="h-7 w-2/5 animate-pulse rounded-lg bg-navy-900/10" />
              </div>
              <div className="flex shrink-0 gap-2">
                <div className="h-10 w-10 animate-pulse rounded-full bg-slate-100" />
                <div className="h-10 w-10 animate-pulse rounded-full bg-slate-100" />
              </div>
            </div>

            <div className="mt-5 h-9 w-36 animate-pulse rounded-lg bg-navy-900/15" />
            <div className="h-4 w-24 animate-pulse rounded bg-brand-600/20" />
            <div className="mt-6 h-12 max-w-sm animate-pulse rounded-full bg-brand-600/25" />

            <div className="space-y-2.5 pt-4">
              <div className="h-4 w-full animate-pulse rounded bg-navy-900/10" />
              <div className="h-4 w-11/12 animate-pulse rounded bg-navy-900/10" />
              <div className="h-4 w-3/4 animate-pulse rounded bg-navy-900/10" />
            </div>
          </div>
        </div>
      </div>
    </main>
  );
}

export default function ProductLoading() {
  const params = useParams<{ id?: string }>();
  const locale = useLocale();
  const t = useTranslations("product");
  const tNav = useTranslations("nav");

  const productId = Number(params?.id);
  const product = getPreviewProduct(productId);

  if (!product) {
    return <ProductContentSkeleton />;
  }

  const rating = Number(product.average_rating);
  const category = product.categories[0];
  const bundle = bundleLabel(product.bundle_qty);
  const name = localizedName(product, locale);
  const brandName = product.brands[0] ? localizedName(product.brands[0], locale) : null;
  const shortDesc = stripHtml(
    locale === "en"
      ? product.short_description_en || product.short_description
      : product.short_description || product.short_description_en,
  );
  const fullDesc = stripHtml(
    locale === "en"
      ? product.description_en || product.description
      : product.description || product.description_en,
  );

  return (
    <main className="flex-1">
      <div className="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <Breadcrumbs
          items={[
            { label: tNav("home"), href: "/" },
            ...(category ? [{ label: localizedName(category, locale), href: `/browse?category=${category.id}` }] : []),
            { label: name },
          ]}
        />

        <div className="grid grid-cols-1 gap-10 lg:grid-cols-2">
          <ProductGallery images={product.images} name={name} bundle={bundle} />

          <div>
            <div className="flex items-start justify-between gap-3">
              <div>
                {brandName && <p className="mb-1 text-sm font-medium text-brand-600">{brandName}</p>}
                <h1 className="text-2xl font-extrabold text-navy-900 sm:text-3xl">{name}</h1>
              </div>
              <div className="flex shrink-0 gap-2">
                <ShareButton title={name} />
                <FavoriteButton productId={product.id} />
              </div>
            </div>

            <div className="mt-3 flex items-center gap-4 text-sm text-navy-500">
              {rating > 0 && (
                <span className="flex items-center gap-1">
                  <Star className="h-4 w-4 fill-gold-500 text-gold-500" aria-hidden />
                  {rating.toFixed(1)} ({t("ratings", { count: product.rating_count })})
                </span>
              )}
              {product.sku && <span>SKU: {product.sku}</span>}
            </div>

            <ProductVariationsBox
              product={product}
              storeSettings={FALLBACK_STORE_SETTINGS}
              productQtyLimits={EMPTY_QTY_LIMITS}
            />

            {bundle && (
              <div className="mt-4 flex items-center gap-2 rounded-xl bg-gradient-to-l from-emerald-600 to-emerald-500 px-3.5 py-2 text-white">
                <Gift className="h-[18px] w-[18px] shrink-0" aria-hidden />
                <span className="text-sm font-bold">
                  {t("bundleOffer", {
                    bundle,
                    buy: product.bundle_qty! - 1 === 1 ? t("one") : String(product.bundle_qty! - 1),
                    total: product.bundle_qty!,
                  })}
                </span>
              </div>
            )}

            {shortDesc && (
              <p className="mt-4 leading-7 text-navy-700">
                {shortDesc}
              </p>
            )}

            {fullDesc && (
              <div className="mt-10 border-t border-navy-900/10 pt-6">
                <h2 className="mb-3 text-lg font-bold text-navy-900">{t("details")}</h2>
                <div className="leading-7 whitespace-pre-line text-navy-700">
                  {fullDesc}
                </div>
              </div>
            )}
          </div>
        </div>
      </div>
    </main>
  );
}
