"use client";

import { useEffect, useRef, useTransition } from "react";
import { useRouter } from "next/navigation";

const POLL_INTERVAL_MS = 30_000;
const MIN_CHECK_GAP_MS = 5_000;

/**
 * Keeps open storefront tabs synchronized with backend admin changes
 * without spamming checks or forcing redundant full-page refreshes.
 */
export default function StorefrontLiveSync({ initialVersion }: { initialVersion?: string }) {
  const router = useRouter();
  const [, startTransition] = useTransition();
  const versionRef = useRef<string | null>(initialVersion ?? null);
  const checkingRef = useRef(false);
  const lastCheckAtRef = useRef(0);

  useEffect(() => {
    if (initialVersion && versionRef.current === null) {
      versionRef.current = initialVersion;
    }
  }, [initialVersion]);

  useEffect(() => {
    let disposed = false;

    async function checkVersion(force = false) {
      if (disposed || checkingRef.current) return;
      if (typeof document !== "undefined" && document.visibilityState === "hidden") return;

      const now = Date.now();
      if (!force && now - lastCheckAtRef.current < MIN_CHECK_GAP_MS) return;

      checkingRef.current = true;
      lastCheckAtRef.current = now;
      try {
        const qs = versionRef.current ? `?known=${encodeURIComponent(versionRef.current)}` : "";
        const res = await fetch(`/api/storefront-version${qs}`, {
          cache: "no-store",
          headers: { Accept: "application/json" },
        });
        if (!res.ok || disposed) return;

        const data = (await res.json()) as { version?: string | null };
        const nextVer = typeof data?.version === "string" && data.version ? data.version : null;
        if (!nextVer) return;

        if (versionRef.current === null) {
          versionRef.current = nextVer;
          return;
        }

        if (nextVer !== versionRef.current) {
          versionRef.current = nextVer;
          // Allow client-managed pages (like /browse) to handle live updates
          // cleanly in place via e.preventDefault() instead of double-fetching.
          const ev = new CustomEvent("storefront:updated", {
            cancelable: true,
            detail: { version: nextVer },
          });
          window.dispatchEvent(ev);
          if (!ev.defaultPrevented) {
            startTransition(() => {
              router.refresh();
            });
          }
        }
      } catch {
        // Ignore transient network hiccups
      } finally {
        checkingRef.current = false;
      }
    }

    const intervalId = window.setInterval(() => void checkVersion(), POLL_INTERVAL_MS);
    const onVisibility = () => {
      if (document.visibilityState === "visible") {
        void checkVersion();
      }
    };
    const onOnline = () => void checkVersion(true);

    document.addEventListener("visibilitychange", onVisibility);
    window.addEventListener("online", onOnline);

    return () => {
      disposed = true;
      window.clearInterval(intervalId);
      document.removeEventListener("visibilitychange", onVisibility);
      window.removeEventListener("online", onOnline);
    };
  }, [router]);

  return null;
}
