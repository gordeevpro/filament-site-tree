<?php

namespace GordeevPro\FilamentSiteTree\Pages;

use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use GordeevPro\FilamentSiteTree\Models\SiteTreeItem;
use GordeevPro\FilamentSiteTree\SiteTreePlugin;
use GordeevPro\FilamentSiteTree\Support\SiteTree;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Session;

class ManageSiteTree extends Page
{
    protected string $view = 'filament-site-tree::pages.site-tree';

    #[Session(key: 'filament-site-tree.expanded')]
    public array $expanded = [];

    public string $search = '';

    public int $treeVersion = 0;

    public ?int $actionsFor = null;

    public static function getNavigationGroup(): ?string
    {
        return SiteTreePlugin::get()->getNavigationGroup();
    }

    public static function getNavigationLabel(): string
    {
        return SiteTreePlugin::get()->getNavigationLabel();
    }

    public static function getNavigationIcon(): string|BackedEnum|null
    {
        return SiteTreePlugin::get()->getNavigationIcon();
    }

    public static function getNavigationSort(): ?int
    {
        return SiteTreePlugin::get()->getNavigationSort();
    }

    public static function getSlug(?\Filament\Panel $panel = null): string
    {
        return SiteTreePlugin::get()->getSlug();
    }

    public static function canAccess(): bool
    {
        return SiteTreePlugin::get()->isAuthorized();
    }

    public function getTitle(): string
    {
        return SiteTreePlugin::get()->getNavigationLabel();
    }

    public function getSubheading(): ?string
    {
        return __($this->canReorder() ? 'filament-site-tree::site-tree.subheading' : 'filament-site-tree::site-tree.subheading_readonly');
    }

    protected function getHeaderActions(): array
    {
        return [
            $this->createItemAction(),
        ];
    }

    #[Computed]
    public function tree(): SiteTree
    {
        return SiteTree::load();
    }

    public function canReorder(): bool
    {
        return SiteTreePlugin::get()->canReorder();
    }

    public function isSearching(): bool
    {
        return mb_strlen(trim($this->search)) >= 2;
    }

    public function showHeaderToggle(): bool
    {
        return SiteTreePlugin::get()->hasHeaderToggle();
    }

    public function showFooterToggle(): bool
    {
        return SiteTreePlugin::get()->hasFooterToggle();
    }

    public function showIndexingToggle(): bool
    {
        return SiteTreePlugin::get()->hasIndexingToggle();
    }

    public function toggle(int $id): void
    {
        $this->expanded = in_array($id, $this->expanded, true)
            ? array_values(array_diff($this->expanded, [$id]))
            : [...$this->expanded, $id];
    }

    public function expandAll(): void
    {
        $this->expanded = $this->tree->parentIds();
    }

    public function collapseAll(): void
    {
        $this->expanded = [];
    }

    public function showActions(int $id): void
    {
        $this->actionsFor = $id;
    }

    public function moveInTree(int $item, ?int $parent = null, ?int $after = null): void
    {
        $this->treeVersion++;
        $this->actionsFor = null;
        $this->applyMove($item, fn () => SiteTree::move($item, $parent, $after));
    }

    public function switchFlag(int $id, string $flag): void
    {
        if (! $this->canReorder()) {
            return;
        }

        $node = $this->tree->node($id);
        if ($node === null) {
            return;
        }

        $next = ! (bool) ($node[$flag] ?? false);
        SiteTree::setFlag($id, $flag, $next);
        unset($this->tree);

        Notification::make()->success()->title(__('filament-site-tree::site-tree.saved'))->send();
    }

    public function rowActions(int $id): ActionGroup
    {
        $arguments = ['id' => $id];

        return ActionGroup::make([
            ActionGroup::make([
                ($this->editItemAction)($arguments),
                ($this->addChildAction)($arguments),
            ])->dropdown(false),
            ActionGroup::make([
                ($this->moveUpAction)($arguments),
                ($this->moveDownAction)($arguments),
                ($this->nestIntoPreviousAction)($arguments),
                ($this->moveOutAction)($arguments),
            ])->dropdown(false),
            ActionGroup::make([
                ($this->togglePublishAction)($arguments),
                ($this->deleteItemAction)($arguments),
            ])->dropdown(false),
        ])
            ->label(__('filament-site-tree::site-tree.actions'))
            ->dropdownWidth(Width::Small)
            ->color('gray');
    }

