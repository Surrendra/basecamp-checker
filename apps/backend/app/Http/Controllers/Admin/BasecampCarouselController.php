<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BasecampCarouselRequest;
use App\Models\BasecampCarouselImage;
use App\Services\Administration\BasecampCarousel;
use App\Services\Administration\GalleryImage;
use App\Services\Authorization\AccessScopeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class BasecampCarouselController extends Controller
{
    public function basecamps(Request $request, AccessScopeService $scope)
    {
        Gate::authorize('basecamps.view');

        return view('admin.basecamps.carousels', ['camps' => $scope->basecamps($request->user())->withCount('carouselImages')->orderBy('name')->paginate(20)]);
    }

    public function index(Request $request, AccessScopeService $scope, int $basecamp)
    {
        $camp = $scope->basecamps($request->user())->findOrFail($basecamp);
        Gate::authorize('view', $camp);

        return view($request->header('X-Admin-Fragment') === 'gallery' ? 'admin.basecamps.carousel-images' : 'admin.basecamps.carousel', ['camp' => $camp, 'photos' => $camp->carouselImages()->get()]);
    }

    public function image(Request $request, AccessScopeService $scope, GalleryImage $images, int $basecamp, int $photo)
    {
        $camp = $scope->basecamps($request->user())->findOrFail($basecamp);
        Gate::authorize('view', $camp);

        return $images->response($camp->carouselImages()->findOrFail($photo));
    }

    public function store(BasecampCarouselRequest $request, BasecampCarousel $gallery, int $basecamp)
    {
        $gallery->upload($request->user(), $basecamp, $request->file('photos'));

        return $this->done($request, $basecamp, 201);
    }

    public function update(BasecampCarouselRequest $request, BasecampCarousel $gallery, int $basecamp, int $photo)
    {
        $gallery->change($request->user(), $basecamp, $photo, $request->validated());

        return $this->done($request, $basecamp);
    }

    public function destroy(BasecampCarouselRequest $request, BasecampCarousel $gallery, int $basecamp, int $photo)
    {
        $gallery->change($request->user(), $basecamp, $photo, null);

        return $this->done($request, $basecamp);
    }

    private function done(Request $request, int $basecamp, int $status = 200)
    {
        return $request->expectsJson() ? response()->json(['success' => true, 'message' => __('carousel.saved'), 'data' => ['photo_count' => BasecampCarouselImage::where('basecamp_id', $basecamp)->count()]], $status)
            : redirect()->route('admin.basecamps.carousel', $basecamp)->with('status', __('carousel.saved'));
    }
}
