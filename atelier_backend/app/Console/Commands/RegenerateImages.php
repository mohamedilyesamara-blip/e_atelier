<?php

namespace App\Console\Commands;

use App\Models\Banner;
use App\Models\Product;
use App\Models\ProductCollection;
use App\Models\Testimonial;
use App\Support\ImageVariants;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;

/**
 * Resizes the photos uploaded before their sizes existed, or all of them after a size changed.
 */
#[Signature('images:regenerate {--force : Recréer aussi les tailles qui existent déjà}')]
#[Description('Crée les différentes tailles des photos (articles, bannières, collections, avis)')]
class RegenerateImages extends Command
{
    /**
     * @var list<class-string<Model>>
     */
    private const MODELS = [Product::class, Banner::class, ProductCollection::class, Testimonial::class];

    public function handle(): int
    {
        foreach (self::MODELS as $class) {
            $count = 0;

            $class::query()->lazyById()->each(function (Model $model) use (&$count): void {
                foreach ($model->imageSizes() as $attribute => $sizes) {
                    foreach ($model->imagePaths($model->getAttribute($attribute)) as $path) {
                        ImageVariants::generate($path, $sizes, $this->option('force'));
                        $count++;
                    }
                }
            });

            $this->components->info(class_basename($class).' : '.$count.' photo(s) traitée(s).');
        }

        return self::SUCCESS;
    }
}