    public function createItemAction(): Action
    {
        return $this->itemFormAction('createItem')
            ->label(__('filament-site-tree::site-tree.add_item'))
            ->icon(Heroicon::OutlinedPlus)
            ->visible(fn (): bool => $this->canReorder())
            ->fillForm(fn (): array => $this->emptyState(null))
            ->action(fn (array $data) => $this->storeItem(null, $data));
    }

    public function addChildAction(): Action
    {
        return $this->itemFormAction('addChild')
            ->label(__('filament-site-tree::site-tree.add_child'))
            ->icon(Heroicon::OutlinedDocumentPlus)
            ->visible(fn (): bool => $this->canReorder())
            ->fillForm(fn (array $arguments): array => $this->emptyState((int) ($arguments['id'] ?? 0) ?: null))
            ->action(fn (array $data) => $this->storeItem(null, $data));
    }

    public function editItemAction(): Action
    {
        return $this->itemFormAction('editItem')
            ->label(__('filament-site-tree::site-tree.edit'))
            ->icon(Heroicon::OutlinedPencilSquare)
            ->modalSubmitActionLabel(__('filament-site-tree::site-tree.save'))
            ->visible(fn (): bool => $this->canReorder())
            ->fillForm(function (array $arguments): array {
                $modelClass = (string) config('filament-site-tree.model', SiteTreeItem::class);
                $item = $modelClass::query()->find((int) ($arguments['id'] ?? 0));

                return $item === null ? [] : [
                    'kind' => $item->kind,
                    'title' => is_array($item->title) ? $item->title : [$this->defaultLocale() => (string) $item->title],
                    'slug' => $item->slug,
                    'url' => $item->url,
                    'route' => $item->route,
                    'new_tab' => $item->target === '_blank',
                    'parent_id' => $item->parent_id,
                    'in_header' => $item->in_header,
                    'in_footer' => $item->in_footer,
                    'is_indexable' => $item->is_indexable,
                    'is_published' => $item->is_published,
                ];
            })
            ->action(fn (array $arguments, array $data) => $this->storeItem((int) ($arguments['id'] ?? 0), $data));
    }

    public function moveUpAction(): Action
    {
        return Action::make('moveUp')
            ->label(__('filament-site-tree::site-tree.move_up'))
            ->icon(Heroicon::OutlinedArrowUp)
            ->visible(fn (array $arguments): bool => $this->canReorder() && ($this->tree->node((int) ($arguments['id'] ?? 0))['previous_id'] ?? null) !== null)
            ->action(fn (array $arguments) => $this->applyMove((int) $arguments['id'], fn () => SiteTree::moveUp((int) $arguments['id'])));
    }

    public function moveDownAction(): Action
    {
        return Action::make('moveDown')
            ->label(__('filament-site-tree::site-tree.move_down'))
            ->icon(Heroicon::OutlinedArrowDown)
            ->visible(fn (array $arguments): bool => $this->canReorder() && ($this->tree->node((int) ($arguments['id'] ?? 0))['next_id'] ?? null) !== null)
            ->action(fn (array $arguments) => $this->applyMove((int) $arguments['id'], fn () => SiteTree::moveDown((int) $arguments['id'])));
    }

    public function nestIntoPreviousAction(): Action
    {
        return Action::make('nestIntoPrevious')
            ->label(__('filament-site-tree::site-tree.nest'))
            ->icon(Heroicon::OutlinedArrowRight)
            ->visible(fn (array $arguments): bool => $this->canReorder() && ($this->tree->node((int) ($arguments['id'] ?? 0))['previous_id'] ?? null) !== null)
            ->action(fn (array $arguments) => $this->applyMove((int) $arguments['id'], fn () => SiteTree::nestIntoPrevious((int) $arguments['id'])));
    }

    public function moveOutAction(): Action
    {
        return Action::make('moveOut')
            ->label(__('filament-site-tree::site-tree.move_out'))
            ->icon(Heroicon::OutlinedArrowLeft)
            ->visible(fn (array $arguments): bool => $this->canReorder() && ($this->tree->node((int) ($arguments['id'] ?? 0))['parent_id'] ?? null) !== null)
            ->action(fn (array $arguments) => $this->applyMove((int) $arguments['id'], fn () => SiteTree::moveOut((int) $arguments['id'])));
    }

