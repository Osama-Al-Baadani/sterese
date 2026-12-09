"use client";

import { useState } from "react";
import { Search, X } from "lucide-react";
import { useLocale, useTranslations } from "next-intl";
import { useRouter } from "@/i18n/navigation";
import { localizedPath } from "@/lib/i18n-helpers";

export default function SearchBar({ keywords: _keywords = [] }: { keywords?: string[] }) {
  const t = useTranslations("nav");
  const tCommon = useTranslations("common");
  const locale = useLocale();
  const router = useRouter();

  const [query, setQuery] = useState("");

  function runSearch(term: string) {
    const clean = term.trim();
    if (!clean) return;
    setQuery(clean);
    router.push(`/browse?search=${encodeURIComponent(clean)}`);
  }

  return (
    <div className="relative order-3 w-full basis-full sm:order-none sm:basis-auto sm:flex-1">
      <form
        action={localizedPath("/browse", locale)}
        method="get"
        onSubmit={(e) => {
          const clean = query.trim();
          if (!clean) return;
          e.preventDefault();
          runSearch(clean);
        }}
      >
        <label className="relative block">
          <Search
            className="pointer-events-none absolute top-1/2 start-4 h-5 w-5 -translate-y-1/2 text-navy-400"
            aria-hidden
          />
          <input
            type="search"
            name="search"
            value={query}
            onChange={(e) => setQuery(e.target.value)}
            placeholder={t("searchPlaceholder")}
            autoComplete="off"
            className="w-full rounded-full border border-black/5 bg-white py-2.5 ps-12 pe-10 text-base text-navy-900 placeholder:text-navy-400 shadow-sm outline-none transition focus:ring-2 focus:ring-navy-900/15 sm:ps-11 sm:text-sm"
          />
          {query && (
            <button
              type="button"
              onClick={() => setQuery("")}
              className="absolute top-1/2 end-3 -translate-y-1/2 rounded-full p-1 text-navy-400 transition hover:bg-navy-900/5 hover:text-navy-700"
              aria-label={tCommon("close")}
            >
              <X className="h-4 w-4" aria-hidden />
            </button>
          )}
        </label>
      </form>
    </div>
  );
}
