<?php

namespace App\Services\Administration;

use App\Models\User;
use App\Services\Authorization\AccessScopeService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class BasecampGallery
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
                if (! $files || count($files) > 3 || $camp->photos()->count() + count($files) > self::MAX_PHOTOS) {
                    throw ValidationException::withMessages(['photos' => __('gallery.limit')]);
                }
                $order = $camp->photos()->max('sort_order') ?? -1;
                foreach ($files as $file) {
                    $image = $this->images->upload($file, $camp->id);
                    $paths[] = $image['path'];
                    $photo = $camp->photos()->create($image + ['sort_order' => min(65535, ++$order)]);
                    $this->audit->record($actor, 'basecamp_photo.created', $photo);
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
            $photo = $camp->photos()->lockForUpdate()->findOrFail($photoId);
            if ($data !== null) {
                $photo->update(['caption' => $data['caption'] ?? null, 'sort_order' => $data['sort_order']]);
                $this->audit->record($actor, 'basecamp_photo.updated', $photo);

                return null;
            }
            $this->audit->record($actor, 'basecamp_photo.deleted', $photo);
            $photo->delete();

            return $photo->path;
        });
        if ($path) {
            // A failed filesystem deletion leaves only a private orphan, never a public photo.
            Storage::disk('local')->delete($path);
        }
    }
}
