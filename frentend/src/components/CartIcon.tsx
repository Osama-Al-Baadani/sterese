"use client";

import { useTranslations } from "next-intl";
import { ShoppingCart } from "lucide-react";
import { useCartActions, useCartCount } from "@/lib/cart-context";

export default function CartIcon() {
  const tNav = useTranslations("nav");
  const count = useCartCount();
  const { openDrawer } = useCartActions();

  return (
    <button
      type="button"
      onClick={openDrawer}
      className="relative flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-white/90 transition hover:bg-white/12 hover:text-white"
      aria-label={tNav("cart")}
    >
      <ShoppingCart className="h-5 w-5" aria-hidden />
      {count > 0 && (
        <span className="absolute -top-0.5 -left-0.5 flex h-4.5 min-w-4.5 items-center justify-center rounded-full bg-gold-500 px-1 text-[10px] font-black text-navy-950 ring-2 ring-navy-900">
          {count}
        </span>
      )}
    </button>
  );
}
