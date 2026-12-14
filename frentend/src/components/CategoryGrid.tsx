import { getTranslations } from "next-intl/server";
import { Link } from "@/i18n/navigation";
import CategoryGridRow from "./CategoryGridRow";

export interface DeptItem {
  id: number;
  label: string;
  imageUrl?: string | null;
  emoji?: string | null;
  isTag: boolean;
}

export default async function CategoryGrid({ items }: { items: DeptItem[] }) {
  if (items.length === 0) return null;
  const t = await getTranslations("home");

  return (
    <section className="relative overflow-hidden border-y border-navy-900/[0.04] bg-gradient-to-b from-slate-100/65 via-slate-50/40 to-white py-5 sm:py-11">
      {/* Subtle pearlescent light orbs so frosted glass cards refract real depth */}
      <div
        aria-hidden
        className="pointer-events-none absolute -top-20 start-1/4 h-56 w-72 rounded-full bg-sky-200/20 blur-3xl"
      />
      <div
        aria-hidden
        className="pointer-events-none absolute -bottom-20 end-1/4 h-56 w-72 rounded-full bg-brand-200/20 blur-3xl"
      />

      <div className="relative mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div className="mb-3.5 flex items-center justify-between gap-3 sm:mb-7">
          <h2 className="flex items-center gap-2.5 text-base font-extrabold text-navy-900 sm:text-2xl">
            <span
              aria-hidden
              className="h-5 w-1 shrink-0 rounded-full bg-gradient-to-b from-gold-500 to-brand-600 sm:h-7"
            />
            {t("shopByDepartment")}
          </h2>

          <Link
            href="/browse"
            prefetch={false}
            className="shrink-0 rounded-full border border-brand-200 bg-white px-3.5 py-1.5 text-xs font-bold text-brand-700 shadow-2xs transition hover:border-brand-600 hover:bg-brand-600 hover:text-white sm:text-sm"
          >
            {t("seeAll")}
          </Link>
        </div>

        <CategoryGridRow items={items} />
      </div>
    </section>
  );
}
