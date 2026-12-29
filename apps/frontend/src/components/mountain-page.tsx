import Link from "next/link";
import type { Directory, DirectoryMountain, Language } from "@/lib/portal-types";
import { countLabel, text } from "@/lib/copy";
import { trailStatus } from "@/lib/directory";
import { buildBasecampUrl } from "@/lib/hostname";
import { ClosureBadge } from "./closure-badge";
import { DirectoryShell } from "./directory-shell";

type Props = {
  directory: Directory;
  mountain: DirectoryMountain;
  host: string;
  baseDomain: string;
  localDomain: string;
  lang: Language;
};

export function MountainPage({ directory, mountain, host, baseDomain, localDomain, lang }: Props) {
  const c = text(lang);
  const locale = lang === "id" ? "id-ID" : "en-US";
  const portalUrl = (subdomain: string, path: string) =>
    buildBasecampUrl(subdomain, host, baseDomain, localDomain, `${path}?lang=${lang}`);

  return (
    <DirectoryShell
      lang={lang}
      path={`/gunung/${mountain.id}`}
      timezone={directory.timezone}
      localToday={directory.local_today}
    >
      <section className="site-wrap directory-head">
        <Link className="text-link" href={`/?lang=${lang}#gunung`}>← {c.dirBackMountains}</Link>
        <h1>{mountain.name}</h1>
        <p className="directory-head-facts">
          {mountain.elevation_meters !== null && (
            <span>{Number(mountain.elevation_meters).toLocaleString(locale)} {c.dirAboveSeaLevel}</span>
          )}
          <span>{countLabel(mountain.basecamps_count, c.dirBasecampUnit, c.dirBasecampsUnit)}</span>
          <span>{countLabel(mountain.trails_count, c.dirTrailUnit, c.dirTrailsUnit)}</span>
        </p>
        {mountain.description && <p className="directory-head-text">{mountain.description}</p>}
      </section>

      <section className="trail-section">
        <div className="site-wrap section directory-body">
          <h2>{c.dirNavBasecamps}</h2>
          {mountain.basecamps.length === 0 ? (
            <p className="empty-state">{c.dirNoBasecamps}</p>
          ) : (
            <div className="basecamp-grid">
              {mountain.basecamps.map((camp) => (
                <article
                  key={camp.id}
                  className="basecamp-card"
                  style={{ "--camp-color": camp.primary_color } as React.CSSProperties}
                  aria-labelledby={`basecamp-${camp.id}`}
                >
                  <div>
                    <h3 id={`basecamp-${camp.id}`}>{camp.name}</h3>
                    <p className="basecamp-address">{camp.address || `${c.address}: ${c.unavailable}`}</p>
                  </div>
                  <ClosureBadge trails={camp.trails} lang={lang} />
                  <div className="basecamp-trails">
                    <h4>{countLabel(camp.trails_count, c.dirTrailUnit, c.dirTrailsUnit)}</h4>
                    {camp.trails.length === 0 ? (
                      <p className="basecamp-address">{c.dirNoTrails}</p>
                    ) : (
                      <ul>
                        {camp.trails.map((trail) => (
                          <li key={trail.id}>
                            <a href={portalUrl(camp.subdomain, `/jalur/${trail.id}`)}>{trail.name}</a>
                            {trailStatus(trail) === "closed" && <span className="tag-warning">{c.dirClosedNow}</span>}
                          </li>
                        ))}
                      </ul>
                    )}
                  </div>
                  <a className="button dark" href={portalUrl(camp.subdomain, "/")}>
                    {c.dirOpenPortal} →<span className="sr-only"> {camp.name}</span>
                  </a>
                </article>
              ))}
            </div>
          )}
        </div>
      </section>
    </DirectoryShell>
  );
}
