export type Trail = { id: number; code: string; name: string; description: string | null; distance_km: string | null; has_gpx: boolean };
export type Closure = { trail_id: number; trail_name: string; starts_at: string; ends_at: string; reason: string };
export type MapProviders = Record<"topo" | "satellite", {url:string;max_zoom:number;attribution:string;logo_url?:string;logo_link?:string}> & { terrain?: { url:string; max_zoom:number; attribution:string } };
export type Profile = {
  carousel: GalleryPhoto[];
  gallery: GalleryPhoto[];
  map_providers: MapProviders;
  basecamp: { name: string; subdomain: string; description: string | null; address: string | null; phone: string | null; latitude: string | null; longitude: string | null; primary_color: string; mountain: { name: string; elevation_meters: string | null } };
  trails: Trail[]; closures: Closure[]; regulations: { code: string; version: number; title: string; content: string; is_required: boolean }[];
  timezone: string; local_today: string; reservations_enabled: boolean; online_booking_available: false;
};
export type Geometry = { segments: number[][][]; lines: string[]; count: number; elevation: { gain: number | null; loss: number | null; minimum: number | null; maximum: number | null; readings: number; partial: boolean; profiles: string[]; distance_km: number } };
export type TrailDetail = { trail: Trail; geometry: Geometry | null; closures: Closure[] };
export type Availability = { dates: { date: string; configured: boolean; capacity: number | null; remaining: number | null; closure_affected: boolean }[]; timezone: string; informational_only: true };
export type Language = "id" | "en";
export type GalleryPhoto = { id: number; caption: string | null; width: number; height: number };

export type DirectoryTrail = Trail & {
  is_closed_now: boolean;
  upcoming_closures_count: number;
};

export type DirectoryBasecamp = {
  id: number;
  code: string;
  name: string;
  subdomain: string;
  description: string | null;
  address: string | null;
  phone: string | null;
  latitude: string | null;
  longitude: string | null;
  primary_color: string;
  trails_count: number;
  active_closures_count: number;
  regulations_count: number;
  trails: DirectoryTrail[];
};

export type DirectoryMountain = {
  id: number;
  code: string;
  name: string;
  description: string | null;
  elevation_meters: string | null;
  basecamps_count: number;
  trails_count: number;
  basecamps: DirectoryBasecamp[];
};

export type DirectorySummary = {
  mountains_count: number;
  basecamps_count: number;
  trails_count: number;
  gpx_trails_count: number;
  active_closures_count: number;
};

export type Directory = {
  summary: DirectorySummary;
  mountains: DirectoryMountain[];
  timezone: string;
  local_today: string;
  online_booking_available: false;
};
