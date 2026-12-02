"use client";

import { useEffect, useRef } from "react";
import { create } from "zustand";
import { persist, type PersistStorage } from "zustand/middleware";
import { effectiveMaxQty } from "./cart-limits";
import type { Product, StoreSettings } from "./types";

export interface CartItem {
  product: Product;
  quantity: number;
  variationId?: number;
  variationLabel?: string;
}

export interface CartChange {
  oldPrice?: string;
  newPrice?: string;
  unavailable?: boolean;
  quantityAdjusted?: boolean;
}

export interface CartActions {
  openDrawer: () => void;
  closeDrawer: () => void;
  addItem: (
    product: Product,
    quantity?: number,
    variation?: { id: number; label: string; price?: string; image?: string | null },
  ) => void;
  removeItem: (productId: number, variationId?: number | null) => void;
  setQuantity: (productId: number, quantity: number, variationId?: number | null) => void;
  clear: () => void;
  refresh: () => Promise<void>;
  removeUnavailable: () => void;
  dismissChanges: () => void;
}

export interface CartContextValue extends CartActions {
  items: CartItem[];
  count: number;
  subtotal: number;
  hydrated: boolean;
  storeSettings: StoreSettings;
  drawerOpen: boolean;
  maxQtyFor: (product: Product) => number;
  syncing: boolean;
  changes: Record<number, CartChange>;
  unavailableIds: number[];
}

interface CartStoreState extends CartContextValue {
  productQtyLimits: Record<string, number>;
  missingIds: number[];
}

const STORAGE_KEY = "storeseco_cart_v1";
const EMPTY_ITEMS: CartItem[] = [];
const EMPTY_IDS: number[] = [];
const EMPTY_CHANGES: Record<number, CartChange> = {};
const EMPTY_LIMITS: Record<string, number> = {};

const DEFAULT_STORE_SETTINGS: StoreSettings = {
  delivery_fee: 0,
  free_shipping_threshold: 0,
  min_order_value: 0,
  whatsapp_phone: "",
  support_phone: "",
  support_email: "",
  working_hours_weekday: "",
  working_hours_friday: "",
  announcement_active: false,
  announcement_text: "",
  badges: [],
  free_delivery_near_branch: {
    enabled: false,
    branch_lat: 24.598,
    branch_lng: 46.639308,
    radius_km: 5,
    fee: 0,
    free_threshold: null,
  },
  cod: { enabled: false, fee_enabled: false, fee_amount: 0 },
  default_max_qty: 10,
};

const sameLine = (i: CartItem, id: number, vid?: number | null) =>
  vid === undefined ? i.product.id === id : i.product.id === id && (i.variationId ?? null) === vid;

function syncTotals(items: CartItem[], missingIds = EMPTY_IDS, changes = EMPTY_CHANGES) {
  const active = new Set(items.map((i) => i.product.id));
  const nextMissing = missingIds.filter((id) => active.has(id));
  const nextChanges = Object.fromEntries(
    Object.entries(changes).filter(([id]) => active.has(Number(id))),
  );
  const unavail = items
    .filter((i) => nextMissing.includes(i.product.id) || i.product.stock_status === "outofstock")
    .map((i) => i.product.id);

  return {
    items,
    missingIds: nextMissing.length ? nextMissing : EMPTY_IDS,
    changes: Object.keys(nextChanges).length ? nextChanges : EMPTY_CHANGES,
    unavailableIds: unavail.length ? unavail : EMPTY_IDS,
    count: items.reduce((s, i) => s + i.quantity, 0),
    subtotal: items
      .filter((i) => !unavail.includes(i.product.id))
      .reduce((s, i) => s + (Number(i.product.price) || 0) * i.quantity, 0),
  };
}

// Preserves backward compatibility with legacy raw CartItem[] stored in localStorage
const cartStorage: PersistStorage<{ items: CartItem[] }> = {
  getItem: (name) => {
    try {
      const parsed = JSON.parse(localStorage.getItem(name) ?? "null");
      return Array.isArray(parsed) ? { state: { items: parsed }, version: 0 } : parsed;
    } catch {
      return null;
    }
  },
  setItem: (name, val) => {
    try {
      localStorage.setItem(name, JSON.stringify(val.state.items));
    } catch {}
  },
  removeItem: (name) => {
    try {
      localStorage.removeItem(name);
    } catch {}
  },
};