    public function togglePublishAction(): Action
    {
        return Action::make('togglePublish')
            ->label(fn (array $arguments): string => ($this->tree->node((int) ($arguments['id'] ?? 0))['is_published'] ?? true)
                ? __('filament-site-tree::site-tree.unpublish')
                : __('filament-site-tree::site-tree.publish'))
            ->icon(fn (array $arguments): Heroicon => ($this->tree->node((int) ($arguments['id'] ?? 0))['is_published'] ?? true)
                ? Heroicon::OutlinedEyeSlash
                : Heroicon::OutlinedEye)
            ->visible(fn (): bool => $this->canReorder())
            ->action(function (array $arguments): void {
                $id = (int) ($arguments['id'] ?? 0);
                $node = $this->tree->node($id);
                if ($node === null) {
                    return;
                }
                SiteTree::setFlag($id, 'is_published', ! $node['is_published']);
                unset($this->tree);
                $this->actionsFor = null;
                Notification::make()->success()->title(__('filament-site-tree::site-tree.saved'))->send();
            });
    }

    public function deleteItemAction(): Action
    {
        return Action::make('deleteItem')
            ->label(__('filament-site-tree::site-tree.delete'))
            ->icon(Heroicon::OutlinedTrash)
            ->color('danger')
            ->visible(fn (): bool => $this->canReorder())
            ->requiresConfirmation()
            ->action(function (array $arguments): void {
                if (! $this->canReorder()) {
                    return;
                }
                $modelClass = (string) config('filament-site-tree.model', SiteTreeItem::class);
                $modelClass::query()->whereKey((int) ($arguments['id'] ?? 0))->first()?->delete();
                unset($this->tree);
                $this->actionsFor = null;
                Notification::make()->success()->title(__('filament-site-tree::site-tree.deleted'))->send();
            });
    }

    protected function itemFormAction(string $name): Action
    {
        $locales = (array) config('filament-site-tree.locales', ['en']);
        $default = $this->defaultLocale();

        return Action::make($name)
            ->modalHeading(__('filament-site-tree::site-tree.item_modal_heading'))
            ->modalSubmitActionLabel(__('filament-site-tree::site-tree.add'))
            ->modalWidth(Width::Large)
            ->slideOver()
            ->schema([
                Select::make('kind')
                    ->label(__('filament-site-tree::site-tree.fields.kind'))
                    ->options(SiteTreeItem::kindLabels())
                    ->in(SiteTreeItem::KINDS)
                    ->native(false)
                    ->required()
                    ->live(),
                ...array_map(fn (string $locale) => TextInput::make('title.' . $locale)
                    ->label(__('filament-site-tree::site-tree.fields.title') . (count($locales) > 1 ? ' (' . strtoupper($locale) . ')' : ''))
                    ->required($locale === $default)
                    ->maxLength(160), $locales),
                TextInput::make('slug')
                    ->label(__('filament-site-tree::site-tree.fields.slug'))
                    ->visible(fn (Get $get): bool => $get('kind') === SiteTreeItem::KIND_PAGE)
                    ->required(fn (Get $get): bool => $get('kind') === SiteTreeItem::KIND_PAGE)
                    ->maxLength(160),
                TextInput::make('url')
                    ->label(__('filament-site-tree::site-tree.fields.url'))
                    ->visible(fn (Get $get): bool => in_array($get('kind'), [SiteTreeItem::KIND_URL, SiteTreeItem::KIND_EMAIL, SiteTreeItem::KIND_PHONE], true))
                    ->required(fn (Get $get): bool => in_array($get('kind'), [SiteTreeItem::KIND_URL, SiteTreeItem::KIND_EMAIL, SiteTreeItem::KIND_PHONE], true))
                    ->maxLength(2048),
                Select::make('route')
                    ->label(__('filament-site-tree::site-tree.fields.route'))
                    ->options(fn (): array => $this->routeOptions())
                    ->searchable()
                    ->native(false)
                    ->visible(fn (Get $get): bool => $get('kind') === SiteTreeItem::KIND_ROUTE)
                    ->required(fn (Get $get): bool => $get('kind') === SiteTreeItem::KIND_ROUTE),
                Select::make('parent_id')
                    ->label(__('filament-site-tree::site-tree.fields.parent'))
                    ->placeholder(__('filament-site-tree::site-tree.top_level'))
                    ->options(fn (array $arguments): array => $this->tree->parentOptions(isset($arguments['id']) ? (int) $arguments['id'] : null))
                    ->searchable()
                    ->native(false),
                Toggle::make('new_tab')->label(__('filament-site-tree::site-tree.fields.new_tab')),
                Toggle::make('in_header')->label(__('filament-site-tree::site-tree.fields.in_header'))->visible(fn (): bool => $this->showHeaderToggle()),
                Toggle::make('in_footer')->label(__('filament-site-tree::site-tree.fields.in_footer'))->visible(fn (): bool => $this->showFooterToggle()),
                Toggle::make('is_indexable')->label(__('filament-site-tree::site-tree.fields.is_indexable'))->visible(fn (Get $get): bool => $this->showIndexingToggle() && $get('kind') === SiteTreeItem::KIND_PAGE),
                Toggle::make('is_published')->label(__('filament-site-tree::site-tree.fields.is_published')),
            ]);
    }

