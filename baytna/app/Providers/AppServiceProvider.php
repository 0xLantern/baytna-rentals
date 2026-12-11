<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Every field, entry, column, filter and action label goes through __(), so lang/ar.json translates it.
        $translate = fn ($component) => method_exists($component, 'translateLabel') ? $component->translateLabel() : null;

        foreach ([
            \Filament\Schemas\Components\Component::class,
            \Filament\Tables\Columns\Column::class,
            \Filament\Tables\Filters\BaseFilter::class,
            \Filament\Actions\Action::class,
        ] as $class) {
            $class::configureUsing($translate);
        }
    }
}
