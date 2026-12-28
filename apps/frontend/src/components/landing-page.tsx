import Link from "next/link";
import basecampLogo from "@/assets/basecamp-logo.png";
import type { Directory, Language } from "@/lib/portal-types";
import { text } from "@/lib/copy";
import { DirectoryExplorer } from "./directory-explorer";

type Props = {
  directory: Directory;
  host: string;
  baseDomain: string;
  localDomain: string;
  lang: Language;
};

export function LandingPage({ directory, host, baseDomain, localDomain, lang }: Props) {
  const c = text(lang);
  const { summary } = directory;
  const locale = lang === "id" ? "id-ID" : "en-US";
  const root = `/?lang=${lang}`;

  return (
    <div lang={lang}>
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
            <a href="#gunung">{c.dirNavMountains}</a>
            <a href="#basecamp">{c.dirNavBasecamps}</a>
            <a href="#jalur">{c.dirNavTrails}</a>
            <a href="#panduan">{c.dirNavGuide}</a>
          </nav>

          <Link
            className="language-switch"
            href={`/?lang=${lang === "id" ? "en" : "id"}`}
            aria-label={lang === "id" ? "Switch to English" : "Ganti ke Bahasa Indonesia"}
          >
            {lang === "id" ? "EN" : "ID"}
          </Link>
        </div>
      </header>

      <main id="content">
        <section className="hero">
          <div className="hero-landscape" role="img" aria-label={c.illustration} />
          <div className="hero-shade" aria-hidden="true" />
          <div className="site-wrap hero-content">
            <p className="eyebrow light">
              {c.dirEyebrow} · {baseDomain}
            </p>
            <h1>{c.dirHero}</h1>
            <p className="hero-intro">{c.dirIntro}</p>
            <div className="landing-hero-actions">
              <a className="button gold" href="#gunung">
                {c.dirCtaMountains}
              </a>
              <a className="button hero-outline" href="#jalur">
                {c.dirCtaTrails}
              </a>
            </div>
            <div className="hero-stats landing-hero-stats">
              <div>
                <span>{c.dirStatMountains}</span>
                <strong>{summary.mountains_count.toLocaleString(locale)}</strong>
              </div>
              <div>
                <span>{c.dirStatBasecamps}</span>
                <strong>{summary.basecamps_count.toLocaleString(locale)}</strong>
              </div>
              <div>
                <span>{c.dirStatTrails}</span>
                <strong>{summary.trails_count.toLocaleString(locale)}</strong>
              </div>
              <div>
                <span>{c.timezone}</span>
                <strong>UTC +08</strong>
              </div>
            </div>
          </div>
        </section>

        <DirectoryExplorer
          mountains={directory.mountains}
          host={host}
          baseDomain={baseDomain}
          localDomain={localDomain}
          lang={lang}
          hasAnyGpx={summary.gpx_trails_count > 0}
        />

        <section id="panduan" className="site-wrap section guide-grid">
          <div>
            <p className="eyebrow">{c.dirGuideEyebrow}</p>
            <h2>{c.dirGuideTitle}</h2>
            <div className="guide-steps">
              <div className="guide-step">
                <h3>{c.dirGuideStep1Title}</h3>
                <p>{c.dirGuideStep1Body}</p>
              </div>
              <div className="guide-step">
                <h3>{c.dirGuideStep2Title}</h3>
                <p>{c.dirGuideStep2Body}</p>
              </div>
              <div className="guide-step">
                <h3>{c.dirGuideStep3Title}</h3>
                <p>{c.dirGuideStep3Body}</p>
              </div>
            </div>
          </div>

          <aside className="booking-card">
            {/* eslint-disable-next-line @next/next/no-img-element */}
            <img
              src={basecampLogo.src}
              alt=""
              width={60}
              height={60}
              className="booking-logo"
              loading="lazy"
            />
            <h3>{c.book}</h3>
            <p>{c.bookHint}</p>
            <span className="booking-tag">
              SIMAKSI · {c.updated}
            </span>
          </aside>
        </section>
      </main>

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
                <li><a href="#gunung">{c.dirNavMountains}</a></li>
                <li><a href="#basecamp">{c.dirNavBasecamps}</a></li>
                <li><a href="#jalur">{c.dirNavTrails}</a></li>
                <li><a href="#panduan">{c.dirNavGuide}</a></li>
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
                  <Link href={`/?lang=${lang === "id" ? "en" : "id"}`}>
                    {c.footerLanguage}: {lang === "id" ? "English" : "Bahasa Indonesia"}
                  </Link>
                </li>
                <li className="footer-meta-item">{directory.timezone} · UTC +08</li>
              </ul>
            </div>
          </div>

          <div className="footer-bottom">
            <span>
              © {directory.local_today.slice(0, 4)} AkuMendaki · {c.footerMainDomainLabel}:{" "}
              <a className="footer-inline-link" href="https://yaha-labs.com" target="_blank" rel="noopener noreferrer">
                yaha-labs.com
              </a>
            </span>
            <span>{c.book}</span>
          </div>
        </div>
      </footer>
    </div>
  );
}