    public function routeOptions(): array
    {
        $excluded = (array) config('filament-site-tree.excluded_routes', []);
        $options = [];

        foreach (Route::getRoutes()->getRoutesByName() as $name => $route) {
            if (! in_array('GET', $route->methods(), true) || str_contains($route->uri(), '{')) {
                continue;
            }

            if (collect($excluded)->contains(fn (string $pattern): bool => preg_match($pattern, $name) === 1)) {
                continue;
            }

            $options[$name] = $name . ' · /' . ltrim($route->uri(), '/');
        }

        ksort($options);

        return $options;
    }

    protected function storeItem(?int $id, array $data): void
    {
        if (! $this->canReorder()) {
            return;
        }

        $modelClass = (string) config('filament-site-tree.model', SiteTreeItem::class);
        $item = $id === null ? new $modelClass() : $modelClass::query()->findOrFail($id);
        $parentId = filled($data['parent_id'] ?? null) ? (int) $data['parent_id'] : null;

        if ($item->exists && $parentId !== null && ! $item->canBeNestedInto($parentId)) {
            Notification::make()->danger()->title(__('filament-site-tree::site-tree.errors.loop'))->send();

            return;
        }

        $parentChanged = ! $item->exists || $item->parent_id !== $parentId;
        $titles = array_filter(array_map(fn ($value): string => trim((string) $value), (array) ($data['title'] ?? [])), 'filled');

        $item->fill([
            'kind' => $data['kind'],
            'title' => $titles,
            'slug' => $data['kind'] === SiteTreeItem::KIND_PAGE ? Str::slug((string) ($data['slug'] ?? '')) : null,
            'url' => in_array($data['kind'], [SiteTreeItem::KIND_URL, SiteTreeItem::KIND_EMAIL, SiteTreeItem::KIND_PHONE], true) ? trim((string) ($data['url'] ?? '')) : null,
            'route' => $data['kind'] === SiteTreeItem::KIND_ROUTE ? ($data['route'] ?? null) : null,
            'target' => ($data['new_tab'] ?? false) ? '_blank' : '_self',
            'in_header' => (bool) ($data['in_header'] ?? false),
            'in_footer' => (bool) ($data['in_footer'] ?? false),
            'is_indexable' => (bool) ($data['is_indexable'] ?? true),
            'is_published' => (bool) ($data['is_published'] ?? true),
        ]);

        if ($parentChanged) {
            $item->parent_id = $parentId;
            $item->sort = 100000;
        }

        $item->save();

        if ($parentChanged) {
            SiteTree::move($item->getKey(), $parentId, SiteTree::lastId($parentId, $item->getKey()));
        }

        if ($parentId !== null && ! in_array($parentId, $this->expanded, true)) {
            $this->expanded[] = $parentId;
        }

        unset($this->tree);
        $this->actionsFor = null;
        Notification::make()->success()->title(__('filament-site-tree::site-tree.saved'))->send();
    }

    private function applyMove(int $id, Closure $move): void
    {
        if (! $this->canReorder()) {
            return;
        }

        try {
            $move();
        } catch (ValidationException $exception) {
            Notification::make()->danger()->title(collect($exception->errors())->flatten()->first())->send();

            return;
        } finally {
            unset($this->tree);
        }

        $node = $this->tree->node($id);
        if (($parentId = $node['parent_id'] ?? null) !== null && ! in_array($parentId, $this->expanded, true)) {
            $this->expanded[] = $parentId;
        }

        Notification::make()->success()->title(__('filament-site-tree::site-tree.order_saved'))->send();
    }

    private function emptyState(?int $parentId): array
    {
        return [
            'kind' => SiteTreeItem::KIND_PAGE,
            'title' => [],
            'slug' => null,
            'url' => null,
            'route' => null,
            'parent_id' => $parentId,
            'new_tab' => false,
            'in_header' => true,
            'in_footer' => false,
            'is_indexable' => true,
            'is_published' => true,
        ];
    }

    private function defaultLocale(): string
    {
        return (string) (config('filament-site-tree.default_locale') ?: (config('filament-site-tree.locales.0') ?? config('app.fallback_locale', 'en')));
    }
}
