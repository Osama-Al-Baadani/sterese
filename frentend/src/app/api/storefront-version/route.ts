import { NextRequest, NextResponse } from "next/server";
import { fetchBackendStorefrontVersion } from "@/lib/backend";
import { getLastPurgedVersion, purgeStorefrontCache, rememberVersion } from "@/lib/storefront-cache";

export const dynamic = "force-dynamic";

let cachedVersion: string | null = null;
let cachedAt = 0;
const VERSION_TTL_MS = 15_000;

async function getCurrentVersion(): Promise<string | null> {
  const now = Date.now();
  if (cachedVersion && now - cachedAt < VERSION_TTL_MS) {
    return cachedVersion;
  }
  const fresh = await fetchBackendStorefrontVersion();
  if (fresh) {
    cachedVersion = fresh;
    cachedAt = now;
  }
  return fresh ?? cachedVersion;
}

export async function GET(req: NextRequest) {
  const known = req.nextUrl.searchParams.get("known");
  const version = await getCurrentVersion();

  if (version) {
    const serverKnown = getLastPurgedVersion();
    if (serverKnown && serverKnown !== version) {
      purgeStorefrontCache(version);
    } else if (known && known !== version) {
      purgeStorefrontCache(version);
    } else {
      rememberVersion(version);
    }
  }

  return NextResponse.json(
    { version },
    {
      headers: {
        "Cache-Control": "public, s-maxage=15, stale-while-revalidate=30",
      },
    },
  );
}
