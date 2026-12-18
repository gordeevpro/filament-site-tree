![Site Tree for Filament 5 by Gordeev.Pro](docs/cover.jpg)

# Site Tree for Filament

Drag-and-drop nested site structure, header and footer menu switches, search indexing toggles, and cached frontend menus for Filament 5.

**Filament 5** · Laravel 12/13 · PHP 8.4+ · Apache-2.0 · [Русская инструкция](README.ru.md)

## Features

- Nested page and link tree with SortableJS drag-and-drop and keyboard-accessible row actions (`Move up`, `Move down`, `Nest`, `Move out`).
- Inline switches for Header menu, Footer menu, and Search indexing with parent-visibility inheritance indicators.
- Loop protection and transactional sibling renumbering on every move.
- Supports Page slugs, external URLs, named Laravel routes, `mailto:` and `tel:` links, plus multilingual JSON titles.
- Versioned cached frontend menu builder (`SiteMenu::header()`, `SiteMenu::footer()`) with automatic cache invalidation.
- Ships with English, Russian, and Simplified Chinese translations.

## Installation

```sh
composer require gordeevpro/filament-site-tree
php artisan vendor:publish --tag=filament-site-tree-migrations
php artisan migrate
```

Optionally publish the config file:

```sh
php artisan vendor:publish --tag=filament-site-tree-config
```

## Setup

Register `SiteTreePlugin` in your Filament panel provider:

```php
use GordeevPro\FilamentSiteTree\SiteTreePlugin;

return $panel
    ->plugins([
        SiteTreePlugin::make()
            ->navigationGroup('Content')
            ->navigationSort(1),
    ]);
```

## Rendering Menus on the Frontend

```php
use GordeevPro\FilamentSiteTree\Support\SiteMenu;

$headerMenu = SiteMenu::header(app()->getLocale());
$footerMenu = SiteMenu::footer(app()->getLocale());
```

Each entry contains `id`, `title`, `url`, `target`, `icon`, `kind`, and nested `children`.

## Verification

Nest a page under another page, enable it in the header and reload the tree. Check the order in `SiteMenu::header()`.

## Support

If this package saves your team time, you can support ongoing maintenance of our open-source Filament 5 packages:

[![Support Gordeev.Pro on Boosty](https://img.shields.io/badge/Support%20on-Boosty-F15F2C?style=for-the-badge&logo=boosty&logoColor=white)](https://boosty.to/gordeevpro)

## License

Apache License 2.0. See [LICENSE.md](LICENSE.md) and [NOTICE](NOTICE).
