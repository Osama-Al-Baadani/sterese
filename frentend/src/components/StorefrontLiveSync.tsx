"use client";

import { useEffect, useRef, useTransition } from "react";
import { useRouter } from "next/navigation";

const POLL_INTERVAL_MS = 60_000;
const INITIAL_DELAY_MS = 20_000;
const MIN_CHECK_GAP_MS = 30_000;

/**
 * Keeps open storefront tabs synchronized with backend admin changes
 * (products, banners, categories, sections, settings) without hammering
 * the server on every page load or every 3.5 seconds.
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
          window.dispatchEvent(new CustomEvent("storefront:updated", { detail: { version: nextVer } }));
          startTransition(() => {
            router.refresh();
          });
        }
      } catch {
        // Ignore transient network hiccups
      } finally {
        checkingRef.current = false;
      }
    }

    // Wait briefly after initial page paint so mount never competes with page hydration/images
    const initialTimer = window.setTimeout(() => void checkVersion(true), INITIAL_DELAY_MS);
    const intervalId = window.setInterval(() => void checkVersion(false), POLL_INTERVAL_MS);
    const onVisibility = () => {
      if (document.visibilityState === "visible") {
        void checkVersion(false);
      }
    };
    const onOnline = () => void checkVersion(false);

    document.addEventListener("visibilitychange", onVisibility);
    window.addEventListener("online", onOnline);

    return () => {
      disposed = true;
      window.clearTimeout(initialTimer);
      window.clearInterval(intervalId);
      document.removeEventListener("visibilitychange", onVisibility);
      window.removeEventListener("online", onOnline);
    };
  }, [router]);

  return null;
}
