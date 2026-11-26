<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BasecampPhotoRequest;
use App\Models\BasecampPhoto;
use App\Services\Administration\BasecampGallery;
use App\Services\Administration\GalleryImage;
use App\Services\Authorization\AccessScopeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class BasecampGalleryController extends Controller
{
    public function index(Request $request, AccessScopeService $scope, int $basecamp)
    {
        $camp = $scope->basecamps($request->user())->findOrFail($basecamp);
        Gate::authorize('view', $camp);

        return view($request->header('X-Admin-Fragment') === 'gallery' ? 'admin.basecamps.gallery-photos' : 'admin.basecamps.gallery', ['camp' => $camp, 'photos' => $camp->photos()->get()]);
    }

    public function image(Request $request, AccessScopeService $scope, GalleryImage $images, int $basecamp, int $photo)
    {
        $camp = $scope->basecamps($request->user())->findOrFail($basecamp);
        Gate::authorize('view', $camp);

        return $images->response($camp->photos()->findOrFail($photo));
    }

    public function store(BasecampPhotoRequest $request, BasecampGallery $gallery, int $basecamp)
    {
        $gallery->upload($request->user(), $basecamp, $request->file('photos'));

        return $this->done($request, $basecamp, 201);
    }

    public function update(BasecampPhotoRequest $request, BasecampGallery $gallery, int $basecamp, int $photo)
    {
        $gallery->change($request->user(), $basecamp, $photo, $request->validated());

        return $this->done($request, $basecamp);
    }

    public function destroy(BasecampPhotoRequest $request, BasecampGallery $gallery, int $basecamp, int $photo)
    {
        $gallery->change($request->user(), $basecamp, $photo, null);

        return $this->done($request, $basecamp);
    }

    private function done(Request $request, int $basecamp, int $status = 200)
    {
        return $request->expectsJson() ? response()->json(['success' => true, 'message' => __('gallery.saved'), 'data' => ['photo_count' => BasecampPhoto::where('basecamp_id', $basecamp)->count()]], $status)
            : redirect()->route('admin.basecamps.gallery', $basecamp)->with('status', __('gallery.saved'));
    }
}
