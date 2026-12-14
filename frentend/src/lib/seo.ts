const INDEXABLE_HOSTS = new Set(["storeseco.com", "www.storeseco.com"]);

/**
 * Checks ALLOW_INDEXING + SITE_URL hostname without calling `headers()`,
 * so Next.js never opts the entire layout out of static/ISR caching when
 * production indexing is enabled.
 */
export async function isIndexable(): Promise<boolean> {
  if (process.env.ALLOW_INDEXING !== "true") return false;
  try {
    const host = new URL(process.env.SITE_URL ?? "http://localhost:3000").hostname.toLowerCase();
    return INDEXABLE_HOSTS.has(host);
  } catch {
    return false;
  }
}
