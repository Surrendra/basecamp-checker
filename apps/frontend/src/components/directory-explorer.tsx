"use client";

import { useMemo, useState } from "react";
import type { DirectoryMountain, DirectoryTrail, DirectoryBasecamp, Language } from "@/lib/portal-types";
import { text } from "@/lib/copy";
import { buildBasecampUrl, displayBasecampHost } from "@/lib/hostname";

type Props = {
  mountains: DirectoryMountain[];
  host: string;
  baseDomain: string;
  localDomain: string;
  lang: Language;
  hasAnyGpx: boolean;
};

type FlattenedTrail = {
  mountain: DirectoryMountain;
  basecamp: DirectoryBasecamp;
  trail: DirectoryTrail;
};

function matchesText(query: string, ...values: (string | null | undefined)[]): boolean {
  if (!query) return true;
  return values.some((value) => (value || "").toLowerCase().includes(query));
}

export function DirectoryExplorer({ mountains, host, baseDomain, localDomain, lang, hasAnyGpx }: Props) {
  const c = text(lang);
  const [search, setSearch] = useState("");
  const [selectedMountainId, setSelectedMountainId] = useState<number | null>(null);
  const [gpxOnly, setGpxOnly] = useState(false);

  const normalizedQuery = search.trim().toLowerCase();
  const hasFilters = normalizedQuery !== "" || selectedMountainId !== null || gpxOnly;

  const filteredMountains = useMemo(() => {
    return mountains
      .filter((mountain) => selectedMountainId === null || mountain.id === selectedMountainId)
      .map((mountain) => {
        const mountainMatches = matchesText(normalizedQuery, mountain.name, mountain.code, mountain.description);
        const filteredBasecamps = mountain.basecamps
          .map((camp) => {
            const campMatches = matchesText(
              normalizedQuery,
              camp.name,
              camp.code,
              camp.subdomain,
              camp.address,
              camp.description,
              camp.phone,
            );
            const filteredTrails = camp.trails.filter((trail) => {
              if (gpxOnly && !trail.has_gpx) return false;
              if (!normalizedQuery) return true;
              return mountainMatches || campMatches || matchesText(normalizedQuery, trail.name, trail.code, trail.description);
            });
            const keepCamp = gpxOnly
              ? filteredTrails.length > 0
              : !normalizedQuery || mountainMatches || campMatches || filteredTrails.length > 0;
            return keepCamp ? { ...camp, trails: filteredTrails } : null;
          })
          .filter((camp): camp is DirectoryBasecamp => camp !== null);

        const keepMountain = gpxOnly
          ? filteredBasecamps.length > 0
          : !normalizedQuery || mountainMatches || filteredBasecamps.length > 0;

        return keepMountain ? { ...mountain, basecamps: filteredBasecamps } : null;
      })
      .filter((mountain): mountain is DirectoryMountain => mountain !== null);
  }, [mountains, selectedMountainId, normalizedQuery, gpxOnly]);

  const flattenedTrails = useMemo<FlattenedTrail[]>(() => {
    const list: FlattenedTrail[] = [];
    for (const mountain of filteredMountains) {
      for (const basecamp of mountain.basecamps) {
        for (const trail of basecamp.trails) {
          list.push({ mountain, basecamp, trail });
        }
      }
    }
    return list;
  }, [filteredMountains]);

  const visibleBasecampsCount = useMemo(
    () => filteredMountains.reduce((sum, mountain) => sum + mountain.basecamps.length, 0),
    [filteredMountains],
  );

  const locale = lang === "id" ? "id-ID" : "en-US";

  return (
    <>
      <section id="gunung" className="site-wrap section">
        <div className="section-heading">
          <div>
            <p className="eyebrow">{c.dirSectionEyebrow}</p>
            <h2>{c.dirSectionTitle}</h2>
          </div>
          <p>{c.dirSectionHint}</p>
        </div>

        {mountains.length > 0 && (
          <div className="directory-toolbar" role="search" aria-label={c.dirSearchLabel}>
            <div className="directory-search-row">
              <label className="sr-only" htmlFor="directory-search">{c.dirSearchLabel}</label>
              <input
                id="directory-search"
                type="search"
                className="directory-search-input"
                value={search}
                onChange={(event) => setSearch(event.target.value)}
                placeholder={c.dirSearchPlaceholder}
              />
              {hasAnyGpx && (
                <button
                  type="button"
                  className={`filter-toggle${gpxOnly ? " active" : ""}`}
                  aria-pressed={gpxOnly}
                  onClick={() => setGpxOnly((current) => !current)}
                >
                  {c.dirGpxOnly}
                </button>
              )}
              {hasFilters && (
                <button
                  type="button"
                  className="filter-reset"
                  onClick={() => {
                    setSearch("");
                    setSelectedMountainId(null);
                    setGpxOnly(false);
                  }}
                >
                  {c.dirResetFilter}
                </button>
              )}
            </div>

            {mountains.length > 1 && (
              <div className="filter-pills" role="group" aria-label={c.dirNavMountains}>
                <button
                  type="button"
                  className={`filter-pill${selectedMountainId === null ? " active" : ""}`}
                  onClick={() => setSelectedMountainId(null)}
                >
                  {c.dirAllMountains} ({mountains.length})
                </button>
                {mountains.map((mountain) => (
                  <button
                    key={mountain.id}
                    type="button"
                    className={`filter-pill${selectedMountainId === mountain.id ? " active" : ""}`}
                    onClick={() => setSelectedMountainId(mountain.id === selectedMountainId ? null : mountain.id)}
                  >
                    <span>{mountain.name}</span>
                    {mountain.elevation_meters && (
                      <small>{Number(mountain.elevation_meters).toLocaleString(locale)} m</small>
                    )}
                  </button>
                ))}
              </div>
            )}

            <p className="directory-result-summary">
              {c.dirShowingResults} <strong>{filteredMountains.length}</strong> {c.dirNavMountains.toLowerCase()} ·{" "}
              <strong>{visibleBasecampsCount}</strong> {c.dirBasecampsUnit} ·{" "}
              <strong>{flattenedTrails.length}</strong> {c.dirTrailsUnit}
            </p>
          </div>
        )}

        {mountains.length === 0 ? (
          <p className="empty-state">{c.dirEmptyMountains}</p>
        ) : filteredMountains.length === 0 ? (
          <div className="empty-state directory-empty">
            <p>{c.dirEmptySearch}</p>
            <button
              type="button"
              className="button outline"
              onClick={() => {
                setSearch("");
                setSelectedMountainId(null);
                setGpxOnly(false);
              }}
            >
              {c.dirResetFilter}
            </button>
          </div>
        ) : (
          <div id="basecamp" className="mountain-stack">
            {filteredMountains.map((mountain) => (
              <article key={mountain.id} className="mountain-block" aria-labelledby={`mountain-${mountain.id}`}>
                <header className="mountain-banner">
                  <div className="mountain-banner-main">
                    <div className="mountain-eyebrow-row">
                      <span className="code-pill">{mountain.code}</span>
                      {mountain.elevation_meters !== null && (
                        <span className="elevation-pill">
                          {Number(mountain.elevation_meters).toLocaleString(locale)} m dpl
                        </span>
                      )}
                    </div>
                    <h3 id={`mountain-${mountain.id}`}>{mountain.name}</h3>
                    {mountain.description && <p className="mountain-description">{mountain.description}</p>}
                  </div>
                  <div className="mountain-banner-stats">
                    <div>
                      <strong>{mountain.basecamps.length}</strong>
                      <span>{c.dirBasecampsUnit}</span>
                    </div>
                    <div>
                      <strong>{mountain.basecamps.reduce((sum, camp) => sum + camp.trails.length, 0)}</strong>
                      <span>{c.dirTrailsUnit}</span>
                    </div>
                  </div>
                </header>

                {mountain.basecamps.length === 0 ? (
                  <p className="empty-state">{c.dirNoBasecamps}</p>
                ) : (
                  <div className="basecamp-grid">
                    {mountain.basecamps.map((camp) => {
                      const portalHref = buildBasecampUrl(camp.subdomain, host, baseDomain, localDomain, `/?lang=${lang}`);
                      const readableHost = displayBasecampHost(camp.subdomain, host, baseDomain, localDomain);
                      const telephone = (camp.phone || "").replace(/[^+\d]/g, "");
                      const directions =
                        camp.latitude !== null && camp.longitude !== null
                          ? `https://www.openstreetmap.org/?mlat=${encodeURIComponent(camp.latitude)}&mlon=${encodeURIComponent(camp.longitude)}#map=15/${encodeURIComponent(camp.latitude)}/${encodeURIComponent(camp.longitude)}`
                          : null;

                      return (
                        <section
                          key={camp.id}
                          className="basecamp-card"
                          style={{ "--camp-color": camp.primary_color } as React.CSSProperties}
                          aria-labelledby={`basecamp-${camp.id}`}
                        >
                          <div className="basecamp-accent" aria-hidden="true" />
                          <div className="basecamp-card-inner">
                            <div className="basecamp-header">
                              <div>
                                <div className="basecamp-codes">
                                  <span className="code-pill subtle">{camp.code}</span>
                                  <span className="subdomain-pill" title={c.dirSubdomain}>{readableHost}</span>
                                </div>
                                <h4 id={`basecamp-${camp.id}`}>{camp.name}</h4>
                              </div>
                              <a className="button dark basecamp-portal-btn" href={portalHref}>
                                {c.dirOpenPortal} →
                              </a>
                            </div>

                            {camp.description && <p className="basecamp-description">{camp.description}</p>}

                            <dl className="basecamp-meta">
                              <div>
                                <dt>{c.address}</dt>
                                <dd>{camp.address || c.unavailable}</dd>
                              </div>
                              <div>
                                <dt>{c.phone}</dt>
                                <dd>
                                  {telephone ? (
                                    <a className="text-link" href={`tel:${telephone}`}>{camp.phone}</a>
                                  ) : (
                                    <span className="muted">{c.unavailable}</span>
                                  )}
                                </dd>
                              </div>
                              <div>
                                <dt>{c.dirCoordinates}</dt>
                                <dd>
                                  {directions ? (
                                    <a className="text-link" href={directions} target="_blank" rel="noopener noreferrer">
                                      {Number(camp.latitude).toFixed(5)}, {Number(camp.longitude).toFixed(5)} ↗
                                    </a>
                                  ) : (
                                    <span className="muted">{c.unavailable}</span>
                                  )}
                                </dd>
                              </div>
                            </dl>

                            <div className="basecamp-badges">
                              <span className="info-badge">
                                {camp.trails_count} {c.dirTrailsUnit}
                              </span>
                              <span className="info-badge">
                                {camp.regulations_count} {c.dirRegulationsUnit}
                              </span>
                              {camp.active_closures_count > 0 && (
                                <span className="info-badge warning">
                                  {camp.active_closures_count} {c.dirClosuresUnit}
                                </span>
                              )}
                            </div>

                            <div className="basecamp-trails">
                              <p className="eyebrow">{c.trails}</p>
                              {camp.trails.length === 0 ? (
                                <p className="muted small-empty">{c.dirNoTrails}</p>
                              ) : (
                                <ul className="basecamp-trail-list">
                                  {camp.trails.map((trail) => {
                                    const trailHref = buildBasecampUrl(
                                      camp.subdomain,
                                      host,
                                      baseDomain,
                                      localDomain,
                                      `/jalur/${trail.id}?lang=${lang}`,
                                    );
                                    return (
                                      <li key={trail.id} className="basecamp-trail-item">
                                        <div className="basecamp-trail-info">
                                          <div className="basecamp-trail-title-row">
                                            <strong>{trail.name}</strong>
                                            <span className="trail-code">{trail.code}</span>
                                          </div>
                                          {trail.description && (
                                            <p className="basecamp-trail-desc line-clamp-2">{trail.description}</p>
                                          )}
                                          <div className="basecamp-trail-tags">
                                            <span>
                                              {trail.distance_km !== null
                                                ? `${Number(trail.distance_km).toLocaleString(locale)} km`
                                                : `${c.distance}: ${c.unavailable}`}
                                            </span>
                                            {trail.has_gpx && <span className="tag-gpx">GPX</span>}
                                            {trail.is_closed_now ? (
                                              <span className="tag-warning">{c.dirClosedNow}</span>
                                            ) : trail.upcoming_closures_count > 0 ? (
                                              <span className="tag-warning">{c.dirClosureUpcoming}</span>
                                            ) : null}
                                          </div>
                                        </div>
                                        <a className="trail-open-link" href={trailHref}>
                                          {c.dirViewTrail} →
                                        </a>
                                      </li>
                                    );
                                  })}
                                </ul>
                              )}
                            </div>
                          </div>
                        </section>
                      );
                    })}
                  </div>
                )}
              </article>
            ))}
          </div>
        )}
      </section>

      <section id="jalur" className="trail-section">
        <div className="site-wrap section">
          <div className="section-heading">
            <div>
              <p className="eyebrow">{c.dirAllTrailsEyebrow}</p>
              <h2>{c.dirAllTrailsTitle}</h2>
            </div>
            <p>{c.dirAllTrailsHint}</p>
          </div>

          {flattenedTrails.length === 0 ? (
            <p className="empty-state">{hasFilters ? c.dirEmptySearch : c.noTrails}</p>
          ) : (
            <div className="quota-table-wrap directory-table-wrap">
              <table className="quota-table directory-table">
                <thead>
                  <tr>
                    <th>{c.dirColMountain}</th>
                    <th>{c.dirColBasecamp}</th>
                    <th>{c.dirColTrail}</th>
                    <th>{c.dirColDistance}</th>
                    <th>{c.dirColStatus}</th>
                    <th>{c.dirColAction}</th>
                  </tr>
                </thead>
                <tbody>
                  {flattenedTrails.map(({ mountain, basecamp, trail }) => {
                    const basecampHref = buildBasecampUrl(basecamp.subdomain, host, baseDomain, localDomain, `/?lang=${lang}`);
                    const trailHref = buildBasecampUrl(
                      basecamp.subdomain,
                      host,
                      baseDomain,
                      localDomain,
                      `/jalur/${trail.id}?lang=${lang}`,
                    );
                    return (
                      <tr key={trail.id}>
                        <td>
                          <strong>{mountain.name}</strong>
                          {mountain.elevation_meters !== null && (
                            <span className="table-sub">
                              {Number(mountain.elevation_meters).toLocaleString(locale)} m
                            </span>
                          )}
                        </td>
                        <td>
                          <a className="table-link" href={basecampHref}>{basecamp.name}</a>
                          <span className="table-sub">{basecamp.subdomain}</span>
                        </td>
                        <td>
                          <span className="table-trail-name">{trail.name}</span>
                          <span className="table-sub">{trail.code}</span>
                        </td>
                        <td>
                          {trail.distance_km !== null
                            ? `${Number(trail.distance_km).toLocaleString(locale)} km`
                            : c.unavailable}
                        </td>
                        <td>
                          <div className="table-badges">
                            {trail.has_gpx && <span className="tag-gpx">GPX</span>}
                            {trail.is_closed_now ? (
                              <span className="quota-warning">{c.dirClosedNow}</span>
                            ) : trail.upcoming_closures_count > 0 ? (
                              <span className="quota-warning">{c.dirClosureUpcoming}</span>
                            ) : (
                              <span className="tag-open">{c.dirTrailOpen}</span>
                            )}
                          </div>
                        </td>
                        <td>
                          <a className="text-link" href={trailHref}>{c.dirViewTrail} →</a>
                        </td>
                      </tr>
                    );
                  })}
                </tbody>
              </table>
            </div>
          )}
        </div>
      </section>
    </>
  );
}
