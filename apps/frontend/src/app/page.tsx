import { Suspense } from "react";
import Link from "next/link";
import { notFound } from "next/navigation";
import { portalHost, portalFetch, PortalFailure } from "@/lib/portal";
import { buildBaseDomainUrl } from "@/lib/hostname";
import type { Directory, Profile, Language } from "@/lib/portal-types";
import { text } from "@/lib/copy";
import { PortalShell, PortalSkeleton, PortalUnavailable, Mark, localDateTime } from "@/components/portal-shell";
import { HeroCarousel } from "@/components/hero-carousel";
import { PhotoGallery } from "@/components/photo-gallery";
import { LandingPage } from "@/components/landing-page";

type Props = { searchParams: Promise<{ lang?: string }> };
export default function Page(props: Props) { return <Suspense fallback={<PortalSkeleton />}><Home {...props} /></Suspense>; }
async function Home({ searchParams }: Props) {
  const context = await portalHost(); const query = await searchParams; const lang: Language = query.lang === "en" ? "en" : "id"; const c = text(lang);
  if (!context.label) {
    if (!context.isBaseDomain) notFound();
    let directory: Directory;
    try {
      directory = await portalFetch<Directory>("/directory", context.host);
    } catch (error) {
      if (error instanceof PortalFailure && error.status === 404) notFound();
      return <PortalUnavailable lang={lang} />;
    }
    return <LandingPage directory={directory} host={context.host} baseDomain={context.baseDomain} localDomain={context.localDomain} lang={lang} />;
  }
  let profile: Profile;
  try { profile = await portalFetch<Profile>("/basecamp", context.host); } catch (error) { if (error instanceof PortalFailure && error.status === 404) notFound(); return <PortalUnavailable lang={lang} />; }
  const b = profile.basecamp; const telephone = (b.phone || "").replace(/[^+\d]/g, "");
  const directions = b.latitude !== null && b.longitude !== null ? `https://www.openstreetmap.org/?mlat=${encodeURIComponent(b.latitude)}&mlon=${encodeURIComponent(b.longitude)}#map=15/${encodeURIComponent(b.latitude)}/${encodeURIComponent(b.longitude)}` : null;
  const directoryUrl = buildBaseDomainUrl(context.host, context.baseDomain, context.localDomain, `/?lang=${lang}`);
  return <PortalShell profile={profile} lang={lang} directoryUrl={directoryUrl}>
    <HeroCarousel photos={profile.carousel || []} name={b.name} lang={lang}><div className="site-wrap hero-content"><p className="eyebrow light">{b.mountain.name} · {c.updated}</p><h1>{c.hero}</h1><p className="hero-intro">{c.intro}</p><a className="button gold" href="#jalur">{c.explore}</a><div className="hero-stats"><div><span>{c.elevation}</span><strong>{b.mountain.elevation_meters ? `${Number(b.mountain.elevation_meters).toLocaleString(lang)} m` : "—"}</strong></div><div><span>{c.routes}</span><strong>{profile.trails.length}</strong></div><div><span>{c.timezone}</span><strong>UTC +08</strong></div></div></div></HeroCarousel>
    <section id="tentang" className="site-wrap section about-grid"><div><p className="eyebrow">{c.about}</p><h2>{c.aboutTitle}</h2></div><div className="about-copy"><p className="lead">{b.description || c.aboutHint}</p>{b.address && <p className="muted">{b.address}</p>}<a className="text-link" href="#kontak">{c.contact}</a></div></section>
    <section id="jalur" className="trail-section"><div className="site-wrap section"><div className="section-heading"><div><p className="eyebrow">{c.check}</p><h2>{c.trails}</h2></div><p>{c.map} · {c.quota}</p></div><div className="trail-grid">{profile.trails.map((trail, index) => <Link className="trail-card" key={trail.id} href={`/jalur/${trail.id}?lang=${lang}`}><div className={`trail-art trail-art-${index % 3}`}><Mark /><span>{trail.has_gpx ? "GPX" : "BASECAMP"}</span></div><div className="trail-card-body"><p className="eyebrow">{b.mountain.name}</p><h3>{trail.name}</h3><p className="line-clamp-3">{trail.description || c.aboutHint}</p><div className="trail-card-bottom"><span>{trail.distance_km !== null ? `${Number(trail.distance_km).toLocaleString(lang)} km` : c.unavailable}</span><strong>{c.detail}</strong></div></div></Link>)}</div>{!profile.trails.length && <p className="empty-state">{c.noTrails}</p>}</div></section>
    <section className="site-wrap section notices-grid"><div><p className="eyebrow">{c.notices}</p><h2>{c.closures}</h2><p className="muted">{c.timezone}</p></div><div className="closure-list">{profile.closures.length ? profile.closures.map((closure, index) => <article className="closure-card" key={index}><span className="closure-icon" aria-hidden="true">!</span><div><h3>{closure.trail_name}</h3><p className="closure-date">{localDateTime(closure.starts_at, lang)} — {localDateTime(closure.ends_at, lang)}</p><p>{closure.reason}</p></div></article>) : <p className="empty-state">{c.noClosures}</p>}</div></section>
    <section id="peraturan" className="rules-section"><div className="site-wrap section"><p className="eyebrow">{c.rules}</p><div className="section-heading"><h2>{c.check}</h2><p>{c.rulesHint}</p></div><div className="regulations">{profile.regulations.map(rule => <details key={rule.code}><summary><span>{rule.title}</span><span className="rule-meta">{c.version} {rule.version} · {rule.is_required ? c.required : c.optional}</span></summary><div className="regulation-content">{rule.content}</div></details>)}</div>{!profile.regulations.length && <p className="empty-state">{c.noRules}</p>}</div></section>
    <section id="kontak" className="site-wrap section contact-grid"><div><p className="eyebrow">{c.contact}</p><h2>{b.name}</h2><p>{c.hours}</p>{b.address && <div className="contact-line"><strong>{c.address}</strong><p>{b.address}</p></div>}<div className="contact-actions">{telephone ? <a className="button dark" href={`tel:${telephone}`}>{c.phone}</a> : <p className="muted">{c.noContact}</p>}{directions && <a className="button outline" href={directions} target="_blank" rel="noopener noreferrer">{c.directions}</a>}</div></div>{profile.reservations_enabled && <aside className="booking-card"><Mark /><h3>{c.book}</h3><p>{c.bookHint}</p><span className="booking-tag">SIMAKSI · {c.updated}</span></aside>}</section>
    <PhotoGallery photos={profile.gallery || []} name={b.name} lang={lang} />
  </PortalShell>;
}
