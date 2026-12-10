import { NextRequest, NextResponse } from "next/server";
import { getCategories, getProducts } from "@/lib/api";
import { childrenOf, descendantIds, hasProducts } from "@/lib/category-tree";

export async function GET(req: NextRequest) {
  const sp = req.nextUrl.searchParams;
  const parentId = Number(sp.get("parent_id") ?? "0");
  const perPage = Number(sp.get("per_page") ?? "8") || 8;

  if (!parentId || parentId <= 0) {
    return NextResponse.json([]);
  }

  const categories = await getCategories();
  const subcategories = childrenOf(categories, parentId).filter((c) => hasProducts(categories, c.id));

  const sections = await Promise.all(
    subcategories.map(async (c) => ({
      category: c,
      products: await getProducts({
        category: descendantIds(categories, c.id).join(","),
        orderby: "popularity",
        order: "desc",
        perPage,
      }),
    })),
  );

  return NextResponse.json(
    sections.filter((s) => s.products.length > 0),
    {
      headers: {
        "Cache-Control": "no-store",
      },
    },
  );
}
