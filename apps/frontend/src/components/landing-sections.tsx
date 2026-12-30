import type { Directory, Language } from "@/lib/portal-types";
import { text } from "@/lib/copy";
import { flattenTrails, rankByElevation } from "@/lib/directory";
import { buildBasecampUrl } from "@/lib/hostname";
import { landingContent } from "@/lib/landing-content";
import { Mark } from "./portal-shell";

const MAX_TRAILS = 6;
const MAX_BARS = 10;

export function ElevationComparison({ directory, lang }: { directory: Directory; lang: Language }) {
  const c = text(lang);
  const l = landingContent(lang);
  const locale = lang === "id" ? "id-ID" : "en-US";
  const ranked = rankByElevation(directory.mountains).slice(0, MAX_BARS);
  // One bar on its own compares nothing.
  if (ranked.length < 2) return null;
  return (
    <section className="site-wrap section elevation-compare">
      <div>
        <h2>{l.elevationTitle}</h2>
        <p className="muted">{l.elevationHint}</p>
      </div>
      <ol className="elevation-bars">
        {ranked.map((mountain) => (
          <li key={mountain.id}>
            <span className="elevation-bar-name">{mountain.name}</span>
            <span className="elevation-bar-row">
              <span
                className="elevation-bar"
                style={{ "--bar": mountain.meters / ranked[0].meters } as React.CSSProperties}
                aria-hidden="true"
              />
              <span className="elevation-bar-value">
                {mountain.meters.toLocaleString(locale)} {c.dirAboveSeaLevel}
              </span>
            </span>
          </li>
        ))}
      </ol>
    </section>
  );
}

type GpxProps = { directory: Directory; host: string; baseDomain: string; localDomain: string; lang: Language };

export function GpxTrails({ directory, host, baseDomain, localDomain, lang }: GpxProps) {
  const l = landingContent(lang);
  const trails = flattenTrails(directory.mountains).filter((trail) => trail.hasGpx).slice(0, MAX_TRAILS);
  if (trails.length === 0) return null;
  return (
    <section className="trail-section">
      <div className="site-wrap section">
        <div className="section-heading">
          <h2>{l.gpxTitle}</h2>
          <p>{l.gpxHint}</p>
        </div>
        <div className="gpx-grid">
          {trails.map((trail, index) => (
            <a
              key={trail.id}
              className="trail-card"
              href={buildBasecampUrl(trail.subdomain, host, baseDomain, localDomain, `/jalur/${trail.id}?lang=${lang}`)}
            >
              <div className={`trail-art trail-art-${index % 3}`}><Mark /><span>GPX</span></div>
              <div className="trail-card-body">
                <h3>{trail.name}</h3>
                <div className="trail-card-bottom">
                  <span>{trail.mountainName}</span>
                  <strong>{l.gpxAction} →</strong>
                </div>
              </div>
            </a>
          ))}
        </div>
      </div>
    </section>
  );
}

export function Preparation({ lang }: { lang: Language }) {
  const l = landingContent(lang);
  return (
    <section id="persiapan" className="prep-section">
      <div className="site-wrap section prep-grid">
        <div>
          <h2>{l.prepTitle}</h2>
          <p>{l.prepHint}</p>
        </div>
        <ul className="prep-list">
          {l.prep.map((item) => (
            <li key={item.title}>
              <h3>{item.title}</h3>
              <p>{item.body}</p>
            </li>
          ))}
        </ul>
      </div>
    </section>
  );
}

export function Faq({ lang }: { lang: Language }) {
  const l = landingContent(lang);
  return (
    <section id="tanya-jawab" className="site-wrap section faq-grid">
      <div>
        <h2>{l.faqTitle}</h2>
        <p className="muted">{l.faqHint}</p>
      </div>
      <div className="regulations">
        {l.faq.map((item) => (
          <details key={item.title}>
            <summary>{item.title}</summary>
            <p className="regulation-content">{item.body}</p>
          </details>
        ))}
      </div>
    </section>
  );
}
