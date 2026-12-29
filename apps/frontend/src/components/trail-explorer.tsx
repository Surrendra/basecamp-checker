"use client";

import { useState } from "react";
import Link from "next/link";
import type { Language } from "@/lib/portal-types";
import { countLabel, text } from "@/lib/copy";
import { filterTrails, type TrailRow } from "@/lib/directory";
import { buildBasecampUrl } from "@/lib/hostname";

type Props = {
  rows: TrailRow[];
  host: string;
  baseDomain: string;
  localDomain: string;
  lang: Language;
};

export function TrailExplorer({ rows, host, baseDomain, localDomain, lang }: Props) {
  const c = text(lang);
  const locale = lang === "id" ? "id-ID" : "en-US";
  const [query, setQuery] = useState("");
  const [mountainId, setMountainId] = useState<number | null>(null);
  const [gpxOnly, setGpxOnly] = useState(false);

  const visible = filterTrails(rows, { query, mountainId, gpxOnly });
  const mountains = [...new Map(rows.map((row) => [row.mountainId, row.mountainName]))];
  const hasFilters = query.trim() !== "" || mountainId !== null || gpxOnly;
  const portalUrl = (subdomain: string, path: string) =>
    buildBasecampUrl(subdomain, host, baseDomain, localDomain, `${path}?lang=${lang}`);
  const reset = () => {
    setQuery("");
    setMountainId(null);
    setGpxOnly(false);
  };

  if (rows.length === 0) return <p className="empty-state">{c.noTrails}</p>;

  return (
    <>
      <div className="directory-toolbar" role="search" aria-label={c.dirSearchLabel}>
        <input
          type="search"
          className="directory-search-input"
          value={query}
          onChange={(event) => setQuery(event.target.value)}
          placeholder={c.dirSearchPlaceholder}
          aria-label={c.dirSearchLabel}
        />
        {mountains.length > 1 && (
          <select
            className="filter-select"
            value={mountainId ?? ""}
            onChange={(event) => setMountainId(event.target.value ? Number(event.target.value) : null)}
            aria-label={c.dirColMountain}
          >
            <option value="">{c.dirAllMountains}</option>
            {mountains.map(([id, name]) => <option key={id} value={id}>{name}</option>)}
          </select>
        )}
        {rows.some((row) => row.hasGpx) && (
          <button
            type="button"
            className={`filter-toggle${gpxOnly ? " active" : ""}`}
            aria-pressed={gpxOnly}
            onClick={() => setGpxOnly((current) => !current)}
          >
            {c.dirGpxOnly}
          </button>
        )}
        {hasFilters && <button type="button" className="filter-reset" onClick={reset}>{c.dirResetFilter}</button>}
      </div>

      <p className="directory-result-summary" role="status">
        {c.dirShowingResults} {countLabel(visible.length, c.dirTrailUnit, c.dirTrailsUnit)}
      </p>

      {visible.length === 0 ? (
        <p className="empty-state">{c.dirEmptySearch}</p>
      ) : (
        // Explicit roles keep the table semantics when CSS turns rows into cards on phones.
        <table className="trail-table" role="table">
          <thead role="rowgroup">
            <tr role="row">
              {[c.dirColTrail, c.dirColMountain, c.dirColBasecamp, c.dirColDistance, c.dirColStatus].map((label) => (
                <th key={label} role="columnheader" scope="col">{label}</th>
              ))}
            </tr>
          </thead>
          <tbody role="rowgroup">
            {visible.map((row) => (
              <tr key={row.id} role="row">
                <td role="cell" className="trail-table-name">
                  <a href={portalUrl(row.subdomain, `/jalur/${row.id}`)}>{row.name}</a>
                </td>
                <td role="cell" data-label={c.dirColMountain}>
                  <Link href={`/gunung/${row.mountainId}?lang=${lang}`}>{row.mountainName}</Link>
                </td>
                <td role="cell" data-label={c.dirColBasecamp}>
                  <a href={portalUrl(row.subdomain, "/")}>{row.basecampName}</a>
                </td>
                <td role="cell" data-label={c.dirColDistance}>
                  {row.distanceKm !== null ? `${Number(row.distanceKm).toLocaleString(locale)} km` : c.unavailable}
                </td>
                <td role="cell" data-label={c.dirColStatus}>
                  <span className="table-badges">
                    {row.status === "open" ? (
                      <span className="tag-open">{c.dirTrailOpen}</span>
                    ) : (
                      <span className="tag-warning">{row.status === "closed" ? c.dirClosedNow : c.dirClosureUpcoming}</span>
                    )}
                    {row.hasGpx && <span className="tag-gpx">GPX</span>}
                  </span>
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      )}
    </>
  );
}
