<?php

namespace GordeevPro\FilamentSiteTree;

use Illuminate\Support\ServiceProvider;

class SiteTreeServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/filament-site-tree.php', 'filament-site-tree');
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__ . '/../resources/views', 'filament-site-tree');
        $this->loadTranslationsFrom(__DIR__ . '/../resources/lang', 'filament-site-tree');

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../config/filament-site-tree.php' => config_path('filament-site-tree.php'),
            ], 'filament-site-tree-config');

            $this->publishes([
                __DIR__ . '/../database/migrations/create_site_tree_items_table.php.stub' => database_path('migrations/' . date('Y_m_d_His') . '_create_site_tree_items_table.php'),
            ], 'filament-site-tree-migrations');

            $this->publishes([
                __DIR__ . '/../resources/lang' => $this->app->langPath('vendor/filament-site-tree'),
            ], 'filament-site-tree-translations');

            $this->publishes([
                __DIR__ . '/../resources/views' => resource_path('views/vendor/filament-site-tree'),
            ], 'filament-site-tree-views');
        }
    }
}
