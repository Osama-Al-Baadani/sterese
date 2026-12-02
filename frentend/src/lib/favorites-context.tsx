"use client";

import { create } from "zustand";
import { persist, type PersistStorage } from "zustand/middleware";

export interface FavoritesStore {
  ids: number[];
  hydrated: boolean;
  setHydrated: (v: boolean) => void;
  isFavorite: (id: number) => boolean;
  toggle: (id: number) => void;
}

const STORAGE_KEY = "storeseco_favorites_v1";
const EMPTY_IDS: number[] = [];

// يحافظ على التوافق مع مصفوفة الأرقام المحفوظة سابقاً في localStorage
const favoritesStorage: PersistStorage<{ ids: number[] }> = {
  getItem: (name) => {
    try {
      const parsed = JSON.parse(localStorage.getItem(name) ?? "null");
      if (Array.isArray(parsed)) {
        return { state: { ids: parsed.filter((x): x is number => typeof x === "number") }, version: 0 };
      }
      return parsed;
    } catch {
      return null;
    }
  },
  setItem: (name, val) => {
    try {
      localStorage.setItem(name, JSON.stringify(val.state.ids));
    } catch {}
  },
  removeItem: (name) => {
    try {
      localStorage.removeItem(name);
    } catch {}
  },
};

export const useFavoritesStore = create<FavoritesStore>()(
  persist(
    (set, get) => ({
      ids: EMPTY_IDS,
      hydrated: false,
      setHydrated: (hydrated) => set({ hydrated }),
      isFavorite: (id) => get().ids.includes(id),
      toggle: (id) =>
        set((s) => ({
          ids: s.ids.includes(id) ? s.ids.filter((x) => x !== id) : [...s.ids, id],
        })),
    }),
    {
      name: STORAGE_KEY,
      storage: favoritesStorage,
      skipHydration: true,
      partialize: (s) => ({ ids: s.ids }),
      onRehydrateStorage: () => (s) => {
        s?.setHydrated(true);
      },
    },
  ),
);

if (typeof window !== "undefined") {
  setTimeout(() => {
    void useFavoritesStore.persist.rehydrate();
  }, 0);
}

const TOGGLE_FAVORITE = useFavoritesStore.getState().toggle;

/** يراقب حالة منتج واحد فقط — لا يعيد رندر بقية أزرار القلوب في الصفحة */
export function useFavoriteItem(productId: number) {
  const active = useFavoritesStore((s) => s.ids.includes(productId));
  return { active, toggle: TOGGLE_FAVORITE };
}

/** يراقب إجمالي عدد المفضلة فقط لأيقونة الهيدر وشريط الجوال */
export const useFavoritesCount = (): number => useFavoritesStore((s) => s.ids.length);

/** اشتراك كامل لصفحة المفضلة (FavoritesView) */
export const useFavorites = () => useFavoritesStore();
