import Link from "next/link";
import type { Language, Profile } from "@/lib/portal-types";
import { text } from "@/lib/copy";
export function Mark({ className = "" }: { className?: string }) { return <svg viewBox="0 0 40 40" fill="none" className={className} aria-hidden="true"><path d="m4 31 12-22 8 14 5-8 8 16H4Z" stroke="currentColor" strokeWidth="2" strokeLinejoin="round"/><path d="m12 17 4 5 4-5" stroke="currentColor" strokeWidth="2"/></svg>; }
export function PortalShell({ profile, lang, children, trailId }: { profile: Profile; lang: Language; children: React.ReactNode; trailId?: number }) {
  const c = text(lang); const { basecamp } = profile; const root = `/?lang=${lang}`;
  return <div lang={lang} style={{ "--camp-color": basecamp.primary_color } as React.CSSProperties}>
    <a className="skip-link" href="#content">{lang === "id" ? "Lewati ke konten" : "Skip to content"}</a>
    <header className="site-header"><div className="site-wrap header-inner"><Link href={root} className="brand"><span className="brand-mark"><Mark /></span><span><strong>{basecamp.name}</strong><small>{basecamp.mountain.name}</small></span></Link><nav aria-label={lang === "id" ? "Navigasi utama" : "Main navigation"}>
      <Link href={`${root}#tentang`}>{c.about}</Link><Link href={`${root}#jalur`}>{c.trails}</Link><Link href={`${root}#peraturan`}>{c.rules}</Link><Link href={`${root}#galeri`}>{lang === "id" ? "Galeri" : "Gallery"}</Link><Link href={`${root}#kontak`}>{c.contact}</Link>
    </nav><Link className="language-switch" href={`${trailId ? `/jalur/${trailId}` : "/"}?lang=${lang === "id" ? "en" : "id"}`} aria-label={lang === "id" ? "Switch to English" : "Ganti ke Bahasa Indonesia"}>{lang === "id" ? "EN" : "ID"}</Link></div></header>
    <main id="content">{children}</main><footer className="site-footer"><div className="site-wrap"><div className="footer-top"><div className="brand"><Mark className="footer-mark"/><span><strong>{basecamp.name}</strong><small>{basecamp.mountain.name}</small></span></div><p>{c.footer}</p></div><div className="footer-bottom"><span>AkuMendaki · {profile.timezone}</span><span>{c.book}</span></div></div></footer>
  </div>;
}
export function PortalSkeleton() { return <main className="site-wrap portal-message"><Mark className="message-mark"/><h1>AkuMendaki</h1><p>Memuat informasi basecamp / Loading basecamp information…</p><div className="skeleton-bar"/></main>; }
export function PortalUnavailable({ lang }: { lang: Language }) { const c=text(lang);return <main className="site-wrap portal-message" lang={lang}><Mark className="message-mark"/><p className="eyebrow">AkuMendaki</p><h1>{c.error}</h1><p>{c.errorHint}</p><a className="button dark" href={`?lang=${lang}`}>{c.retry}</a></main>; }
export const localDateTime = (value: string, lang: Language) => new Intl.DateTimeFormat(lang === "id" ? "id-ID" : "en-GB", { dateStyle: "medium", timeStyle: "short", timeZone: "Asia/Makassar" }).format(new Date(value));
