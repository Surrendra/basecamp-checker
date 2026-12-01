<?php

namespace App\Services\Administration;

use App\Models\User;
use App\Services\Authorization\AccessScopeService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class BasecampCarousel
{
    public const MAX_PHOTOS = 20;

    public function __construct(private AccessScopeService $scope, private AccessManager $access, private GalleryImage $images, private AuditWriter $audit) {}

    public function upload(User $actor, int $basecampId, array $files): void
    {
        $paths = [];
        try {
            DB::transaction(function () use ($actor, $basecampId, $files, &$paths): void {
                $this->access->lock();
                $actor = $actor->fresh();
                $camp = $this->scope->basecamps($actor)->lockForUpdate()->findOrFail($basecampId);
                Gate::forUser($actor)->authorize('update', $camp);
                if (! $files || count($files) > 3 || $camp->carouselImages()->count() + count($files) > self::MAX_PHOTOS) {
                    throw ValidationException::withMessages(['photos' => __('carousel.limit')]);
                }
                $order = $camp->carouselImages()->max('sort_order') ?? -1;
                foreach ($files as $file) {
                    $image = $this->images->upload($file, $camp->id, true);
                    $paths[] = $image['path'];
                    $photo = $camp->carouselImages()->create($image + ['sort_order' => min(65535, ++$order)]);
                    $this->audit->record($actor, 'basecamp_carousel_image.created', $photo);
                }
            });
        } catch (\Throwable $e) {
            foreach ($paths as $path) {
                Storage::disk('local')->delete($path);
            }
            throw $e;
        }
    }

    public function change(User $actor, int $basecampId, int $photoId, ?array $data): void
    {
        $path = DB::transaction(function () use ($actor, $basecampId, $photoId, $data): ?string {
            $this->access->lock();
            $actor = $actor->fresh();
            $camp = $this->scope->basecamps($actor)->lockForUpdate()->findOrFail($basecampId);
            Gate::forUser($actor)->authorize('update', $camp);
            $photo = $camp->carouselImages()->lockForUpdate()->findOrFail($photoId);
            if ($data !== null) {
                $photo->update(['caption' => $data['caption'] ?? null, 'sort_order' => $data['sort_order'], 'is_active' => $data['is_active']]);
                $this->audit->record($actor, 'basecamp_carousel_image.updated', $photo);

                return null;
            }
            $this->audit->record($actor, 'basecamp_carousel_image.deleted', $photo);
            $photo->delete();

            return $photo->path;
        });
        if ($path) {
            // A failed filesystem deletion leaves only a private orphan, never a public photo.
            Storage::disk('local')->delete($path);
        }
    }
}
