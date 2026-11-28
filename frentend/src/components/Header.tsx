import Image from "next/image";
import { Suspense } from "react";
import { getLocale, getTranslations } from "next-intl/server";
import { getAppConfig, getCategories } from "@/lib/api";
import { localizedName } from "@/lib/i18n-helpers";
import { Link } from "@/i18n/navigation";
import AccountIcon from "./AccountIcon";
import CartIcon from "./CartIcon";
import CategoryNavBar from "./CategoryNavBar";
import FavoriteIcon from "./FavoriteIcon";
import LanguageSwitcher from "./LanguageSwitcher";
import LocationButton from "./LocationButton";
import MobileBottomNav from "./MobileBottomNav";
import MobileCategoriesMenu from "./MobileCategoriesMenu";
import SearchBar from "./SearchBar";

export default async function Header() {
  const [{ deliveryZones }, categories, t, locale] = await Promise.all([
    getAppConfig(),
    getCategories(),
    getTranslations("nav"),
    getLocale(),
  ]);

  const searchKeywords = Array.from(
    new Set(
      categories
        .filter((c) => c.count > 0)
        .sort((a, b) => b.count - a.count)
        .slice(0, 14)
        .map((c) => localizedName(c, locale)),
    ),
  );

  return (
    <>
      <header className="sticky top-0 z-40 shadow-[0_8px_28px_-12px_rgba(11,21,40,0.35)]">
        <div className="relative border-b-2 border-gold-500/90">
          <div
            aria-hidden
            className="pointer-events-none absolute inset-0 bg-gradient-to-l from-navy-950 via-navy-900 to-[#14305c] backdrop-blur-md"
          />
          <div className="relative mx-auto flex max-w-7xl items-center gap-3.5 px-4 py-3 text-white sm:gap-4 sm:px-6 lg:px-8">
            {/* Localized store brand name for logo alt and title */}
            <Link href="/" className="group flex shrink-0 items-center gap-2.5">
              <span className="flex h-11 w-11 items-center justify-center rounded-xl bg-white p-1.5 shadow-md shadow-black/20 ring-1 ring-white/25 transition-transform duration-200 group-hover:scale-105">
                <Image src="/logo.png" alt={t("brandName")} width={32} height={32} priority />
              </span>
              <span className="hidden text-lg font-black tracking-tight text-white sm:inline">
                {t("brandName")}
              </span>
            </Link>

            <SearchBar keywords={searchKeywords} />

            <LocationButton deliveryZones={deliveryZones} />

            <Suspense fallback={null}>
              <div className="hidden md:block">
                <LanguageSwitcher />
              </div>
            </Suspense>

            <MobileCategoriesMenu categories={categories} locale={locale} />

            <div className="hidden items-center gap-1 md:flex">
              <AccountIcon />
              <FavoriteIcon />
              <CartIcon />
            </div>
          </div>
        </div>

        <CategoryNavBar categories={categories} locale={locale} />
      </header>

      <MobileBottomNav />
    </>
  );
}
