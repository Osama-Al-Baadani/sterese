"use client";

import { memo } from "react";
import { useLocale, useTranslations } from "next-intl";
import { Languages } from "lucide-react";
import { usePathname, useRouter } from "@/i18n/navigation";

function LanguageSwitcher({ variant = "dark" }: { variant?: "dark" | "light" }) {
  const t = useTranslations("nav");
  const locale = useLocale();
  const pathname = usePathname();
  const router = useRouter();

  function toggle() {
    const next = locale === "ar" ? "en" : "ar";
    const query =
      typeof window !== "undefined"
        ? Object.fromEntries(new URLSearchParams(window.location.search))
        : {};
    router.replace({ pathname, query }, { locale: next });
  }

  const tone =
    variant === "light"
      ? "border-navy-900/12 bg-navy-900/[0.04] text-navy-900 hover:bg-navy-900/10"
      : "border-white/20 bg-white/10 text-white hover:bg-white/20";

  return (
    <button
      type="button"
      onClick={toggle}
      className={`flex shrink-0 items-center gap-1.5 rounded-full border px-3 py-2 text-xs font-bold transition ${tone}`}
      aria-label="Switch language"
    >
      <Languages className="h-4 w-4" aria-hidden />
      <span className="sm:hidden">{locale === "ar" ? "EN" : "AR"}</span>
      <span className="hidden sm:inline">{t("language")}</span>
    </button>
  );
}

export default memo(LanguageSwitcher);
