"use client";

import { useState } from "react";
import type { Language } from "@/lib/portal-types";
import { text } from "@/lib/copy";

type Result = { code: string; requestedAt: string | null };

export function CheckoutForm({ lang }: { lang: Language }) {
  const c = text(lang);
  const [code, setCode] = useState("");
  const [phone, setPhone] = useState("");
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState("");
  const [result, setResult] = useState<Result | null>(null);

  async function submit(event: React.FormEvent) {
    event.preventDefault();
    if (busy) return;
    setBusy(true);
    setError("");
    try {
      const response = await fetch("/checkout/submit", {
        method: "POST",
        headers: { "Content-Type": "application/json", Accept: "application/json" },
        body: JSON.stringify({ code, phone }),
      });
      const body = await response.json().catch(() => null);
      if (response.ok && body?.ok) setResult({ code: body.code, requestedAt: body.requested_at });
      else setError(body?.reason === "mismatch" ? c.checkoutMismatch : body?.reason === "rate" ? c.checkoutRate : c.checkoutUnavailable);
    } catch {
      setError(c.checkoutUnavailable);
    } finally {
      setBusy(false);
    }
  }

  if (result) {
    const time = result.requestedAt
      ? new Intl.DateTimeFormat(lang === "id" ? "id-ID" : "en-GB", { dateStyle: "medium", timeStyle: "short", timeZone: "Asia/Makassar" }).format(new Date(result.requestedAt))
      : null;
    return (
      <div className="checkout-card checkout-done" role="status">
        <h2>{c.checkoutDoneTitle}</h2>
        <p>{c.checkoutDoneHint}</p>
        <dl>
          <div><dt>{c.checkoutCode}</dt><dd>{result.code}</dd></div>
          {time && <div><dt>{c.checkoutRequestedAt}</dt><dd>{time} · {c.timezone}</dd></div>}
        </dl>
      </div>
    );
  }

  return (
    <form className="checkout-card" onSubmit={submit} noValidate>
      <label htmlFor="checkout-code">{c.checkoutCode}</label>
      <input id="checkout-code" name="code" value={code} onChange={(event) => setCode(event.target.value)} placeholder="WLK-XXXXXXXX" maxLength={64} autoComplete="off" autoCapitalize="characters" spellCheck={false} required aria-describedby="checkout-code-hint" />
      <p className="checkout-hint" id="checkout-code-hint">{c.checkoutCodeHint}</p>
      <label htmlFor="checkout-phone">{c.checkoutPhone}</label>
      <input id="checkout-phone" name="phone" type="tel" value={phone} onChange={(event) => setPhone(event.target.value)} maxLength={40} autoComplete="tel" required aria-describedby="checkout-phone-hint" />
      <p className="checkout-hint" id="checkout-phone-hint">{c.checkoutPhoneHint}</p>
      {error && <p className="checkout-error" role="alert">{error}</p>}
      <button className="button dark" disabled={busy || !code.trim() || !phone.trim()}>{busy ? c.checkoutSending : c.checkoutSubmit}</button>
    </form>
  );
}
