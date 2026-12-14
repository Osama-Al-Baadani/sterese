import createIntlMiddleware from "next-intl/middleware";
import { NextRequest, NextResponse } from "next/server";
import { routing } from "@/i18n/routing";

// Legacy WordPress/WoodMart redirects: static paths resolve right here, while
// slug-based lookups (?product_brand, /product-category/*, /product/<slug>)
// delegate to /api/legacy-redirect so the 2.25 MB woo-redirect-map.json never
// bloats the Edge Middleware bundle on normal storefront traffic.

// "/cart" and "/checkout" need no entry — the old site's URLs for those
// (with a trailing slash) already collapse to the same path we serve here.
const STATIC_REDIRECTS: Record<string, string> = {
  "/shop": "/browse",
  "/my-account": "/account",
  "/contact-us": "/contact",
  // Old WordPress policy pages — /privacy-policy is also the privacy URL
  // registered in App Store Connect, so it must keep resolving.
  "/privacy-policy": "/policies/privacy",
  "/privacy": "/policies/privacy",
  "/refund_returns": "/policies/return",
  "/terms": "/policies/terms",
  "/about-us-3": "/about",
  "/compare": "/favorites",
};

function stripTrailingSlash(pathname: string): string {
  return pathname.length > 1 && pathname.endsWith("/") ? pathname.slice(0, -1) : pathname;
}

const intlMiddleware = createIntlMiddleware(routing);

const APP_STORE_URL = "https://apps.apple.com/us/app/المخازن-الاقتصادية/id6778609957";
const GOOGLE_PLAY_URL = "https://play.google.com/store/apps/details?id=sa.storeseco.app&pcampaignid=web_share";

export function middleware(req: NextRequest) {
  const { nextUrl } = req;
  const pathname = stripTrailingSlash(nextUrl.pathname);

  if (pathname === "/app") {
    const ua = req.headers.get("user-agent") ?? "";
    const isIOS = /iphone|ipad|ipod/i.test(ua);
    return NextResponse.redirect(isIOS ? APP_STORE_URL : GOOGLE_PLAY_URL, 302);
  }

  if (pathname === "/qr") {
    return NextResponse.next();
  }

  // Legacy brand filter (?product_brand=slug) -> resolved lazily outside middleware
  const brandSlug = nextUrl.searchParams.get("product_brand");
  if (brandSlug) {
    const rewriteUrl = new URL("/api/legacy-redirect", nextUrl);
    rewriteUrl.searchParams.set("type", "brand");
    rewriteUrl.searchParams.set("slug", brandSlug);
    return NextResponse.rewrite(rewriteUrl);
  }

  if (pathname in STATIC_REDIRECTS) {
    return NextResponse.redirect(new URL(STATIC_REDIRECTS[pathname], nextUrl), 301);
  }
  if (pathname.startsWith("/my-account/")) {
    return NextResponse.redirect(new URL("/account", nextUrl), 301);
  }

  if (pathname.startsWith("/product-category/")) {
    const slugPath = pathname.slice("/product-category/".length);
    const rewriteUrl = new URL("/api/legacy-redirect", nextUrl);
    rewriteUrl.searchParams.set("type", "category");
    rewriteUrl.searchParams.set("slug", slugPath);
    return NextResponse.rewrite(rewriteUrl);
  }

  if (pathname.startsWith("/product/")) {
    const slug = pathname.slice("/product/".length);
    // Numeric segment (/product/123) is this site's own product route.
    if (!/^\d+$/.test(slug)) {
      const rewriteUrl = new URL("/api/legacy-redirect", nextUrl);
      rewriteUrl.searchParams.set("type", "product");
      rewriteUrl.searchParams.set("slug", slug);
      return NextResponse.rewrite(rewriteUrl);
    }
  }

  return intlMiddleware(req);
}

export const config = {
  matcher: [
    /*
     * Run on everything except:
     * - _next/static, _next/image (build assets)
     * - api routes (never had legacy equivalents, and aren't localized)
     * - files with an extension (images, fonts, etc.)
     */
    "/((?!_next/static|_next/image|api/|.*\\..*).*)",
  ],
};
