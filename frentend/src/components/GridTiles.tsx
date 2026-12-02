"use client";

import Image from "next/image";
import { Link } from "@/i18n/navigation";
import {
  useCallback,
  useEffect,
  useMemo,
  useRef,
  useState,
  type MouseEvent as ReactMouseEvent,
  type PointerEvent as ReactPointerEvent,
} from "react";
import type { Banner } from "@/lib/types";
import { linkHref } from "@/lib/types";

const GAP_REM = 1; // matches the track's gap-4

export default function GridTiles({
  banners,
  visibleSlots,
  className = "",
  manualControls = false,
}: {
  banners: Banner[];
  visibleSlots: number;
  className?: string;
  manualControls?: boolean;
}) {
  if (manualControls) {
    return <Filmstrip banners={banners} visibleSlots={visibleSlots} className={className} />;
  }
  return <StaticRotatingTiles banners={banners} visibleSlots={visibleSlots} className={className} />;
}

function StaticRotatingTiles({
  banners,
  visibleSlots,
  className,
}: {
  banners: Banner[];
  visibleSlots: number;
  className: string;
}) {
  const [offset, setOffset] = useState(0);
  const containerRef = useRef<HTMLDivElement>(null);
  const isVisibleRef = useRef(true);

  useEffect(() => {
    const el = containerRef.current;
    if (!el || typeof IntersectionObserver === "undefined") return;
    const obs = new IntersectionObserver(
      ([entry]) => {
        isVisibleRef.current = Boolean(entry?.isIntersecting);
      },
      { threshold: 0.05 },
    );
    obs.observe(el);
    return () => obs.disconnect();
  }, []);

  useEffect(() => {
    if (banners.length <= visibleSlots) return;
    const id = setInterval(() => {
      if (!document.hidden && isVisibleRef.current) {
        setOffset((o) => (o + 1) % banners.length);
      }
    }, 5000);
    return () => clearInterval(id);
  }, [banners.length, visibleSlots]);

  const slots = Array.from(
    { length: Math.min(visibleSlots, banners.length) },
    (_, i) => banners[(offset + i) % banners.length],
  );

  return (
    <div ref={containerRef} className={className}>
      {slots.map((b, i) => (
        <Link
          key={i}
          href={linkHref(b.link_type, b.link_value)}
          className="relative block h-52 overflow-hidden rounded-2xl bg-navy-900/[0.03] sm:h-full"
        >
          {b.image_url && <Image src={b.image_url} alt="" fill className="tile-slide-in object-cover" />}
        </Link>
      ))}
    </div>
  );
}

