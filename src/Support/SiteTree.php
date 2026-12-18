<?php

namespace GordeevPro\FilamentSiteTree\Support;

use GordeevPro\FilamentSiteTree\Models\SiteTreeItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SiteTree
{
    private const ROOT = 0;

    public const MENU_FLAGS = ['in_header', 'in_footer'];

    private array $nodes = [];

    private array $children = [];

    public function __construct(iterable $items)
    {
        $rows = [];

        foreach ($items as $item) {
            $item = (array) $item;
            $id = (int) $item['id'];
            $kind = (string) ($item['kind'] ?? SiteTreeItem::KIND_PAGE);

            if ($kind === SiteTreeItem::KIND_PAGE) {
                $rows[$id] = [$item['parent_id'] === null ? null : (int) $item['parent_id'], (string) ($item['slug'] ?? '')];
            }

            $this->nodes[$id] = [
                'id' => $id,
                'parent_id' => $item['parent_id'] === null ? null : (int) $item['parent_id'],
                'kind' => $kind,
                'title' => (string) ($item['title'] ?? ''),
                'slug' => $item['slug'] ?? null,
                'url' => (string) ($item['url'] ?? ''),
                'route' => $item['route'] ?? null,
                'target' => (string) ($item['target'] ?? '_self'),
                'icon' => $item['icon'] ?? null,
                'sort' => (int) ($item['sort'] ?? 0),
                'in_header' => (bool) ($item['in_header'] ?? false),
                'in_footer' => (bool) ($item['in_footer'] ?? false),
                'is_indexable' => (bool) ($item['is_indexable'] ?? true),
                'is_published' => (bool) ($item['is_published'] ?? true),
            ];
        }

        foreach ($this->nodes as $id => $node) {
            if ($node['kind'] === SiteTreeItem::KIND_PAGE) {
                $this->nodes[$id]['url'] = SiteTreePaths::compose($node['parent_id'], $node['slug'], $rows);
            }
        }

        foreach ($this->nodes as $id => $node) {
            $parent = $node['parent_id'] !== null && isset($this->nodes[$node['parent_id']]) ? $node['parent_id'] : self::ROOT;
            $this->children[$parent][] = $id;
        }

        $this->detachLoops();

        foreach ($this->children as $parent => $ids) {
            usort($ids, fn (int $a, int $b): int => [$this->nodes[$a]['sort'], $a] <=> [$this->nodes[$b]['sort'], $b]);
            $this->children[$parent] = $ids;

            foreach ($ids as $index => $id) {
                $this->nodes[$id]['previous_id'] = $ids[$index - 1] ?? null;
                $this->nodes[$id]['next_id'] = $ids[$index + 1] ?? null;
            }
        }
    }

    public static function load(?string $locale = null): self
    {
        $locale ??= app()->getLocale();
        $modelClass = self::modelClass();

        $items = $modelClass::query()
            ->orderBy('sort')
            ->orderBy('id')
            ->get()
            ->map(fn (SiteTreeItem $item): array => [
                'id' => $item->id,
                'parent_id' => $item->parent_id,
                'kind' => $item->kind,
                'title' => $item->titleFor($locale, true) ?: '—',
                'slug' => $item->slug,
                'url' => $item->displayAddress(),
                'route' => $item->route,
                'target' => $item->target,
                'icon' => $item->icon,
                'sort' => $item->sort,
                'in_header' => $item->in_header,
                'in_footer' => $item->in_footer,
                'is_indexable' => $item->is_indexable,
                'is_published' => $item->is_published,
            ]);

        return new self($items);
    }

    public function entries(?int $parentId): array
    {
        return array_map(fn (int $id): array => $this->nodes[$id], $this->children[$parentId ?? self::ROOT] ?? []);
    }

    public function node(int $id): ?array
    {
        return $this->nodes[$id] ?? null;
    }

    public function hasChildren(int $id): bool
    {
        return ($this->children[$id] ?? []) !== [];
    }

    public function count(?string $kind = null): int
    {
        if ($kind === null) {
            return count($this->nodes);
        }

        return count(array_filter($this->nodes, fn (array $node): bool => $node['kind'] === $kind));
    }

    public function parentIds(): array
    {
        return array_values(array_filter(array_keys($this->children), fn (int $id): bool => $id !== self::ROOT));
    }

    public function descendantCount(int $id): int
    {
        return count($this->descendants($id));
    }

    public function ancestors(int $id): array
    {
        $chain = [];
        $seen = [$id => true];
        $parent = $this->nodes[$id]['parent_id'] ?? null;

        while ($parent !== null && isset($this->nodes[$parent]) && ! isset($seen[$parent])) {
            $seen[$parent] = true;
            array_unshift($chain, $this->nodes[$parent]);
            $parent = $this->nodes[$parent]['parent_id'];
        }

        return $chain;
    }

    public function hiddenBy(array $node, string $flag): ?string
    {
        foreach (array_reverse($this->ancestors($node['id'])) as $ancestor) {
            if (! $ancestor[$flag] || ! $ancestor['is_published']) {
                return $ancestor['title'];
            }
        }

        return null;
    }

    public function visibleFor(string $search): array
    {
        $needle = mb_strtolower(trim($search));
        $visible = [];

        foreach ($this->nodes as $id => $node) {
            $haystack = mb_strtolower($node['title'] . ' ' . ($node['slug'] ?? '') . ' ' . ($node['url'] ?? ''));

            if (! str_contains($haystack, $needle)) {
                continue;
            }

            $visible[$id] = true;

            foreach ($this->ancestors($id) as $ancestor) {
                $visible[$ancestor['id']] = true;
            }
        }

        return $visible;
    }

    public function parentOptions(?int $excludeId = null): array
    {
        $excluded = $excludeId !== null
            ? [$excludeId => true] + array_fill_keys($this->descendants($excludeId), true)
            : [];
        $options = [];

        $walk = function (?int $parentId, string $prefix) use (&$walk, &$options, $excluded): void {
            foreach ($this->entries($parentId) as $node) {
                if (isset($excluded[$node['id']])) {
                    continue;
                }

                $options[$node['id']] = $prefix . $node['title'];
                $walk($node['id'], $prefix . $node['title'] . ' → ');
            }
        };

        $walk(null, '');

        return $options;
    }

    public static function move(int $id, ?int $parentId, ?int $afterId): void
    {
        $ids = self::siblingIds($parentId, $id);
        $afterIndex = $afterId === null ? false : array_search($afterId, $ids, true);

        self::place($id, $parentId, match (true) {
            $afterId === null => 0,
            $afterIndex === false => count($ids),
            default => $afterIndex + 1,
        });
    }

    public static function lastId(?int $parentId, ?int $except = null): ?int
    {
        $ids = self::siblingIds($parentId, $except);

        return $ids === [] ? null : end($ids);
    }

    public static function moveUp(int $id): void
    {
        $parentId = self::parentOf($id);
        $ids = self::siblingIds($parentId);
        $index = array_search($id, $ids, true);

        if ($index !== false && $index > 0) {
            self::place($id, $parentId, $index - 1);
        }
    }

    public static function moveDown(int $id): void
    {
        $parentId = self::parentOf($id);
        $ids = self::siblingIds($parentId);
        $index = array_search($id, $ids, true);

        if ($index !== false && $index < count($ids) - 1) {
            self::place($id, $parentId, $index + 1);
        }
    }

    public static function nestIntoPrevious(int $id): void
    {
        $ids = self::siblingIds(self::parentOf($id));
        $index = array_search($id, $ids, true);

        if ($index === false || $index === 0) {
            return;
        }

        $newParentId = $ids[$index - 1];
        self::place($id, $newParentId, count(self::siblingIds($newParentId, $id)));
    }

    public static function moveOut(int $id): void
    {
        $parentId = self::parentOf($id);

        if ($parentId === null) {
            return;
        }

        $modelClass = self::modelClass();
        $grandParent = $modelClass::query()->whereKey($parentId)->value('parent_id');
        $grandParentId = $grandParent === null ? null : (int) $grandParent;
        $index = array_search($parentId, self::siblingIds($grandParentId, $id), true);

        self::place($id, $grandParentId, $index === false ? 0 : $index + 1);
    }

    public static function place(int $id, ?int $parentId, int $position): void
    {
        $modelClass = self::modelClass();
        $record = $modelClass::query()->find($id);

        if ($record === null) {
            throw ValidationException::withMessages(['tree' => __('filament-site-tree::site-tree.errors.row_missing')]);
        }

        self::guard($record, $parentId);
        $previousParentId = $record->parent_id === null ? null : (int) $record->parent_id;

        DB::transaction(function () use ($id, $record, $parentId, $position, $previousParentId): void {
            $ids = self::siblingIds($parentId, $id);
            array_splice($ids, max(0, min($position, count($ids))), 0, [$id]);

            $record->forceFill(['parent_id' => $parentId, 'sort' => array_search($id, $ids, true) + 1]);
            self::renumber($ids, skip: $id);
            $record->save();

            if ($previousParentId !== $parentId) {
                self::renumber(self::siblingIds($previousParentId, $id));
            }
        });

        SiteMenu::flush();
    }

    public static function setFlag(int $id, string $flag, bool $value): SiteTreeItem
    {
        if (! in_array($flag, ['in_header', 'in_footer', 'is_indexable', 'is_published'], true)) {
            throw ValidationException::withMessages(['tree' => __('filament-site-tree::site-tree.errors.invalid_flag')]);
        }

        $modelClass = self::modelClass();
        $record = $modelClass::query()->find($id);

        if ($record === null) {
            throw ValidationException::withMessages(['tree' => __('filament-site-tree::site-tree.errors.row_missing')]);
        }

        $record->forceFill([$flag => $value])->save();
        SiteMenu::flush();

        return $record;
    }

    public static function normalizeAll(): void
    {
        $table = (string) config('filament-site-tree.table', 'site_tree_items');
        $parents = array_unique(DB::table($table)->pluck('parent_id')->all());

        foreach ($parents as $parentId) {
            self::renumber(self::siblingIds($parentId === null ? null : (int) $parentId));
        }

        SiteMenu::flush();
    }

    public static function guard(SiteTreeItem $record, ?int $parentId): void
    {
        if ($parentId === null) {
            return;
        }

        $modelClass = self::modelClass();

        if (! $modelClass::query()->whereKey($parentId)->exists()) {
            throw ValidationException::withMessages(['tree' => __('filament-site-tree::site-tree.errors.parent_missing')]);
        }

        if (! $record->canBeNestedInto($parentId)) {
            throw ValidationException::withMessages(['tree' => __('filament-site-tree::site-tree.errors.loop')]);
        }
    }

    private static function parentOf(int $id): ?int
    {
        $modelClass = self::modelClass();
        $parentId = $modelClass::query()->whereKey($id)->value('parent_id');

        return $parentId === null ? null : (int) $parentId;
    }

    private static function siblingIds(?int $parentId, ?int $except = null): array
    {
        $table = (string) config('filament-site-tree.table', 'site_tree_items');
        $query = DB::table($table)->orderBy('sort')->orderBy('id');

        if ($parentId === null) {
            $query->whereNull('parent_id');
        } else {
            $query->where('parent_id', $parentId);
        }

        $ids = array_map('intval', $query->pluck('id')->all());

        return array_values(array_filter($ids, fn (int $id): bool => $id !== $except));
    }

    private static function renumber(array $ids, ?int $skip = null): void
    {
        $table = (string) config('filament-site-tree.table', 'site_tree_items');

        foreach ($ids as $index => $id) {
            if ($id === $skip) {
                continue;
            }

            DB::table($table)
                ->where('id', $id)
                ->where('sort', '!=', $index + 1)
                ->update(['sort' => $index + 1]);
        }
    }

    private function descendants(int $id): array
    {
        $found = [];
        $queue = [$id];

        while ($queue !== []) {
            foreach ($this->children[array_shift($queue)] ?? [] as $child) {
                if (isset($found[$child]) || $child === $id) {
                    continue;
                }

                $found[$child] = true;
                $queue[] = $child;
            }
        }

        return array_keys($found);
    }

    private function detachLoops(): void
    {
        $reached = [];
        $queue = $this->children[self::ROOT] ?? [];

        while ($queue !== []) {
            $id = array_shift($queue);
            $reached[$id] = true;
            array_push($queue, ...($this->children[$id] ?? []));
        }

        foreach (array_keys($this->nodes) as $id) {
            if (isset($reached[$id])) {
                continue;
            }

            $parent = $this->nodes[$id]['parent_id'];
            $this->children[$parent] = array_values(array_diff($this->children[$parent] ?? [], [$id]));
            $this->children[self::ROOT][] = $id;
            $this->nodes[$id]['parent_id'] = null;

            $queue = [$id];

            while ($queue !== []) {
                $current = array_shift($queue);
                $reached[$current] = true;

                foreach ($this->children[$current] ?? [] as $child) {
                    if (! isset($reached[$child])) {
                        $queue[] = $child;
                    }
                }
            }
        }

        $this->children = array_filter($this->children, fn (array $ids): bool => $ids !== []);
    }

    private static function modelClass(): string
    {
        return (string) config('filament-site-tree.model', SiteTreeItem::class);
    }
}