export const useCartStore = create<CartStoreState>()(
  persist(
    (set, get) => ({
      ...syncTotals(EMPTY_ITEMS),
      hydrated: false,
      storeSettings: DEFAULT_STORE_SETTINGS,
      productQtyLimits: EMPTY_LIMITS,
      drawerOpen: false,
      syncing: false,

      maxQtyFor: (product) =>
        effectiveMaxQty(product, get().storeSettings, get().productQtyLimits),

      openDrawer: () => set({ drawerOpen: true }),
      closeDrawer: () => set({ drawerOpen: false }),
      dismissChanges: () => set({ changes: EMPTY_CHANGES }),
      clear: () => set(syncTotals(EMPTY_ITEMS)),

      addItem: (product, quantity = 1, variation) =>
        set((s) => {
          const itemProduct: Product = variation
            ? {
                ...product,
                price: variation.price ?? product.price,
                images: variation.image ? [{ src: variation.image }, ...product.images] : product.images,
              }
            : product;
          const max = effectiveMaxQty(itemProduct, s.storeSettings, s.productQtyLimits);
          const vid = variation?.id ?? null;
          const exists = s.items.some((i) => sameLine(i, product.id, vid));

          const next = exists
            ? s.items.map((i) =>
                sameLine(i, product.id, vid) ? { ...i, quantity: Math.min(i.quantity + quantity, max) } : i,
              )
            : [
                ...s.items,
                {
                  product: itemProduct,
                  quantity: Math.min(quantity, max),
                  variationId: variation?.id,
                  variationLabel: variation?.label,
                },
              ];
          return syncTotals(next, s.missingIds, s.changes);
        }),

      removeItem: (id, vid) =>
        set((s) => syncTotals(s.items.filter((i) => !sameLine(i, id, vid)), s.missingIds, s.changes)),

      setQuantity: (id, qty, vid) =>
        set((s) =>
          syncTotals(
            qty <= 0
              ? s.items.filter((i) => !sameLine(i, id, vid))
              : s.items.map((i) =>
                  sameLine(i, id, vid)
                    ? {
                        ...i,
                        quantity: Math.min(
                          qty,
                          effectiveMaxQty(i.product, s.storeSettings, s.productQtyLimits),
                        ),
                      }
                    : i,
                ),
            s.missingIds,
            s.changes,
          ),
        ),

      removeUnavailable: () =>
        set((s) => {
          const next = s.items.filter(
            (i) => !(s.missingIds.includes(i.product.id) || i.product.stock_status === "outofstock"),
          );
          const keptChanges = Object.fromEntries(
            Object.entries(s.changes).filter(([, c]) => !c.unavailable),
          );
          return syncTotals(next, EMPTY_IDS, keptChanges);
        }),

      refresh: async () => {
        const ids = Array.from(new Set(get().items.map((i) => i.product.id))).slice(0, 100);
        if (!ids.length) return;
        const requested = new Set(ids);

        set({ syncing: true });
        try {
          const res = await fetch(`/api/products?ids=${ids.join(",")}&fresh=1`, { cache: "no-store" });
          const fresh: unknown = res.ok ? await res.json() : null;
          if (!Array.isArray(fresh)) return;

          const byId = new Map<number, Product>((fresh as Product[]).map((p) => [p.id, p]));
          const { items, storeSettings, productQtyLimits } = get();
          const changes: Record<number, CartChange> = {};
          const missing: number[] = [];

          for (const item of items) {
            if (!requested.has(item.product.id)) continue;
            const live = byId.get(item.product.id);
            if (!live) {
              if (!missing.includes(item.product.id)) missing.push(item.product.id);
              changes[item.product.id] = { unavailable: true };
              continue;
            }
            const c: CartChange = { ...changes[live.id] };
            if (item.variationId == null && Number(live.price) !== Number(item.product.price)) {
              c.oldPrice = item.product.price;
              c.newPrice = live.price;
            }
            if (live.stock_status === "outofstock") c.unavailable = true;
            if (item.quantity > effectiveMaxQty(live, storeSettings, productQtyLimits)) {
              c.quantityAdjusted = true;
            }
            if (Object.keys(c).length) changes[live.id] = c;
          }

          let itemsChanged = false;
          const nextItems = items.map((i) => {
            const live = requested.has(i.product.id) ? byId.get(i.product.id) : undefined;
            if (!live) return i;
            const nextQty = Math.min(
              i.quantity,
              effectiveMaxQty(live, storeSettings, productQtyLimits),
            );
            const priceChanged =
              i.variationId == null && Number(live.price) !== Number(i.product.price);
            const stockChanged =
              live.stock_status !== i.product.stock_status ||
              live.stock_quantity !== i.product.stock_quantity;
            if (!priceChanged && !stockChanged && nextQty === i.quantity) return i;
            itemsChanged = true;
            return {
              ...i,
              product:
                i.variationId != null
                  ? { ...live, price: i.product.price, images: i.product.images }
                  : live,
              quantity: nextQty,
            };
          });

          const hasChanges = Object.keys(changes).length > 0;
          if (!itemsChanged && missing.length === 0 && !hasChanges && get().missingIds.length === 0 && Object.keys(get().changes).length === 0) {
            set({ syncing: false });
          } else {
            set({ ...syncTotals(itemsChanged ? nextItems : items, missing, changes), syncing: false });
          }
        } catch {
          // keep saved snapshot on network failure
        } finally {
          if (get().syncing) set({ syncing: false });
        }
      },
    }),
    {
      name: STORAGE_KEY,
      storage: cartStorage,
      skipHydration: true,
      partialize: (s) => ({ items: s.items }),
      onRehydrateStorage: () => (s) => {
        if (s) useCartStore.setState({ hydrated: true, ...syncTotals(s.items, s.missingIds, s.changes) });
      },
    },
  ),
);