function Filmstrip({
  banners,
  visibleSlots,
  className,
}: {
  banners: Banner[];
  visibleSlots: number;
  className: string;
}) {
  const n = banners.length;
  const canSlide = n > visibleSlots;

  const extended = useMemo(
    () => (canSlide ? [...banners.slice(-visibleSlots), ...banners, ...banners.slice(0, visibleSlots)] : banners),
    [banners, canSlide, visibleSlots],
  );

  const layoutKey = `${n}-${visibleSlots}`;
  const [syncedKey, setSyncedKey] = useState(layoutKey);
  const [index, setIndex] = useState(canSlide ? visibleSlots : 0);
  const [animate, setAnimate] = useState(true);

  if (layoutKey !== syncedKey) {
    setSyncedKey(layoutKey);
    setIndex(canSlide ? visibleSlots : 0);
    setAnimate(false);
  }

  const containerRef = useRef<HTMLDivElement>(null);
  const trackRef = useRef<HTMLDivElement>(null);
  const resetTimeout = useRef<ReturnType<typeof setTimeout> | null>(null);
  const isVisibleRef = useRef(true);
  const isDragging = useRef(false);
  const wasDragged = useRef(false);
  const dragStartX = useRef(0);
  const dragPxRef = useRef(0);

  const transformFor = useCallback(
    (idx: number, dragPx = 0) =>
      `translateX(calc(${-idx} * (100% + ${GAP_REM}rem) / ${visibleSlots} + ${dragPx}px))`,
    [visibleSlots],
  );

  useEffect(() => {
    const el = containerRef.current;
    if (!el || typeof IntersectionObserver === "undefined") return;
    const obs = new IntersectionObserver(
      ([entry]) => {
        isVisibleRef.current = Boolean(entry?.isIntersecting);
      },
      { threshold: 0.05 },
    );
    obs.observe(el);
    return () => obs.disconnect();
  }, []);

  const step = useCallback(
    (dir: 1 | -1) => {
      if (!canSlide) return;
      setAnimate(true);
      setIndex((i) => i + dir);
    },
    [canSlide],
  );

  useEffect(() => {
    if (!canSlide) return;
    const id = setInterval(() => {
      if (!isDragging.current && !document.hidden && isVisibleRef.current) {
        step(1);
      }
    }, 5000);
    return () => clearInterval(id);
  }, [canSlide, step]);

  const handlePointerDown = (e: ReactPointerEvent<HTMLDivElement>) => {
    if (!canSlide) return;
    isDragging.current = true;
    wasDragged.current = false;
    dragStartX.current = e.clientX;
    dragPxRef.current = 0;
    if (trackRef.current) {
      trackRef.current.style.transition = "none";
    }
    e.currentTarget.setPointerCapture(e.pointerId);
  };

  // Update DOM transform directly during pointer drag — zero React re-renders per pixel.
  const handlePointerMove = (e: ReactPointerEvent<HTMLDivElement>) => {
    if (!isDragging.current) return;
    const dx = e.clientX - dragStartX.current;
    dragPxRef.current = dx;
    if (trackRef.current) {
      trackRef.current.style.transform = transformFor(index, dx);
    }
  };

  const endDrag = () => {
    if (!isDragging.current) return;
    isDragging.current = false;
    const dx = dragPxRef.current;
    dragPxRef.current = 0;
    wasDragged.current = Math.abs(dx) > 10;

    const containerWidth = trackRef.current?.parentElement?.offsetWidth ?? 0;
    const threshold = (containerWidth / visibleSlots) * 0.2;

    if (trackRef.current) {
      trackRef.current.style.transition = "transform 420ms ease-out";
    }

    if (canSlide && Math.abs(dx) > threshold) {
      setAnimate(true);
      setIndex((i) => i + (dx < 0 ? 1 : -1));
    } else if (trackRef.current) {
      trackRef.current.style.transform = transformFor(index, 0);
    }
  };

  const handleClickCapture = (e: ReactMouseEvent) => {
    if (wasDragged.current) {
      e.preventDefault();
      e.stopPropagation();
      wasDragged.current = false;
    }
  };

  // Seamless infinite loop wrap after sliding into cloned edges
  useEffect(() => {
    if (!canSlide) return;
    if (index >= visibleSlots + n) {
      resetTimeout.current = setTimeout(() => {
        setAnimate(false);
        setIndex((i) => i - n);
      }, 420);
    } else if (index < visibleSlots) {
      resetTimeout.current = setTimeout(() => {
        setAnimate(false);
        setIndex((i) => i + n);
      }, 420);
    }
    return () => {
      if (resetTimeout.current) clearTimeout(resetTimeout.current);
    };
  }, [index, canSlide, n, visibleSlots]);

  useEffect(() => {
    if (!animate) {
      const raf = requestAnimationFrame(() => setAnimate(true));
      return () => cancelAnimationFrame(raf);
    }
  }, [animate]);

  const itemWidth = `calc((100% - ${(visibleSlots - 1) * GAP_REM}rem) / ${visibleSlots})`;

  return (
    <div ref={containerRef} className={`group relative h-52 overflow-hidden sm:h-full ${className}`}>
      <div
        ref={trackRef}
        dir="ltr"
        className={`flex h-full touch-pan-y ${canSlide ? "cursor-grab active:cursor-grabbing" : ""}`}
        style={{
          gap: `${GAP_REM}rem`,
          transform: transformFor(index, 0),
          transition: animate ? "transform 420ms ease-out" : "none",
        }}
        onPointerDown={handlePointerDown}
        onPointerMove={handlePointerMove}
        onPointerUp={endDrag}
        onPointerCancel={endDrag}
        onClickCapture={handleClickCapture}
      >
        {extended.map((b, i) => (
          <Link
            key={i}
            href={linkHref(b.link_type, b.link_value)}
            className="relative block h-full shrink-0 overflow-hidden rounded-2xl bg-navy-900/[0.03]"
            style={{ width: itemWidth }}
          >
            {b.image_url && <Image src={b.image_url} alt="" fill className="object-cover" />}
          </Link>
        ))}
      </div>

      {canSlide && (
        <>
          <button
            type="button"
            aria-label="السابق"
            onClick={() => step(-1)}
            className="absolute inset-y-0 left-0 z-20 flex w-9 items-center justify-center bg-gradient-to-r from-black/35 to-transparent text-2xl text-white opacity-0 transition-opacity group-hover:opacity-100"
          >
            ‹
          </button>
          <button
            type="button"
            aria-label="التالي"
            onClick={() => step(1)}
            className="absolute inset-y-0 right-0 z-20 flex w-9 items-center justify-center bg-gradient-to-l from-black/35 to-transparent text-2xl text-white opacity-0 transition-opacity group-hover:opacity-100"
          >
            ›
          </button>
        </>
      )}
    </div>
  );
}
