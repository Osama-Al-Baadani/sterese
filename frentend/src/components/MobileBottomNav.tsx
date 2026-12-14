"use client";

import { Heart, Home, ShoppingCart, Store, User } from "lucide-react";
import { useTranslations } from "next-intl";
import { Link, usePathname } from "@/i18n/navigation";
import { useAuthStore } from "@/lib/auth-context";
import { useCartCount } from "@/lib/cart-context";
import { useFavoritesCount } from "@/lib/favorites-context";

export default function MobileBottomNav() {
  const t = useTranslations("nav");
  const pathname = usePathname();
  const count = useCartCount();
  const favoritesCount = useFavoritesCount();
  const isLoggedIn = useAuthStore((s) => s.hydrated && !!s.customer);

  const tabs = [
    { href: "/", label: t("home"), Icon: Home, match: (p: string) => p === "/" },
    { href: "/browse", label: t("store"), Icon: Store, match: (p: string) => p.startsWith("/browse") },
    { href: "/cart", label: t("cart"), Icon: ShoppingCart, badge: count, match: (p: string) => p === "/cart" },
    {
      href: "/favorites",
      label: t("favorites"),
      Icon: Heart,
      badge: favoritesCount,
      match: (p: string) => p === "/favorites",
    },
    {
      href: isLoggedIn ? "/account" : "/login",
      label: t("account"),
      Icon: User,
      match: (p: string) => p === "/account" || p === "/login",
    },
  ];

  return (
    <nav className="fixed inset-x-0 bottom-0 z-40 border-t border-navy-900/[0.08] bg-white/95 pb-[env(safe-area-inset-bottom,0px)] shadow-[0_-6px_24px_-8px_rgba(17,34,64,0.12)] backdrop-blur-lg md:hidden">
      <div className="grid grid-cols-5">
        {tabs.map(({ href, label, Icon, badge, match }) => {
          const active = match(pathname);
          return (
            <Link
              key={href}
              href={href}
              prefetch={false}
              className={`relative flex flex-col items-center gap-1 py-2.5 text-[11px] transition ${
                active ? "font-extrabold text-brand-600" : "font-semibold text-navy-500 hover:text-navy-800"
              }`}
            >
              {active && (
                <span
                  aria-hidden
                  className="absolute top-0 h-0.5 w-8 rounded-full bg-gradient-to-r from-brand-500 to-gold-500"
                />
              )}
              <span className="relative">
                <Icon className="h-5.5 w-5.5" aria-hidden />
                {!!badge && (
                  <span className="absolute -top-1.5 -left-2 flex h-4 min-w-4 items-center justify-center rounded-full bg-gold-500 px-1 text-[9px] font-black text-navy-950 shadow-2xs">
                    {badge}
                  </span>
                )}
              </span>
              {label}
            </Link>
          );
        })}
      </div>
    </nav>
  );
}
