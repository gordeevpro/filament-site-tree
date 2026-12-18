<?php

return [
    'table' => 'site_tree_items',
    'model' => \GordeevPro\FilamentSiteTree\Models\SiteTreeItem::class,
    'home_slug' => 'home',
    'locales' => ['en'],
    'default_locale' => null,
    'cache_prefix' => 'filament-site-tree',
    'excluded_routes' => [
        '/^debugbar\./',
        '/^filament(\.|-)/',
        '/^livewire\./',
        '/^generated::/',
        '/^storage\./',
        '/^ignition\./',
        '/^sanctum\./',
    ],
];
