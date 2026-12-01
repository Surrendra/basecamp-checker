import { portalHost } from "@/lib/portal";

// Tenant-scoped, same-origin delivery keeps the backend URL server-only.
export async function GET(_request: Request, { params }: { params: Promise<{ photo: string }> }) {
  const { photo } = await params;
  const { host, label } = await portalHost();
  const headers = { "Cache-Control": "private, no-store", "X-Content-Type-Options": "nosniff" };
  if (!label || !/^[1-9]\d{0,15}$/.test(photo)) return new Response(null, { status: 404, headers });
  const base = (process.env.BACKEND_API_URL || "http://127.0.0.1:8000/api").replace(/\/$/, "");
  try {
    const upstream = await fetch(`${base}/public/basecamp/carousel-images/${photo}`, {
      cache: "no-store", headers: { Accept: "image/jpeg", "X-Basecamp-Host": host }, signal: AbortSignal.timeout(8000),
    });
    if (!upstream.ok || !upstream.headers.get("content-type")?.startsWith("image/jpeg")) {
      await upstream.body?.cancel();
      return new Response(null, { status: upstream.status === 404 ? 404 : 503, headers });
    }
    return new Response(upstream.body, { headers: { ...headers, "Content-Type": "image/jpeg" } });
  } catch {
    return new Response(null, { status: 503, headers });
  }
}
