<?php

namespace App\Http\Controllers\PublicPortal;

use App\Http\Controllers\Controller;
use App\Http\Requests\PublicPortal\AvailabilityRequest;
use App\Services\Administration\GalleryImage;
use App\Services\PublicPortal\PublicBasecamp;
use App\Services\PublicPortal\PublicHostname;
use Illuminate\Http\Request;

class BasecampController extends Controller
{
    public function carouselImage(Request $request, PublicBasecamp $service, GalleryImage $images, int $photo)
    {
        $camp = $service->resolve($request);

        return $images->response($camp->carouselImages()->where('is_active', true)->findOrFail($photo));
    }

    public function photo(Request $request, PublicBasecamp $service, GalleryImage $images, int $photo)
    {
        $camp = $service->resolve($request);

        return $images->response($camp->photos()->findOrFail($photo));
    }

    private function respond(array $data)
    {
        return response()->json(['data' => $data])->header('Cache-Control', 'private, no-store')->header('Vary', 'Host, X-Basecamp-Host')->header('X-Content-Type-Options', 'nosniff');
    }

    public function directory(Request $request, PublicBasecamp $service, PublicHostname $hostname)
    {
        $host = $request->header('X-Basecamp-Host', $request->getHost());
        abort_unless($hostname->isBaseDomain($host), 404);

        return $this->respond($service->directory());
    }

    public function profile(Request $request, PublicBasecamp $service)
    {
        return $this->respond($service->profile($service->resolve($request)));
    }

    public function trail(Request $request, PublicBasecamp $service, int $trail)
    {
        $camp = $service->resolve($request);

        return $this->respond($service->detail($camp, $service->trail($camp, $trail)));
    }

    public function availability(AvailabilityRequest $request, PublicBasecamp $service, int $trail)
    {
        $camp = $service->resolve($request);

        return $this->respond($service->availability($service->trail($camp, $trail), $request->input('from', now(config('trails.timezone'))->format('Y-m-d')), $request->integer('days', 14)));
    }
}
