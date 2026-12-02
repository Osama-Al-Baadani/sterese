"use client";

import { useTranslations } from "next-intl";
import { Link } from "@/i18n/navigation";
import { User } from "lucide-react";
import { useAuthStore } from "@/lib/auth-context";

export default function AccountIcon() {
  const tNav = useTranslations("nav");
  const isLoggedIn = useAuthStore((s) => s.hydrated && !!s.customer);

  return (
    <Link
      href={isLoggedIn ? "/account" : "/login"}
      className="flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-white/90 transition hover:bg-white/12 hover:text-white"
      aria-label={tNav("account")}
    >
      <User className="h-5 w-5" aria-hidden />
    </Link>
  );
}
