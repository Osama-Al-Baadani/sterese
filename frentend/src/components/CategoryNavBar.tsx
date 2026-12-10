"use client";

import { useMemo, useState } from "react";
import { ChevronDown } from "lucide-react";
import { useTranslations } from "next-intl";
import { buildCategoryIndex } from "@/lib/category-tree";
import { localizedName } from "@/lib/i18n-helpers";
import { Link } from "@/i18n/navigation";
import type { Category } from "@/lib/types";

export default function CategoryNavBar({ categories, locale }: { categories: Category[]; locale: string }) {
  const t = useTranslations("nav");
  const [openId, setOpenId] = useState<number | null>(null);

  const tree = useMemo(() => buildCategoryIndex(categories), [categories]);
  const roots = tree.roots;

  if (roots.length === 0) return null;

  const openKids = openId !== null ? tree.getChildren(openId) : [];

  return (
    <nav
      className="relative z-30 hidden border-b border-navy-900/[0.07] bg-white/95 backdrop-blur-md md:block"
      onMouseLeave={() => setOpenId(null)}
    >
      <div className="mx-auto flex max-w-7xl items-center gap-1.5 overflow-x-auto px-4 py-2 text-sm font-semibold text-navy-700 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden sm:px-6 lg:px-8">
        <Link
          href="/"
          prefetch={true}
          className="whitespace-nowrap rounded-full px-3 py-1.5 transition hover:bg-brand-50 hover:text-brand-700"
        >
          {t("home")}
        </Link>
