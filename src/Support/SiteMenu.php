<?php

namespace GordeevPro\FilamentSiteTree\Support;

use GordeevPro\FilamentSiteTree\Models\SiteTreeItem;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class SiteMenu
{
    public static function header(?string $locale = null): array
    {
        return self::build('in_header', $locale);
    }

    public static function footer(?string $locale = null): array
    {
        return self::build('in_footer', $locale);
    }

    public static function build(string $flag, ?string $locale = null): array
    {
        if (! in_array($flag, SiteTree::MENU_FLAGS, true)) {
            return [];
        }

        $table = (string) config('filament-site-tree.table', 'site_tree_items');

        if (! Schema::hasTable($table)) {
            return [];
        }

        $locale ??= app()->getLocale();
        $version = (int) Cache::get(self::versionKey(), 0);
        $cacheKey = self::prefix() . ".{$version}.{$flag}.{$locale}";

        return Cache::rememberForever($cacheKey, fn (): array => self::compute($flag, $locale));
    }

    public static function flush(): void
    {
        Cache::forever(self::versionKey(), (int) Cache::get(self::versionKey(), 0) + 1);
        SiteTreePaths::flush();
    }

    private static function compute(string $flag, string $locale): array
    {
        $modelClass = (string) config('filament-site-tree.model', SiteTreeItem::class);
        $items = $modelClass::query()
            ->where('is_published', true)
            ->orderBy('sort')
            ->orderBy('id')
            ->get();

        $rows = [];
        foreach ($items as $item) {
            if ($item->kind === SiteTreeItem::KIND_PAGE) {
                $rows[$item->id] = [$item->parent_id, (string) ($item->slug ?? '')];
            }
        }

        $entries = [];
        foreach ($items as $item) {
            $entries[$item->parent_id ?? 0][] = [
                'id' => $item->id,
                'sort' => $item->sort,
                'visible' => (bool) $item->{$flag},
                'title' => $item->titleFor($locale, true),
                'url' => $item->href($rows),
                'target' => $item->target,
                'icon' => $item->icon,
                'kind' => $item->kind,
            ];
        }

        return self::branch($entries, 0, []);
    }

    private static function branch(array $entries, int $parentId, array $seen): array
    {
        $items = $entries[$parentId] ?? [];

        usort($items, fn (array $a, array $b): int => [$a['sort'], $a['id']] <=> [$b['sort'], $b['id']]);

        $menu = [];

        foreach ($items as $item) {
            if (! $item['visible'] || blank($item['title'])) {
                continue;
            }

            $children = isset($seen[$item['id']])
                ? []
                : self::branch($entries, $item['id'], $seen + [$item['id'] => true]);

            $menu[] = [
                'id' => $item['id'],
                'title' => $item['title'],
                'url' => $item['url'],
                'target' => $item['target'],
                'icon' => $item['icon'],
                'kind' => $item['kind'],
                'children' => $children,
            ];
        }

        return $menu;
    }

    private static function prefix(): string
    {
        return (string) config('filament-site-tree.cache_prefix', 'filament-site-tree');
    }

    private static function versionKey(): string
    {
        return self::prefix() . '.version';
    }
}
