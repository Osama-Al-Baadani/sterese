import { useTranslations } from "next-intl";
import { Link } from "@/i18n/navigation";
import { ShoppingBasket } from "lucide-react";

export default function PromoBanner() {
  const t = useTranslations("promo");

  return (
    <section className="py-12 sm:py-16">
      <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div className="relative overflow-hidden rounded-3xl border border-gold-500/25 bg-gradient-to-l from-navy-950 via-navy-900 to-[#143566] px-6 py-12 text-center text-white shadow-[0_20px_50px_-20px_rgba(11,21,40,0.45)] sm:px-12 sm:py-16">
          <div
            aria-hidden
            className="pointer-events-none absolute -top-24 -start-16 h-64 w-64 rounded-full bg-gold-500/15 blur-3xl"
          />
          <div
            aria-hidden
            className="pointer-events-none absolute -bottom-24 -end-16 h-64 w-64 rounded-full bg-brand-400/20 blur-3xl"
          />

          <div className="relative flex flex-col items-center gap-6">
            <span className="flex h-18 w-18 items-center justify-center rounded-2xl border border-gold-400/30 bg-gold-500/15 text-gold-400 shadow-inner">
              <ShoppingBasket className="h-9 w-9" aria-hidden />
            </span>
            <div>
              <h2 className="text-2xl font-black tracking-tight text-white sm:text-3xl">
                {t("bannerTitle")}
              </h2>
              <p className="mx-auto mt-3 max-w-md text-sm leading-relaxed text-navy-200 sm:text-base">
                {t("bannerBody")}
              </p>
            </div>
            <Link
              href="/browse"
              className="inline-flex items-center gap-2 rounded-full bg-gold-500 px-8 py-3.5 text-base font-extrabold text-navy-950 shadow-lg shadow-gold-500/25 transition hover:bg-gold-400 active:scale-[0.98]"
            >
              {t("bannerCta")}
            </Link>
          </div>
        </div>
      </div>
    </section>
  );
}
