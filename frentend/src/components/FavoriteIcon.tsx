"use client";

import { useTranslations } from "next-intl";
import { Link } from "@/i18n/navigation";
import { Heart } from "lucide-react";
import { useFavoritesCount } from "@/lib/favorites-context";

export default function FavoriteIcon() {
  const tNav = useTranslations("nav");
  const count = useFavoritesCount();

  return (
    <Link
      href="/favorites"
      className="relative flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-navy-900 transition hover:bg-navy-900/10"
      aria-label={tNav("favorites")}
    >
      <Heart className="h-5 w-5" aria-hidden />
      {count > 0 && (
        <span className="absolute -top-0.5 -left-0.5 flex h-4.5 min-w-4.5 items-center justify-center rounded-full bg-navy-900 px-1 text-[10px] font-black text-white ring-2 ring-brand-500">
          {count}
        </span>
      )}
    </Link>
  );
}
