import { Suspense } from "react";
import Link from "next/link";
import { notFound } from "next/navigation";
import { portalHost, portalFetch, PortalFailure } from "@/lib/portal";
import { buildBaseDomainUrl } from "@/lib/hostname";
import type { Profile, Language } from "@/lib/portal-types";
import { text } from "@/lib/copy";
import { PortalShell, PortalSkeleton, PortalUnavailable } from "@/components/portal-shell";
import { CheckoutForm } from "@/components/checkout-form";

type Props = { searchParams: Promise<{ lang?: string }> };

export default function Page(props: Props) {
  return <Suspense fallback={<PortalSkeleton />}><CheckoutPage {...props} /></Suspense>;
}

async function CheckoutPage({ searchParams }: Props) {
  const context = await portalHost();
  // Check-out belongs to one basecamp, so it only exists on a basecamp portal.
  if (!context.label) notFound();
  const lang: Language = (await searchParams).lang === "en" ? "en" : "id";
  const c = text(lang);
  let profile: Profile;
  try {
    profile = await portalFetch<Profile>("/basecamp", context.host);
  } catch (error) {
    if (error instanceof PortalFailure && error.status === 404) notFound();
    return <PortalUnavailable lang={lang} />;
  }
  const directoryUrl = buildBaseDomainUrl(context.host, context.baseDomain, context.localDomain, `/?lang=${lang}`);

  return (
    <PortalShell profile={profile} lang={lang} path="/checkout" directoryUrl={directoryUrl}>
      <section className="trail-title site-wrap">
        <Link className="text-link" href={`/?lang=${lang}`}>{c.back}</Link>
        <p className="eyebrow">{profile.basecamp.name}</p>
        <h1>{c.checkoutTitle}</h1>
        <p>{c.checkoutIntro}</p>
      </section>
      <div className="site-wrap trail-content">
        <CheckoutForm lang={lang} />
      </div>
    </PortalShell>
  );
}
