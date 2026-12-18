<?php

namespace GordeevPro\FilamentSiteTree;

use BackedEnum;
use Closure;
use Filament\Contracts\Plugin;
use Filament\Panel;
use Filament\Support\Icons\Heroicon;
use GordeevPro\FilamentSiteTree\Pages\ManageSiteTree;

class SiteTreePlugin implements Plugin
{
    protected string|Closure|null $navigationGroup = null;

    protected string|Closure|null $navigationLabel = null;

    protected string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBars3BottomLeft;

    protected ?int $navigationSort = null;

    protected string $slug = 'site-tree';

    protected bool $headerToggle = true;

    protected bool $footerToggle = true;

    protected bool $indexingToggle = true;

    protected ?Closure $authorizeUsing = null;

    protected ?Closure $canReorderUsing = null;

    protected ?Closure $itemEditUrlUsing = null;

    public static function make(): static
    {
        return app(static::class);
    }

    public static function get(): static
    {
        return filament(app(static::class)->getId());
    }

    public function getId(): string
    {
        return 'gordeevpro-filament-site-tree';
    }

    public function register(Panel $panel): void
    {
        $panel->pages([ManageSiteTree::class]);
    }

    public function boot(Panel $panel): void {}

    public function navigationGroup(string|Closure|null $group): static
    {
        $this->navigationGroup = $group;

        return $this;
    }

    public function navigationLabel(string|Closure|null $label): static
    {
        $this->navigationLabel = $label;

        return $this;
    }

    public function navigationIcon(string|BackedEnum|null $icon): static
    {
        $this->navigationIcon = $icon;

        return $this;
    }

    public function navigationSort(?int $sort): static
    {
        $this->navigationSort = $sort;

        return $this;
    }

    public function slug(string $slug): static
    {
        $this->slug = trim($slug, '/');

        return $this;
    }

    public function headerToggle(bool $enabled = true): static
    {
        $this->headerToggle = $enabled;

        return $this;
    }

    public function footerToggle(bool $enabled = true): static
    {
        $this->footerToggle = $enabled;

        return $this;
    }

    public function indexingToggle(bool $enabled = true): static
    {
        $this->indexingToggle = $enabled;

        return $this;
    }

    public function authorizeUsing(?Closure $callback): static
    {
        $this->authorizeUsing = $callback;

        return $this;
    }

    public function canReorderUsing(?Closure $callback): static
    {
        $this->canReorderUsing = $callback;

        return $this;
    }

    public function itemEditUrlUsing(?Closure $callback): static
    {
        $this->itemEditUrlUsing = $callback;

        return $this;
    }

    public function getNavigationGroup(): ?string
    {
        return $this->navigationGroup instanceof Closure ? ($this->navigationGroup)() : $this->navigationGroup;
    }

    public function getNavigationLabel(): string
    {
        $label = $this->navigationLabel instanceof Closure ? ($this->navigationLabel)() : $this->navigationLabel;

        return $label ?: __('filament-site-tree::site-tree.navigation_label');
    }

    public function getNavigationIcon(): string|BackedEnum|null
    {
        return $this->navigationIcon;
    }

    public function getNavigationSort(): ?int
    {
        return $this->navigationSort;
    }

    public function getSlug(): string
    {
        return $this->slug;
    }

    public function hasHeaderToggle(): bool
    {
        return $this->headerToggle;
    }

    public function hasFooterToggle(): bool
    {
        return $this->footerToggle;
    }

    public function hasIndexingToggle(): bool
    {
        return $this->indexingToggle;
    }

    public function isAuthorized(): bool
    {
        return $this->authorizeUsing !== null ? (bool) ($this->authorizeUsing)() : auth()->check();
    }

    public function canReorder(): bool
    {
        return $this->canReorderUsing !== null ? (bool) ($this->canReorderUsing)() : $this->isAuthorized();
    }

    public function resolveItemEditUrl(array $node): ?string
    {
        return $this->itemEditUrlUsing !== null ? ($this->itemEditUrlUsing)($node) : null;
    }
}
