"use client";

import { Suspense } from "react";
import Link from "next/link";
import { useSearchParams } from "next/navigation";
import { Mark } from "@/components/portal-shell";
import { text } from "@/lib/copy";
import type { Language } from "@/lib/portal-types";

function Message({ lang }: { lang: Language }) {
  const c = text(lang);
  return (
    <main lang={lang} className="site-wrap portal-message">
      <Mark className="message-mark" />
      <p className="eyebrow">404 · AKUMENDAKI</p>
      <h1>{c.notFound}</h1>
      <p>{c.notFoundHint}</p>
      <Link className="button dark" href={`/?lang=${lang}`}>{c.backHome}</Link>
    </main>
  );
}

function LocalizedMessage() {
  const params = useSearchParams();
  return <Message lang={params.get("lang") === "en" ? "en" : "id"} />;
}

export default function NotFound() {
  return (
    <Suspense fallback={<Message lang="id" />}>
      <LocalizedMessage />
    </Suspense>
  );
}
