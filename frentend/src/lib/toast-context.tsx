"use client";

import { create } from "zustand";
import { AlertCircle, CheckCircle2, Info, X } from "lucide-react";

export type ToastVariant = "success" | "info" | "error";

interface ToastItem {
  id: number;
  message: string;
  variant: ToastVariant;
}

interface ToastStore {
  toasts: ToastItem[];
  showToast: (message: string, variant?: ToastVariant) => void;
  dismiss: (id: number) => void;
}

let nextId = 1;

export const useToastStore = create<ToastStore>((set) => ({
  toasts: [],
  dismiss: (id) =>
    set((s) => ({
      toasts: s.toasts.filter((t) => t.id !== id),
    })),
  showToast: (message, variant = "success") => {
    const id = nextId++;
    set((s) => ({ toasts: [...s.toasts.slice(-3), { id, message, variant }] }));
    setTimeout(() => {
      useToastStore.getState().dismiss(id);
    }, 2800);
  },
}));

const TOAST_ACTIONS = { showToast: useToastStore.getState().showToast };

/** يرجع دالة ثابتة بدون اشتراك في قائمة الإشعارات — لا يسبّب أي Re-render للأزرار */
export const useToast = () => TOAST_ACTIONS;

export function ToastViewport() {
  const toasts = useToastStore((s) => s.toasts);
  const dismiss = useToastStore((s) => s.dismiss);

  if (toasts.length === 0) return null;

  return (
    <div
      aria-live="polite"
      aria-atomic="true"
      className="pointer-events-none fixed bottom-20 end-4 z-[60] flex max-w-sm flex-col gap-2 sm:bottom-6 sm:end-6"
    >
      {toasts.map((t) => {
        const Icon =
          t.variant === "error" ? AlertCircle : t.variant === "info" ? Info : CheckCircle2;
        const colors =
          t.variant === "error"
            ? "border-rose-200 bg-rose-50 text-rose-900"
            : t.variant === "info"
              ? "border-navy-900/10 bg-white text-navy-900"
              : "border-emerald-200 bg-emerald-50 text-emerald-950";
        const iconColor =
          t.variant === "error"
            ? "text-rose-600"
            : t.variant === "info"
              ? "text-brand-600"
              : "text-emerald-600";

        return (
          <div
            key={t.id}
            role="status"
            className={`pointer-events-auto flex items-center gap-2.5 rounded-2xl border px-4 py-3 text-sm font-semibold shadow-lg shadow-navy-900/10 backdrop-blur-sm transition-all duration-200 animate-in fade-in slide-in-from-bottom-2 ${colors}`}
          >
            <Icon className={`h-5 w-5 shrink-0 ${iconColor}`} aria-hidden />
            <span className="flex-1 leading-snug">{t.message}</span>
            <button
              type="button"
              onClick={() => dismiss(t.id)}
              className="rounded-full p-1 opacity-60 transition hover:bg-black/5 hover:opacity-100"
              aria-label="Close"
            >
              <X className="h-3.5 w-3.5" aria-hidden />
            </button>
          </div>
        );
      })}
    </div>
  );
}
