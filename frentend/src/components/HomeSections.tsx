import { getTranslations } from "next-intl/server";
import type { HomeSection, Product } from "@/lib/types";
import { Link } from "@/i18n/navigation";
import HomeSectionProducts from "./HomeSectionProducts";
import SectionBannerCarousel from "./SectionBannerCarousel";

export interface HomeSectionWithProducts {
  section: HomeSection;
  products: Product[];
}

function slimCardProduct(p: Product): Product {
  return {
    id: p.id,
    name: p.name,
    name_en: p.name_en,
    slug: "",
    sku: null,
    barcode: null,
    unit: null,
    type: p.type,
    description: null,
    description_en: null,
    short_description: null,
    short_description_en: null,
    price: p.price,
    regular_price: p.regular_price,
    sale_price: p.sale_price,
    on_sale: p.on_sale,
    stock_status: p.stock_status,
    stock_quantity: p.stock_quantity,
    featured: p.featured,
    bundle_qty: p.bundle_qty,
    average_rating: p.average_rating,
    rating_count: p.rating_count,
    total_sales: p.total_sales,
    images: p.images.slice(0, 3),
    categories: p.categories.slice(0, 1).map((c) => ({ id: c.id, name: c.name, name_en: c.name_en, slug: "" })),
    tags: [],
    related_product_ids: [],
    brands: p.brands.slice(0, 1).map((b) => ({ id: b.id, name: b.name, name_en: b.name_en, slug: "", image: null })),
  };
}

export default async function HomeSections({ sections }: { sections: HomeSectionWithProducts[] }) {
  const visible = sections.filter((s) => s.products.length > 0);
  if (visible.length === 0) return null;
  const t = await getTranslations("home");

  return (
    <div>
      {visible.map(({ section, products }) => {
        const seeAllHref =
          section.source_type === "tag" && section.source_ids[0]
            ? `/browse?tag=${section.source_ids[0]}`
            : section.source_type === "category" && section.source_ids[0]
              ? `/browse?category=${section.source_ids[0]}`
              : "/browse";

        return (
          <section key={section.id} className="border-t border-navy-900/[0.05] py-9 sm:py-11">
            <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
              <SectionBannerCarousel banners={section.banners_web} title={section.title} />

              <div className="mb-5 flex items-center justify-between gap-3">
                <h2 className="flex items-center gap-2.5 text-lg font-extrabold text-navy-900 sm:text-2xl">
                  <span
                    aria-hidden
                    className="h-6 w-1 shrink-0 rounded-full bg-gradient-to-b from-gold-500 to-brand-600 sm:h-7"
                  />
                  {section.icon && <span aria-hidden>{section.icon}</span>}
                  {section.title}
                </h2>
                <Link
                  href={seeAllHref}
                  prefetch={false}
                  className="shrink-0 rounded-full border border-brand-200 bg-white px-3.5 py-1.5 text-xs font-bold text-brand-700 shadow-2xs transition hover:border-brand-600 hover:bg-brand-600 hover:text-white sm:text-sm"
                >
                  {t("seeAll")}
                </Link>
              </div>

              <HomeSectionProducts products={products.map(slimCardProduct)} />
            </div>
          </section>
        );
      })}
    </div>
  );
}
