<?php

namespace GordeevPro\FilamentSiteTree\Models;

use GordeevPro\FilamentSiteTree\Support\SiteMenu;
use GordeevPro\FilamentSiteTree\Support\SiteTreePaths;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Route;

class SiteTreeItem extends Model
{
    public const KIND_PAGE = 'page';

    public const KIND_URL = 'url';

    public const KIND_ROUTE = 'route';

    public const KIND_EMAIL = 'email';

    public const KIND_PHONE = 'phone';

    public const KINDS = [
        self::KIND_PAGE,
        self::KIND_URL,
        self::KIND_ROUTE,
        self::KIND_EMAIL,
        self::KIND_PHONE,
    ];

    public const TARGETS = ['_self', '_blank'];

    protected $fillable = [
        'parent_id',
        'kind',
        'title',
        'slug',
        'url',
        'route',
        'target',
        'icon',
        'sort',
        'in_header',
        'in_footer',
        'is_indexable',
        'is_published',
        'linked_type',
        'linked_id',
    ];

    public function getTable(): string
    {
        return (string) config('filament-site-tree.table', 'site_tree_items');
    }

    protected function casts(): array
    {
        return [
            'parent_id' => 'integer',
            'title' => 'array',
            'sort' => 'integer',
            'in_header' => 'boolean',
            'in_footer' => 'boolean',
            'is_indexable' => 'boolean',
            'is_published' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (SiteTreeItem $item): void {
            if (! in_array($item->kind, self::KINDS, true)) {
                $item->kind = self::KIND_PAGE;
            }

            if (! in_array($item->target, self::TARGETS, true)) {
                $item->target = '_self';
            }
        });

        static::saved(fn () => SiteMenu::flush());
        static::deleted(fn () => SiteMenu::flush());
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(static::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(static::class, 'parent_id')->orderBy('sort')->orderBy('id');
    }

    public function linked(): MorphTo
    {
        return $this->morphTo();
    }

    public static function kindLabels(): array
    {
        return [
            self::KIND_PAGE => __('filament-site-tree::site-tree.kinds.page'),
            self::KIND_URL => __('filament-site-tree::site-tree.kinds.url'),
            self::KIND_ROUTE => __('filament-site-tree::site-tree.kinds.route'),
            self::KIND_EMAIL => __('filament-site-tree::site-tree.kinds.email'),
            self::KIND_PHONE => __('filament-site-tree::site-tree.kinds.phone'),
        ];
    }

    public function titleFor(?string $locale = null, bool $fallback = true): string
    {
        $locale ??= app()->getLocale();
        $raw = $this->title;

        if (is_string($raw)) {
            return trim($raw);
        }

        if (! is_array($raw)) {
            return (string) ($this->slug ?? '');
        }

        if (filled($raw[$locale] ?? null)) {
            return trim((string) $raw[$locale]);
        }

        if (! $fallback) {
            return '';
        }

        $default = (string) (config('filament-site-tree.default_locale') ?: config('app.fallback_locale', 'en'));

        if (filled($raw[$default] ?? null)) {
            return trim((string) $raw[$default]);
        }

        foreach ($raw as $value) {
            if (filled($value)) {
                return trim((string) $value);
            }
        }

        return (string) ($this->slug ?? '');
    }

    public function canBeNestedInto(int $targetParentId): bool
    {
        if ($targetParentId === (int) $this->getKey()) {
            return false;
        }

        $seen = [(int) $this->getKey() => true];
        $current = $targetParentId;

        while ($current !== null && ! isset($seen[$current])) {
            $seen[$current] = true;
            $parentId = static::query()->whereKey($current)->value('parent_id');

            if ($parentId === null) {
                return true;
            }

            if ((int) $parentId === (int) $this->getKey()) {
                return false;
            }

            $current = (int) $parentId;
        }

        return false;
    }

    public function href(?array $rows = null): string
    {
        $address = trim((string) $this->url);

        return match ($this->kind) {
            self::KIND_PAGE => SiteTreePaths::compose($this->parent_id, $this->slug, $rows),
            self::KIND_EMAIL => $address === '' ? '#' : 'mailto:' . $address,
            self::KIND_PHONE => $address === '' ? '#' : 'tel:' . preg_replace('/[^\d+]/', '', $address),
            self::KIND_ROUTE => filled($this->route) && Route::has($this->route) ? route($this->route) : '#',
            default => $address === '' ? '#' : $address,
        };
    }

    public function displayAddress(?array $rows = null): string
    {
        return match ($this->kind) {
            self::KIND_PAGE => SiteTreePaths::compose($this->parent_id, $this->slug, $rows),
            self::KIND_ROUTE => (string) $this->route,
            default => (string) $this->url,
        };
    }
}
