@php
    $tree = $this->tree;
    $searching = $this->isSearching();
    $draggable = $this->canReorder() && ! $searching;
    $visible = $searching ? $tree->visibleFor($this->search) : null;
    $expanded = array_fill_keys($this->expanded, true);
    $symbol = static function (string $id, string $icon): string {
        $svg = trim(svg($icon)->contents());

        if (! preg_match('~<svg\b([^>]*)>(.*)</svg>~s', $svg, $matches)) {
            return '';
        }

        $attributes = preg_replace('/\s+(?:xmlns|id|class|width|height)="[^"]*"/i', '', $matches[1]);

        return '<symbol id="' . e($id) . '"' . $attributes . '>' . $matches[2] . '</symbol>';
    };
@endphp

<x-filament-panels::page>
    <div
        class="grid gap-4"
        x-data="{
            attach(list) {
                if (typeof window.Sortable === 'undefined') {
                    return
                }
                window.Sortable.create(list, {
                    group: 'filament-site-tree',
                    handle: '[data-tree-handle]',
                    draggable: '[data-tree-item]',
                    dataIdAttr: 'data-tree-item',
                    animation: 150,
                    fallbackOnBody: true,
                    swapThreshold: 0.65,
                    emptyInsertThreshold: 14,
                    ghostClass: 'fi-sortable-ghost',
                    onEnd: (event) => this.drop(event),
                })
            },
            drop(event) {
                if (event.from === event.to && event.oldIndex === event.newIndex) {
                    return
                }

                const previous = event.item.previousElementSibling

                $wire.moveInTree(
                    Number(event.item.dataset.treeItem),
                    event.to.dataset.treeParent ? Number(event.to.dataset.treeParent) : null,
                    previous ? Number(previous.dataset.treeItem) : null,
                )
            },
        }"
    >
        <div class="sticky top-16 z-10 -mx-2 flex flex-wrap items-center gap-2 rounded-xl bg-gray-50/95 px-2 py-2 backdrop-blur dark:bg-gray-950/95">
            <div class="min-w-0 flex-1 basis-64">
                <x-filament::input.wrapper prefix-icon="heroicon-o-magnifying-glass">
                    <x-filament::input
                        type="search"
                        wire:model.live.debounce.400ms="search"
                        :placeholder="__('filament-site-tree::site-tree.search_placeholder')"
                    />
                </x-filament::input.wrapper>
            </div>
            @unless ($searching)
                <x-filament::button color="gray" size="sm" icon="heroicon-o-chevron-double-down" wire:click="expandAll">
                    {{ __('filament-site-tree::site-tree.expand_all') }}
                </x-filament::button>
                <x-filament::button color="gray" size="sm" icon="heroicon-o-chevron-double-up" wire:click="collapseAll">
                    {{ __('filament-site-tree::site-tree.collapse_all') }}
                </x-filament::button>
            @endunless
        </div>

        <svg width="0" height="0" class="absolute" aria-hidden="true">
            {!! $symbol('fst-icon-handle', 'heroicon-m-bars-2') !!}
            {!! $symbol('fst-icon-chevron', 'heroicon-m-chevron-right') !!}
            {!! $symbol('fst-icon-actions', 'heroicon-m-ellipsis-vertical') !!}
            {!! $symbol('fst-icon-link', 'heroicon-m-link') !!}
        </svg>

        @if ($searching && $visible === [])
            <x-filament::empty-state
                :heading="__('filament-site-tree::site-tree.nothing_found')"
                icon="heroicon-o-magnifying-glass"
            />
        @elseif ($tree->count() === 0)
            <x-filament::empty-state
                :heading="__('filament-site-tree::site-tree.empty_heading')"
                :description="__('filament-site-tree::site-tree.empty_description')"
                icon="heroicon-o-document-plus"
            />
        @else
            <div
                wire:key="fst-tree-{{ $treeVersion }}"
                data-site-tree
                class="rounded-xl bg-white p-2 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10"
            >
                <div class="flex items-center justify-end gap-1.5 px-1.5 pb-1 text-xs font-medium text-gray-500 dark:text-gray-400" aria-hidden="true">
                    @if ($this->showHeaderToggle())
                        <span class="w-16 text-center">{{ __('filament-site-tree::site-tree.header') }}</span>
                    @endif
                    @if ($this->showFooterToggle())
                        <span class="w-16 text-center">{{ __('filament-site-tree::site-tree.footer') }}</span>
                    @endif
                    @if ($this->showIndexingToggle())
                        <span class="w-20 text-center">{{ __('filament-site-tree::site-tree.indexing') }}</span>
                    @endif
                    <span class="size-9"></span>
                </div>
                @include('filament-site-tree::pages.site-tree-branch', [
                    'tree' => $tree,
                    'parentId' => null,
                    'expanded' => $expanded,
                    'visible' => $visible,
                    'draggable' => $draggable,
                    'actionsFor' => $actionsFor,
                ])
            </div>
        @endif
    </div>
</x-filament-panels::page>
