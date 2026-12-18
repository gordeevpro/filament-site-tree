<?php

namespace GordeevPro\FilamentSiteTree\Support;

use GordeevPro\FilamentSiteTree\Models\SiteTreeItem;
use Illuminate\Support\Facades\Schema;

class SiteTreePaths
{
    private ?array $rows = null;

    public static function compose(int|string|null $parentId, ?string $slug, ?array $rows = null): string
    {
        $rows ??= self::rows();
        $segments = self::segment($slug) === null ? [] : [self::segment($slug)];
        $seen = [];
        $parentId = blank($parentId) ? null : (int) $parentId;

        while ($parentId !== null && isset($rows[$parentId]) && ! isset($seen[$parentId])) {
            $seen[$parentId] = true;
            [$parentId, $parentSlug] = $rows[$parentId];

            if (($segment = self::segment($parentSlug)) !== null) {
                array_unshift($segments, $segment);
            }
        }

        return '/' . implode('/', $segments);
    }

    public static function flush(): void
    {
        self::instance()->rows = null;
    }

    private static function rows(): array
    {
        $instance = self::instance();
        $table = (string) config('filament-site-tree.table', 'site_tree_items');

        if ($instance->rows !== null) {
            return $instance->rows;
        }

        if (! Schema::hasTable($table)) {
            return $instance->rows = [];
        }

        $modelClass = (string) config('filament-site-tree.model', SiteTreeItem::class);

        return $instance->rows = $modelClass::query()
            ->where('kind', SiteTreeItem::KIND_PAGE)
            ->toBase()
            ->get(['id', 'parent_id', 'slug'])
            ->mapWithKeys(fn (object $row): array => [
                (int) $row->id => [$row->parent_id === null ? null : (int) $row->parent_id, (string) ($row->slug ?? '')],
            ])
            ->all();
    }

    private static function segment(?string $slug): ?string
    {
        $home = (string) config('filament-site-tree.home_slug', 'home');
        $clean = trim((string) $slug, '/');

        return $clean === '' || $clean === $home ? null : $clean;
    }

    private static function instance(): self
    {
        app()->scopedIf(self::class);

        return app(self::class);
    }
}
