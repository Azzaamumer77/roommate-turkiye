<?php

namespace App\Domains\Media;

use App\Domains\Media\Models\PropertyPhoto;
use App\Domains\Property\Models\Property;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/** The only place property photos are stored, ordered and removed. */
final class PhotoLibrary
{
    public function __construct(private readonly PhotoProcessor $processor) {}

    public function disk(): Filesystem
    {
        return Storage::disk(config('media.disk'));
    }

    /** @throws InvalidPhoto */
    public function add(Property $property, string $path, ?int $uploadedBy): PropertyPhoto
    {
        $processed = $this->processor->process($path);
        $uuid = (string) Str::uuid();

        try {
            return DB::transaction(function () use ($property, $processed, $uuid, $uploadedBy) {
                // Locked so parallel uploads cannot pass the limit together.
                Property::query()->whereKey($property->id)->lockForUpdate()->firstOrFail();

                if ($property->photos()->count() >= config('media.max_per_property')) {
                    throw new InvalidPhoto('too_many');
                }

                $photo = new PropertyPhoto([
                    'uuid' => $uuid,
                    'property_id' => $property->id,
                    'uploaded_by' => $uploadedBy,
                    'position' => (int) $property->photos()->max('position') + 1,
                    'width' => $processed['width'],
                    'height' => $processed['height'],
                    'bytes' => array_sum(array_map(strlen(...), $processed['files'])),
                ]);

                foreach ($processed['files'] as $variant => $contents) {
                    $this->disk()->put($photo->path($variant), $contents);
                }
                $photo->save();

                return $photo;
            });
        } catch (Throwable $e) {
            $this->disk()->deleteDirectory($uuid);

            throw $e;
        }
    }

    /**
     * Puts the photos in the given order; the first becomes the cover. Photos
     * left out of the list keep their order after the listed ones.
     *
     * @param  list<int>  $ids
     */
    public function reorder(Property $property, array $ids): void
    {
        DB::transaction(function () use ($property, $ids) {
            $rank = array_flip($ids);

            $property->photos()->lockForUpdate()->get()
                ->sortBy(fn (PropertyPhoto $p) => [$rank[$p->id] ?? count($ids), $p->position])
                ->values()
                ->each(fn (PropertyPhoto $p, int $i) => $p->update(['position' => $i + 1]));
        });
    }

    /** The record goes first: a leftover file is harmless, a broken picture is not. */
    public function delete(PropertyPhoto $photo): void
    {
        $photo->delete();
        $this->disk()->deleteDirectory($photo->uuid);
    }
}
