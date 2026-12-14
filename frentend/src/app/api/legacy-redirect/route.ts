import { NextRequest, NextResponse } from "next/server";
import legacyMap from "@/data/woo-redirect-map.json";

function safeDecode(s: string): string {
  try {
    return decodeURIComponent(s);
  } catch {
    return s;
  }
}

let decodedProducts: Map<string, number> | null = null;
let decodedCategories: Map<string, number> | null = null;
let decodedBrands: Map<string, number> | null = null;

function buildMap(raw: Record<string, number>): Map<string, number> {
  const map = new Map<string, number>();
  for (const [key, id] of Object.entries(raw)) {
    map.set(safeDecode(key).toLowerCase(), id);
  }
  return map;
}

function getProductsMap() {
  if (!decodedProducts) decodedProducts = buildMap(legacyMap.products as Record<string, number>);
  return decodedProducts;
}

function getCategoriesMap() {
  if (!decodedCategories) decodedCategories = buildMap(legacyMap.categories as Record<string, number>);
  return decodedCategories;
}

function getBrandsMap() {
  if (!decodedBrands) decodedBrands = buildMap(legacyMap.brands as Record<string, number>);
  return decodedBrands;
}

export async function GET(req: NextRequest) {
  const sp = req.nextUrl.searchParams;
  const type = sp.get("type");
  const slug = safeDecode(sp.get("slug") ?? "").toLowerCase();
  const siteUrl = (process.env.SITE_URL ?? req.nextUrl.origin).replace(/\/+$/, "");

  let targetPath = "/browse";
  if (type === "brand" && slug) {
    const brandId = getBrandsMap().get(slug);
    targetPath = brandId ? `/browse?brand=${brandId}` : "/browse";
  } else if (type === "category" && slug) {
    const categoryId = getCategoriesMap().get(slug);
    targetPath = categoryId ? `/browse?category=${categoryId}` : "/browse";
  } else if (type === "product" && slug) {
    const productId = getProductsMap().get(slug);
    targetPath = productId ? `/product/${productId}` : "/browse";
  }

  return NextResponse.redirect(`${siteUrl}${targetPath}`, 301);
}
