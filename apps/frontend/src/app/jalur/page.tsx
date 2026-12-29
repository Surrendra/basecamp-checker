import { Suspense } from "react";
import { notFound, redirect } from "next/navigation";
import { portalHost, portalFetch, PortalFailure } from "@/lib/portal";
import { text } from "@/lib/copy";
import { flattenTrails } from "@/lib/directory";
import type { Directory, Language } from "@/lib/portal-types";
import { DirectoryShell } from "@/components/directory-shell";
import { PortalSkeleton, PortalUnavailable } from "@/components/portal-shell";
import { TrailExplorer } from "@/components/trail-explorer";

type Props = { searchParams: Promise<{ lang?: string }> };

export default function Page(props: Props) {
  return <Suspense fallback={<PortalSkeleton />}><AllTrails {...props} /></Suspense>;
}

async function AllTrails({ searchParams }: Props) {
  const context = await portalHost();
  const lang: Language = (await searchParams).lang === "en" ? "en" : "id";
  // A basecamp portal lists its own trails on its home page.
  if (context.label) redirect(`/?lang=${lang}#jalur`);
  if (!context.isBaseDomain) notFound();

  let directory: Directory;
  try {
    directory = await portalFetch<Directory>("/directory", context.host);
  } catch (error) {
    if (error instanceof PortalFailure && error.status === 404) notFound();
    return <PortalUnavailable lang={lang} />;
  }
  const c = text(lang);

  return (
    <DirectoryShell lang={lang} path="/jalur" timezone={directory.timezone} localToday={directory.local_today}>
      <section className="site-wrap directory-head">
        <h1>{c.dirAllTrailsTitle}</h1>
        <p className="directory-head-text">{c.dirAllTrailsHint}</p>
      </section>
      <section className="site-wrap trail-explorer">
        <TrailExplorer
          rows={flattenTrails(directory.mountains)}
          host={context.host}
          baseDomain={context.baseDomain}
          localDomain={context.localDomain}
          lang={lang}
        />
      </section>
    </DirectoryShell>
  );
}
