import { portalHost } from "@/lib/portal";

const json = (body: object, status: number) =>
  Response.json(body, { status, headers: { "Cache-Control": "private, no-store", "X-Content-Type-Options": "nosniff" } });

// Same-origin relay for the guest check-out request; the backend URL and tenant header stay server-side.
export async function POST(request: Request) {
  const { host, label } = await portalHost();
  if (!label) return json({ ok: false, reason: "unavailable" }, 404);
  const origin = request.headers.get("origin");
  if (origin) {
    let originHost = "";
    try { originHost = new URL(origin).host; } catch { /* treated as a foreign origin */ }
    if (originHost.toLowerCase() !== host.toLowerCase()) return json({ ok: false, reason: "unavailable" }, 403);
  }
  let input: unknown;
  try { input = await request.json(); } catch { return json({ ok: false, reason: "mismatch" }, 422); }
  const { code, phone } = (input && typeof input === "object" ? input : {}) as { code?: unknown; phone?: unknown };
  if (typeof code !== "string" || typeof phone !== "string" || !code.trim() || !phone.trim() || code.length > 64 || phone.length > 40) {
    return json({ ok: false, reason: "mismatch" }, 422);
  }
  const base = (process.env.BACKEND_API_URL || "http://127.0.0.1:8000/api").replace(/\/$/, "");
  try {
    const upstream = await fetch(`${base}/public/checkout`, {
      method: "POST",
      cache: "no-store",
      headers: { Accept: "application/json", "Content-Type": "application/json", "X-Basecamp-Host": host },
      body: JSON.stringify({ code: code.trim(), phone: phone.trim() }),
      signal: AbortSignal.timeout(8000),
    });
    if (upstream.status === 422) return json({ ok: false, reason: "mismatch" }, 422);
    if (upstream.status === 429) return json({ ok: false, reason: "rate" }, 429);
    if (!upstream.ok) return json({ ok: false, reason: "unavailable" }, upstream.status === 404 ? 404 : 503);
    const body = await upstream.json();
    if (!body?.data || typeof body.data.code !== "string") return json({ ok: false, reason: "unavailable" }, 503);
    return json({ ok: true, code: body.data.code, requested_at: typeof body.data.requested_at === "string" ? body.data.requested_at : null }, 200);
  } catch {
    return json({ ok: false, reason: "unavailable" }, 503);
  }
}
