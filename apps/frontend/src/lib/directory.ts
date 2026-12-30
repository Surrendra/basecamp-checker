import type { DirectoryMountain, DirectoryTrail } from "./portal-types";

export type TrailStatus = "closed" | "scheduled" | "open";

/** Only what the trail list shows or searches, so nothing else is sent to the browser. */
export type TrailRow = {
  id: number;
  code: string;
  name: string;
  description: string | null;
  distanceKm: string | null;
  hasGpx: boolean;
  status: TrailStatus;
  mountainId: number;
  mountainName: string;
  basecampName: string;
  basecampAddress: string | null;
  subdomain: string;
};

export type TrailFilters = { query: string; mountainId: number | null; gpxOnly: boolean };

export function findMountain(mountains: DirectoryMountain[], id: string): DirectoryMountain | null {
  return mountains.find((mountain) => String(mountain.id) === id) ?? null;
}

export function trailStatus(trail: Pick<DirectoryTrail, "is_closed_now" | "upcoming_closures_count">): TrailStatus {
  if (trail.is_closed_now) return "closed";
  return trail.upcoming_closures_count > 0 ? "scheduled" : "open";
}

/** Counts trails, not closure periods: one trail can have several periods. */
export function countClosures(trails: DirectoryTrail[]): { closed: number; scheduled: number } {
  const statuses = trails.map(trailStatus);
  return {
    closed: statuses.filter((status) => status === "closed").length,
    scheduled: statuses.filter((status) => status === "scheduled").length,
  };
}

export function flattenTrails(mountains: DirectoryMountain[]): TrailRow[] {
  return mountains.flatMap((mountain) =>
    mountain.basecamps.flatMap((basecamp) =>
      basecamp.trails.map((trail) => ({
        id: trail.id,
        code: trail.code,
        name: trail.name,
        description: trail.description,
        distanceKm: trail.distance_km,
        hasGpx: trail.has_gpx,
        status: trailStatus(trail),
        mountainId: mountain.id,
        mountainName: mountain.name,
        basecampName: basecamp.name,
        basecampAddress: basecamp.address,
        subdomain: basecamp.subdomain,
      })),
    ),
  );
}

/** Highest first; mountains without a usable elevation are left out rather than drawn as zero. */
export function rankByElevation(mountains: DirectoryMountain[]): { id: number; name: string; meters: number }[] {
  return mountains
    .map(({ id, name, elevation_meters }) => ({ id, name, meters: Number(elevation_meters) }))
    .filter(({ meters }) => Number.isFinite(meters) && meters > 0)
    .sort((a, b) => b.meters - a.meters);
}

export function filterTrails(rows: TrailRow[], { query, mountainId, gpxOnly }: TrailFilters): TrailRow[] {
  const needle = query.trim().toLowerCase();
  return rows.filter((row) => {
    if (mountainId !== null && row.mountainId !== mountainId) return false;
    if (gpxOnly && !row.hasGpx) return false;
    if (!needle) return true;
    return [row.name, row.code, row.description, row.mountainName, row.basecampName, row.basecampAddress, row.subdomain]
      .some((value) => (value || "").toLowerCase().includes(needle));
  });
}
