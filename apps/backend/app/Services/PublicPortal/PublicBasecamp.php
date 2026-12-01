<?php

namespace App\Services\PublicPortal;

use App\Models\Basecamp;
use App\Models\BasecampRegulation;
use App\Models\HikingTrail;
use App\Models\Reservation;
use App\Models\TrailClosure;
use App\Models\TrailQuota;
use App\Services\Administration\ReservationCapacity;
use App\Services\Administration\TrailGpx;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class PublicBasecamp
{
    public function __construct(private PublicHostname $hostname) {}

    public function resolve(Request $request): Basecamp
    {
        $host = $request->header('X-Basecamp-Host', $request->getHost());
        $label = $this->hostname->subdomain($host);
        abort_if($label === null, 404);

        return Basecamp::where('subdomain', $label)->where('status', 'active')->whereHas('mountain', fn ($q) => $q->where('status', 'active'))->with(['mountain', 'settings'])->firstOrFail();
    }

    public function trail(Basecamp $basecamp, int $id): HikingTrail
    {
        return $basecamp->hikingTrails()->where('status', 'active')->findOrFail($id);
    }

    public function summary(HikingTrail $trail): array
    {
        return ['id' => $trail->id, 'code' => $trail->code, 'name' => $trail->name, 'description' => $trail->description, 'distance_km' => $trail->distance_km, 'has_gpx' => (bool) $trail->gpx_path];
    }

    public function closures(Basecamp $camp, ?int $trailId = null): array
    {
        return TrailClosure::whereHas('hikingTrail', fn ($q) => $q->where('basecamp_id', $camp->id)->where('status', 'active'))->when($trailId, fn ($q) => $q->where('hiking_trail_id', $trailId))->where('ends_at', '>', now('UTC'))->with('hikingTrail:id,name')->orderBy('starts_at')->limit(30)->get()->map(fn ($c) => ['trail_id' => $c->hiking_trail_id, 'trail_name' => $c->hikingTrail->name, 'starts_at' => $c->starts_at->toIso8601String(), 'ends_at' => $c->ends_at->toIso8601String(), 'reason' => $c->reason])->all();
    }

    public function profile(Basecamp $camp): array
    {
        $now = now('UTC');
        $settings = $camp->settings;
        $color = $settings?->primary_color;
        $regulations = BasecampRegulation::where('basecamp_id', $camp->id)->effectiveAt($now)->orderBy('code')->orderByDesc('version')->get()->unique('code')->take(50)->map(fn ($r) => ['code' => $r->code, 'version' => $r->version, 'title' => $r->title, 'content' => $r->content, 'is_required' => $r->is_required])->values()->all();

        return ['basecamp' => ['name' => $settings?->public_name ?: $camp->name, 'subdomain' => $camp->subdomain, 'description' => $settings?->public_description ?: $camp->mountain->description, 'address' => $camp->address, 'phone' => $camp->contact_phone, 'latitude' => $camp->latitude, 'longitude' => $camp->longitude, 'primary_color' => is_string($color) && preg_match('/\A#[0-9a-f]{6}\z/iD', $color) ? $color : '#234b3c', 'mountain' => ['name' => $camp->mountain->name, 'elevation_meters' => $camp->mountain->elevation_meters]],
            'map_providers' => config('trails.maps'),
            'carousel' => $camp->carouselImages()->where('is_active', true)->limit(20)->get()->map(fn ($photo) => ['id' => $photo->id, 'caption' => $photo->caption, 'width' => $photo->width, 'height' => $photo->height])->all(),
            'gallery' => $camp->photos()->limit(20)->get()->map(fn ($photo) => ['id' => $photo->id, 'caption' => $photo->caption, 'width' => $photo->width, 'height' => $photo->height])->all(),
            'trails' => $camp->hikingTrails()->where('status', 'active')->orderBy('name')->limit(100)->get()->map(fn ($t) => $this->summary($t))->all(), 'closures' => $this->closures($camp), 'regulations' => $regulations, 'timezone' => config('trails.timezone'), 'local_today' => now(config('trails.timezone'))->format('Y-m-d'), 'online_booking_available' => false];
    }

    public function detail(Basecamp $camp, HikingTrail $trail): array
    {
        $geometry = null;
        if ($trail->gpx_path) {
            try {
                $files = app(TrailGpx::class);
                $parsed = $files->preview($files->content($trail->gpx_path));
                $geometry = ['segments' => $parsed['scene']['geo'], 'lines' => $parsed['lines'], 'count' => $parsed['count'], 'elevation' => $parsed['elevation']];
            } catch (ValidationException|HttpExceptionInterface $e) {
                if ($e instanceof HttpExceptionInterface && $e->getStatusCode() !== 404) {
                    throw $e;
                }
            }
        }

        return ['trail' => $this->summary($trail), 'geometry' => $geometry, 'closures' => $this->closures($camp, $trail->id)];
    }

    public function availability(HikingTrail $trail, string $from, int $days): array
    {
        $start = CarbonImmutable::createFromFormat('!Y-m-d', $from, config('trails.timezone'));
        $end = $start->addDays($days);
        $quotas = TrailQuota::where('hiking_trail_id', $trail->id)->where('quota_date', '>=', $from)->where('quota_date', '<', $end->format('Y-m-d'))->get()->keyBy(fn ($q) => $q->quota_date->format('Y-m-d'));
        // Group allocation dates in PHP after a bounded date-range query; no database time-zone tables required.
        $used = [];
        $allocated = Reservation::where('hiking_trail_id', $trail->id)->whereIn('status', ReservationCapacity::ALLOCATED)->where('starts_at', '>=', $start->utc())->where('starts_at', '<', $end->utc())->select(['id', 'starts_at'])->withCount('participants')->get();
        foreach ($allocated as $r) {
            $date = $r->starts_at->copy()->timezone(config('trails.timezone'))->format('Y-m-d');
            $used[$date] = ($used[$date] ?? 0) + $r->participants_count;
        }
        $closures = TrailClosure::where('hiking_trail_id', $trail->id)->where('starts_at', '<', $end->utc())->where('ends_at', '>', $start->utc())->get(['starts_at', 'ends_at']);
        $dates = [];
        for ($i = 0; $i < $days; $i++) {
            $day = $start->addDays($i);
            $date = $day->format('Y-m-d');
            $q = $quotas->get($date);
            $affected = $closures->contains(fn ($c) => $c->starts_at->lt($day->addDay()->utc()) && $c->ends_at->gt($day->utc()));
            $dates[] = ['date' => $date, 'configured' => (bool) $q, 'capacity' => $q?->capacity, 'remaining' => $q ? max(0, $q->capacity - ($used[$date] ?? 0)) : null, 'closure_affected' => $affected];
        }

        return ['dates' => $dates, 'timezone' => config('trails.timezone'), 'informational_only' => true];
    }
}
