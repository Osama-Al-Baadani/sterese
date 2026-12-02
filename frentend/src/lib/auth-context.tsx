"use client";

import { create } from "zustand";
import { persist, type PersistStorage } from "zustand/middleware";

// شكل بيانات العميل النظيفة داخل الموقع
export interface Customer {
  id: number;
  firstName: string;
  lastName: string;
  phone: string;
  email: string;
}

// شكل البيانات الخام القادمة من السيرفر (الـ API) قبل التنظيف
interface RawCustomer {
  id: number;
  first_name?: string;
  last_name?: string;
  email?: string;
  billing?: { phone?: string };
  auth_token?: string;
}

// واجهة المخزن (البيانات + الدوال المتاحة لبقية صفحات الموقع)
export interface AuthStore {
  customer: Customer | null;
  authToken: string | null;
  hydrated: boolean;
  setHydrated: (v: boolean) => void;
  sendOtp: (phone: string) => Promise<void>;
  verifyOtp: (phone: string, code: string) => Promise<{ isNew: boolean }>;
  setProfileName: (firstName: string) => Promise<void>;
  logout: () => void;
}

type PersistedAuth = {
  customer: Customer | null;
  authToken: string | null;
};

const LEGACY_CUSTOMER_KEY = "storeseco_customer_v1";
const LEGACY_TOKEN_KEY = "storeseco_auth_token_v1";

// دالة مساعدة لتحويل بيانات السيرفر (snake_case) إلى شكل Customer المعتمد في الواجهة
function toCustomer(raw: RawCustomer, fallbackPhone: string): Customer {
  return {
    id: raw.id,
    firstName: raw.first_name ?? "",
    lastName: raw.last_name ?? "",
    phone: raw.billing?.phone || fallbackPhone,
    email: raw.email ?? "",
  };
}

// يدعم المفتاح الجديد مع ترحيل جلسات العملاء المسجلين سابقاً تلقائياً دون تسجيل خروجهم
const authStorage: PersistStorage<PersistedAuth> = {
  getItem: (name) => {
    try {
      const raw = localStorage.getItem(name);
      if (raw) return JSON.parse(raw);

      const legacyCustomer = localStorage.getItem(LEGACY_CUSTOMER_KEY);
      const legacyToken = localStorage.getItem(LEGACY_TOKEN_KEY);
      if (legacyCustomer && legacyToken) {
        return {
          state: {
            customer: JSON.parse(legacyCustomer) as Customer,
            authToken: legacyToken,
          },
          version: 0,
        };
      }
    } catch {
      // ignore corrupted/blocked storage
    }
    return null;
  },
  setItem: (name, value) => {
    try {
      localStorage.setItem(name, JSON.stringify(value));
    } catch {}
  },
  removeItem: (name) => {
    try {
      localStorage.removeItem(name);
      localStorage.removeItem(LEGACY_CUSTOMER_KEY);
      localStorage.removeItem(LEGACY_TOKEN_KEY);
    } catch {}
  },
};

// إنشاء مخزن المصادقة عبر Zustand (بدون الحاجة إلى AuthProvider في layout.tsx)
export const useAuthStore = create<AuthStore>()(
  persist(
    (set, get) => ({
      customer: null,
      authToken: null,
      hydrated: false,

      setHydrated: (hydrated) => set({ hydrated }),

      sendOtp: async (phone) => {
        const res = await fetch("/api/auth/send-otp", {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({ phone }),
        });
        const data = await res.json();
        if (!res.ok) throw new Error(data.message ?? "تعذّر إرسال رمز التحقق");
      },

      verifyOtp: async (phone, code) => {
        const res = await fetch("/api/auth/verify-otp", {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({ phone, code }),
        });
        const data = await res.json();
        if (!res.ok) throw new Error(data.message ?? "رمز التحقق غير صحيح");

        set({
          customer: toCustomer(data, phone),
          authToken: data.auth_token,
        });

        return { isNew: data.is_new === true };
      },

      setProfileName: async (firstName) => {
        const { customer, authToken } = get();
        if (!customer || !authToken) return;

        const res = await fetch("/api/account/profile", {
          method: "PUT",
          headers: {
            "Content-Type": "application/json",
            Authorization: `Bearer ${authToken}`,
          },
          body: JSON.stringify({ customer_id: customer.id, first_name: firstName }),
        });
        if (!res.ok) return;

        const data = await res.json();
        set({ customer: toCustomer(data, customer.phone) });
      },

      logout: () => {
        try {
          localStorage.removeItem(LEGACY_CUSTOMER_KEY);
          localStorage.removeItem(LEGACY_TOKEN_KEY);
        } catch {}
        set({ customer: null, authToken: null });
      },
    }),
    {
      name: "storeseco_auth_v1",
      storage: authStorage,
      // يمنع تعارض الـ SSR Hydration في Next.js، ثم يتم الاسترجاع تلقائياً في المتصفح أدناه
      skipHydration: true,
      partialize: (state) => ({
        customer: state.customer,
        authToken: state.authToken,
      }),
      onRehydrateStorage: () => (state) => {
        state?.setHydrated(true);
      },
    },
  ),
);

// استرجاع جلسة العميل تلقائياً بعد انتهاء أول رندر في المتصفح (بديل AuthProvider)
if (typeof window !== "undefined") {
  setTimeout(() => {
    void useAuthStore.persist.rehydrate();
  }, 0);
}
