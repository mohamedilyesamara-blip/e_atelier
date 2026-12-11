<?php

namespace App\Filament\Resources\Testimonials\Pages;

use App\Filament\Resources\Testimonials\TestimonialResource;
use App\Models\Testimonial;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

class ManageTestimonials extends ManageRecords
{
    protected static string $resource = TestimonialResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('viewHomePage')
                ->label('Voir la page d’accueil')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->url(fn (): string => rtrim((string) config('app.frontend_url'), '/').'/')
                ->openUrlInNewTab(),
            CreateAction::make()
                ->label('Nouvel avis')
                ->icon(Heroicon::OutlinedPlus)
                ->createAnother(false)
                // New reviews go to the end of the list.
                ->mutateDataUsing(fn (array $data): array => [
                    ...$data,
                    'position' => (int) Testimonial::max('position') + 1,
                ]),
        ];
    }
}
