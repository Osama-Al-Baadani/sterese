import type { Product } from "./types";

const MAX_ENTRIES = 40;
const previewCache = new Map<number, Product>();

/**
 * Keeps the most recently clicked/tapped Product objects in client memory so
 * `/product/[id]/loading.tsx` can paint the real product immediately (0ms)
 * while the Server Component finishes hydrating in the background.
 */
export function setPreviewProduct(product: Product): void {
  if (previewCache.has(product.id)) {
    previewCache.delete(product.id);
  } else if (previewCache.size >= MAX_ENTRIES) {
    const oldestKey = previewCache.keys().next().value;
    if (oldestKey !== undefined) previewCache.delete(oldestKey);
  }
  previewCache.set(product.id, product);
}

export function getPreviewProduct(id: number): Product | null {
  if (!Number.isFinite(id) || id <= 0) return null;
  return previewCache.get(id) ?? null;
}
