export default function ProductLoading() {
  return (
    <>
      {/* Top header shell placeholder matching Header height to prevent layout jump */}
      <div className="sticky top-0 z-40 shadow-[0_8px_28px_-12px_rgba(11,21,40,0.35)]">
        <div className="border-b-2 border-gold-500/90 bg-gradient-to-l from-navy-950 via-navy-900 to-[#14305c]">
          <div className="mx-auto flex h-[68px] max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
            <div className="flex items-center gap-2.5">
              <div className="h-11 w-11 animate-pulse rounded-xl bg-white/15" />
              <div className="hidden h-5 w-32 animate-pulse rounded-md bg-white/15 sm:block" />
            </div>
            <div className="h-10 max-w-md flex-1 animate-pulse rounded-xl bg-white/15" />
            <div className="flex items-center gap-2">
              <div className="h-9 w-9 animate-pulse rounded-xl bg-white/15" />
              <div className="h-9 w-9 animate-pulse rounded-xl bg-white/15" />
              <div className="h-9 w-9 animate-pulse rounded-xl bg-white/15" />
            </div>
          </div>
        </div>
        <div className="hidden h-10 border-b border-navy-900/10 bg-white md:block">
          <div className="mx-auto flex h-full max-w-7xl items-center gap-6 px-6 lg:px-8">
            {Array.from({ length: 6 }).map((_, i) => (
              <div key={i} className="h-3.5 w-20 animate-pulse rounded bg-navy-900/10" />
            ))}
          </div>
        </div>
      </div>

      <main className="flex-1" aria-busy="true">
        <div className="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
          {/* Breadcrumbs skeleton */}
          <div className="mb-6 flex items-center gap-2">
            <div className="h-3.5 w-14 animate-pulse rounded bg-navy-900/10" />
            <div className="h-3.5 w-3 animate-pulse rounded bg-navy-900/5" />
            <div className="h-3.5 w-24 animate-pulse rounded bg-navy-900/10" />
            <div className="h-3.5 w-3 animate-pulse rounded bg-navy-900/5" />
            <div className="h-3.5 w-40 animate-pulse rounded bg-navy-900/10" />
          </div>

          <div className="grid grid-cols-1 gap-10 lg:grid-cols-2">
            {/* Gallery skeleton */}
            <div>
              <div className="aspect-square w-full animate-pulse rounded-2xl border border-navy-900/5 bg-slate-100" />
              <div className="mt-3 flex gap-2.5">
                {Array.from({ length: 4 }).map((_, i) => (
                  <div
                    key={i}
                    className="h-16 w-16 animate-pulse rounded-xl border border-navy-900/5 bg-slate-100"
                  />
                ))}
              </div>
            </div>

            {/* Product info skeleton */}
            <div className="space-y-4">
              <div className="flex items-start justify-between gap-3">
                <div className="flex-1 space-y-2.5">
                  <div className="h-4 w-24 animate-pulse rounded bg-brand-600/20" />
                  <div className="h-8 w-4/5 animate-pulse rounded-lg bg-navy-900/10" />
                  <div className="h-7 w-2/5 animate-pulse rounded-lg bg-navy-900/10" />
                </div>
                <div className="flex shrink-0 gap-2">
                  <div className="h-10 w-10 animate-pulse rounded-full bg-slate-100" />
                  <div className="h-10 w-10 animate-pulse rounded-full bg-slate-100" />
                </div>
              </div>

              <div className="flex items-center gap-4">
                <div className="h-4 w-28 animate-pulse rounded bg-navy-900/10" />
                <div className="h-4 w-24 animate-pulse rounded bg-navy-900/10" />
              </div>

              {/* Price & add-to-cart card skeleton */}
              <div className="mt-6 space-y-4 rounded-2xl border border-navy-900/10 bg-white p-5">
                <div className="flex items-baseline gap-3">
                  <div className="h-9 w-32 animate-pulse rounded-lg bg-navy-900/15" />
                  <div className="h-5 w-20 animate-pulse rounded bg-navy-900/10" />
                </div>
                <div className="flex gap-2">
                  <div className="h-10 w-20 animate-pulse rounded-xl bg-slate-100" />
                  <div className="h-10 w-20 animate-pulse rounded-xl bg-slate-100" />
                  <div className="h-10 w-20 animate-pulse rounded-xl bg-slate-100" />
                </div>
                <div className="h-12 w-full animate-pulse rounded-xl bg-brand-600/20" />
              </div>

              {/* Description skeleton */}
              <div className="space-y-2.5 pt-4">
                <div className="h-4 w-full animate-pulse rounded bg-navy-900/10" />
                <div className="h-4 w-11/12 animate-pulse rounded bg-navy-900/10" />
                <div className="h-4 w-3/4 animate-pulse rounded bg-navy-900/10" />
              </div>
            </div>
          </div>
        </div>
      </main>
    </>
  );
}
