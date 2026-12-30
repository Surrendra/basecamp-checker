import Link from "next/link";
import basecampLogo from "@/assets/basecamp-logo.png";
import type { Language } from "@/lib/portal-types";
import { text } from "@/lib/copy";
import { HashScroll } from "./hash-scroll";
import { ProjectNotice } from "./project-notice";

type Props = {
  lang: Language;
  /** Path of the current page, so the language switch stays on it. */
  path: string;
  timezone: string;
  localToday: string;
  children: React.ReactNode;
};

/** Header and footer shared by the base-domain directory pages. */
export function DirectoryShell({ lang, path, timezone, localToday, children }: Props) {
  const c = text(lang);
  const root = `/?lang=${lang}`;
  const trailsHref = `/jalur?lang=${lang}`;
  const switchHref = `${path}?lang=${lang === "id" ? "en" : "id"}`;

  return (
    <div lang={lang}>
      <HashScroll />
      <a className="skip-link" href="#content">
        {lang === "id" ? "Lewati ke konten" : "Skip to content"}
      </a>

      <header className="site-header">
        <div className="site-wrap header-inner">
          <Link href={root} className="brand">
            {/* Static asset import emits to /_next/static/media and avoids /_next/image in production. */}
            {/* eslint-disable-next-line @next/next/no-img-element */}
            <img
              src={basecampLogo.src}
              alt=""
              width={46}
              height={46}
              className="brand-logo"
              decoding="async"
            />
            <span>
              <strong>AkuMendaki</strong>
              <small>{c.dirSubtitle}</small>
            </span>
          </Link>

          <nav aria-label={lang === "id" ? "Navigasi direktori" : "Directory navigation"}>
            <Link href={`${root}#gunung`}>{c.dirNavMountains}</Link>
            <Link href={trailsHref} aria-current={path === "/jalur" ? "page" : undefined}>{c.dirNavTrails}</Link>
            <Link href={`${root}#panduan`}>{c.dirNavGuide}</Link>
            <Link href={`${root}#persiapan`}>{c.dirNavPreparation}</Link>
          </nav>

          <Link
            className="language-switch"
            href={switchHref}
            aria-label={lang === "id" ? "Switch to English" : "Ganti ke Bahasa Indonesia"}
          >
            {lang === "id" ? "EN" : "ID"}
          </Link>
        </div>
      </header>

      <main id="content">{children}</main>

      <ProjectNotice lang={lang} />

      <footer className="site-footer">
        <div className="site-wrap">
          <div className="footer-grid">
            <div className="footer-brand-col">
              <div className="brand">
                {/* eslint-disable-next-line @next/next/no-img-element */}
                <img
                  src={basecampLogo.src}
                  alt=""
                  width={44}
                  height={44}
                  className="footer-logo"
                  loading="lazy"
                />
                <span>
                  <strong>AkuMendaki</strong>
                  <small>{c.dirSubtitle}</small>
                </span>
              </div>
              <p className="footer-desc">{c.dirFooter}</p>
            </div>

            <div className="footer-col">
              <p className="footer-heading">{c.footerNav}</p>
              <ul className="footer-links">
                <li><Link href={`${root}#gunung`}>{c.dirNavMountains}</Link></li>
                <li><Link href={trailsHref}>{c.dirNavTrails}</Link></li>
                <li><Link href={`${root}#panduan`}>{c.dirNavGuide}</Link></li>
                <li><Link href={`${root}#persiapan`}>{c.dirNavPreparation}</Link></li>
                <li><Link href={`${root}#tanya-jawab`}>{c.dirNavFaq}</Link></li>
              </ul>
            </div>

            <div className="footer-col">
              <p className="footer-heading">{c.footerEcosystem}</p>
              <ul className="footer-links">
                <li>
                  <a
                    className="footer-primary-domain"
                    href="https://yaha-labs.com"
                    target="_blank"
                    rel="noopener noreferrer"
                  >
                    <span>yaha-labs.com ↗</span>
                    <small>{c.footerMainDomainLabel}</small>
                  </a>
                </li>
                <li>
                  <Link href={switchHref}>
                    {c.footerLanguage}: {lang === "id" ? "English" : "Bahasa Indonesia"}
                  </Link>
                </li>
                <li className="footer-meta-item">{timezone} · UTC +08</li>
              </ul>
            </div>
          </div>

          <div className="footer-bottom">
            <span>
              © {localToday.slice(0, 4)} AkuMendaki · {c.footerMainDomainLabel}:{" "}
              <a className="footer-inline-link" href="https://yaha-labs.com" target="_blank" rel="noopener noreferrer">
                yaha-labs.com
              </a>
            </span>
          </div>
        </div>
      </footer>
    </div>
  );
}