const {
  openDrawer,
  closeDrawer,
  addItem,
  removeItem,
  setQuantity,
  clear,
  refresh,
  removeUnavailable,
  dismissChanges,
} = useCartStore.getState();

const CART_ACTIONS: CartActions = {
  openDrawer,
  closeDrawer,
  addItem,
  removeItem,
  setQuantity,
  clear,
  refresh,
  removeUnavailable,
  dismissChanges,
};

if (typeof window !== "undefined") {
  setTimeout(() => {
    void useCartStore.persist.rehydrate();
    fetch("/api/app-config")
      .then((r) => r.json())
      .then((d) => {
        if (d.storeSettings || d.productQtyLimits) {
          useCartStore.setState((s) => ({
            storeSettings: d.storeSettings ?? s.storeSettings,
            productQtyLimits: d.productQtyLimits ?? s.productQtyLimits,
          }));
        }
      })
      .catch(() => {});
  }, 0);
}

export const useCartProductQty = (productId: number, variationId?: number | null): number =>
  useCartStore((s) =>
    variationId === undefined
      ? s.items.reduce((sum, i) => (i.product.id === productId ? sum + i.quantity : sum), 0)
      : (s.items.find((i) => sameLine(i, productId, variationId))?.quantity ?? 0),
  );

export const useCartMaxQty = (product: Product): number =>
  useCartStore((s) => effectiveMaxQty(product, s.storeSettings, s.productQtyLimits));

export const useCartActions = (): CartActions => CART_ACTIONS;
export const useCartCount = (): number => useCartStore((s) => s.count);
export const useCartDrawerOpen = (): boolean => useCartStore((s) => s.drawerOpen);
export const useCart = (): CartContextValue => useCartStore();

export function useCartSync() {
  const hydrated = useCartStore((s) => s.hydrated);
  const done = useRef(false);

  useEffect(() => {
    if (!hydrated || done.current) return;
    done.current = true;
    void useCartStore.getState().refresh();
  }, [hydrated]);
}