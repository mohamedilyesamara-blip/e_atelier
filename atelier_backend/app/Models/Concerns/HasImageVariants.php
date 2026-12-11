<?php

namespace App\Models\Concerns;

use App\Support\ImageVariants;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * For models with uploaded photos: resizes new photos into the sizes the shop displays, and deletes
 * the files of photos that were removed, unless another record still shows them (demo photos are
 * shared). Files are only touched once the change is committed.
 */
trait HasImageVariants
{
    /**
     * @return array<string, array<string, int>> Photo attribute => width of each size, in pixels.
     */
    abstract public function imageSizes(): array;

    protected static function bootHasImageVariants(): void
    {
        static::saved(function (Model $model): void {
            foreach ($model->imageSizes() as $attribute => $sizes) {
                if (! $model->isDirty($attribute)) {
                    continue;
                }

                $before = $model->imagePaths($model->getOriginal($attribute));
                $after = $model->imagePaths($model->getAttribute($attribute));

                DB::afterCommit(function () use ($model, $attribute, $sizes, $before, $after): void {
                    foreach ($after as $path) {
                        ImageVariants::generate($path, $sizes);
                    }

                    $model->deleteUnusedImages($attribute, array_diff($before, $after));
                });
            }
        });

        static::deleted(function (Model $model): void {
            foreach (array_keys($model->imageSizes()) as $attribute) {
                $paths = $model->imagePaths($model->getAttribute($attribute));

                DB::afterCommit(fn () => $model->deleteUnusedImages($attribute, $paths));
            }
        });
    }

    /**
     * Paths on the public disk of the photos stored in an attribute.
     *
     * @return list<string>
     */
    public function imagePaths(mixed $value): array
    {
        return blank($value) ? [] : [(string) $value];
    }

    /**
     * For an attribute holding a single photo: the public URL of each of its sizes.
     *
     * @return array<string, string>|null
     */
    public function imageSizeUrls(string $attribute): ?array
    {
        $path = $this->imagePaths($this->getAttribute($attribute))[0] ?? null;

        return $path === null ? null : ImageVariants::urls($path, array_keys($this->imageSizes()[$attribute]));
    }

    /**
     * Whether a record still shows this photo.
     */
    protected function imageIsUsed(string $attribute, string $path): bool
    {
        return static::query()->where($attribute, $path)->exists();
    }

    /**
     * @param  array<array-key, string>  $paths
     */
    private function deleteUnusedImages(string $attribute, array $paths): void
    {
        foreach ($paths as $path) {
            if (! $this->imageIsUsed($attribute, $path)) {
                ImageVariants::delete($path);
            }
        }
    }
}
