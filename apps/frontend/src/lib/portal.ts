import { headers } from "next/headers";
import { isBaseDomainHost, resolvePublicLabel } from "./hostname";

export class PortalFailure extends Error {
  constructor(public status: number) { super("Public portal unavailable"); }
}

export async function portalHost() {
  const host = (await headers()).get("host") || "";
  const baseDomain = process.env.NEXT_PUBLIC_BASE_DOMAIN || "basecamp.test";
  const localDomain = process.env.NODE_ENV !== "production" ? (process.env.PUBLIC_LOCAL_DOMAIN || "localhost") : (process.env.PUBLIC_LOCAL_DOMAIN || "");
  return {
    host,
    label: resolvePublicLabel(host, baseDomain, localDomain),
    isBaseDomain: isBaseDomainHost(host, baseDomain, localDomain),
    baseDomain,
    localDomain,
  };
}

export async function portalFetch<T>(path: string, host: string): Promise<T> {
  const base = (process.env.BACKEND_API_URL || "http://127.0.0.1:8000/api").replace(/\/$/, "");
  let response: Response;
  try {
    response = await fetch(`${base}/public${path}`, { cache: "no-store", headers: { Accept: "application/json", "X-Basecamp-Host": host }, signal: AbortSignal.timeout(8000) });
  } catch { throw new PortalFailure(503); }
  if (!response.ok) throw new PortalFailure(response.status === 404 ? 404 : 503);
  try { const body = await response.json(); if (!body || typeof body.data !== "object" || body.data === null) throw new Error(); return body.data as T; } catch { throw new PortalFailure(503); }
}
