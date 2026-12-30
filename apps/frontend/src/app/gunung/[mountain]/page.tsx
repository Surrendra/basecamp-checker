import { Suspense } from "react";
import { notFound } from "next/navigation";
import { portalHost, portalFetch, PortalFailure } from "@/lib/portal";
import { findMountain } from "@/lib/directory";
import type { Directory, Language } from "@/lib/portal-types";
import { PortalSkeleton, PortalUnavailable } from "@/components/portal-shell";
import { MountainPage } from "@/components/mountain-page";

type Props = { params: Promise<{ mountain: string }>; searchParams: Promise<{ lang?: string }> };

export default function Page(props: Props) {
  return <Suspense fallback={<PortalSkeleton />}><Mountain {...props} /></Suspense>;
}

async function Mountain({ params, searchParams }: Props) {
  const context = await portalHost();
  if (!context.isBaseDomain) notFound();
  const { mountain: id } = await params;
  if (!/^\d+$/.test(id)) notFound();
  const lang: Language = (await searchParams).lang === "en" ? "en" : "id";

  let directory: Directory;
  try {
    directory = await portalFetch<Directory>("/directory", context.host);
  } catch (error) {
    if (error instanceof PortalFailure && error.status === 404) notFound();
    return <PortalUnavailable lang={lang} />;
  }
  const mountain = findMountain(directory.mountains, id);
  if (!mountain) notFound();

  return (
    <MountainPage
      directory={directory}
      mountain={mountain}
      host={context.host}
      baseDomain={context.baseDomain}
      localDomain={context.localDomain}
      lang={lang}
    />
  );
}
