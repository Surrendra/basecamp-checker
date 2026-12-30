import Link from "next/link";
import basecampLogo from "@/assets/basecamp-logo.png";
import type { Directory, Language } from "@/lib/portal-types";
import { countLabel, text } from "@/lib/copy";
import { ClosureBadge } from "./closure-badge";
import { DirectoryShell } from "./directory-shell";

type Props = { directory: Directory; baseDomain: string; lang: Language };

export function LandingPage({ directory, baseDomain, lang }: Props) {
  const c = text(lang);
  const { summary } = directory;
  const locale = lang === "id" ? "id-ID" : "en-US";

  return (
    <DirectoryShell lang={lang} path="/" timezone={directory.timezone} localToday={directory.local_today}>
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
            <Link className="button hero-outline" href={`/jalur?lang=${lang}`}>
              {c.dirCtaTrails}
            </Link>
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

      <section id="gunung" className="site-wrap section">
        <div className="section-heading">
          <div>
            <p className="eyebrow">{c.dirSectionEyebrow}</p>
            <h2>{c.dirSectionTitle}</h2>
          </div>
          <p>{c.dirSectionHint}</p>
        </div>

        {directory.mountains.length === 0 ? (
          <p className="empty-state">{c.dirEmptyMountains}</p>
        ) : (
          <>
            <ul className="mountain-grid">
              {directory.mountains.map((mountain) => (
                <li key={mountain.id}>
                  <Link className="mountain-card" href={`/gunung/${mountain.id}?lang=${lang}`}>
                    <span className="mountain-card-elevation">
                      {mountain.elevation_meters !== null
                        ? `${Number(mountain.elevation_meters).toLocaleString(locale)} ${c.dirAboveSeaLevel}`
                        : `${c.elevation}: ${c.unavailable}`}
                    </span>
                    <h3>{mountain.name}</h3>
                    <p>
                      {countLabel(mountain.basecamps_count, c.dirBasecampUnit, c.dirBasecampsUnit)} ·{" "}
                      {countLabel(mountain.trails_count, c.dirTrailUnit, c.dirTrailsUnit)}
                    </p>
                    <ClosureBadge trails={mountain.basecamps.flatMap((camp) => camp.trails)} lang={lang} />
                    <span className="mountain-card-action">{c.dirViewMountain} →</span>
                  </Link>
                </li>
              ))}
            </ul>
            <p className="directory-more">
              <Link className="button outline" href={`/jalur?lang=${lang}`}>
                {c.dirCtaTrails} →
              </Link>
            </p>
          </>
        )}
      </section>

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
    </DirectoryShell>
  );
}
