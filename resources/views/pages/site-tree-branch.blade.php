@php
    $nodes = $visible === null
        ? $tree->entries($parentId)
        : array_filter($tree->entries($parentId), fn (array $node): bool => isset($visible[$node['id']]));
    $needle = $visible === null ? null : mb_strtolower(trim($this->search));
    $kindLabels = \GordeevPro\FilamentSiteTree\Models\SiteTreeItem::kindLabels();
    $plugin = \GordeevPro\FilamentSiteTree\SiteTreePlugin::get();
@endphp

<ul
    @if ($parentId !== null) data-tree-parent="{{ $parentId }}" @endif
    @if ($draggable) x-init="attach($el)" @endif
    @class([
        'grid gap-0.5',
        'ms-4 border-s border-gray-300 ps-2 dark:border-white/15' => $parentId !== null,
    ])
>
    @foreach ($nodes as $node)
        @php
            $isPage = $node['kind'] === \GordeevPro\FilamentSiteTree\Models\SiteTreeItem::KIND_PAGE;
            $hasChildren = $tree->hasChildren($node['id']);
            $open = $hasChildren && ($visible !== null || isset($expanded[$node['id']]));
            $matches = $needle !== null && str_contains(mb_strtolower($node['title'] . ' ' . ($node['slug'] ?? '') . ' ' . ($node['url'] ?? '')), $needle);
            $editUrl = $plugin->resolveItemEditUrl($node);
        @endphp

        <li data-tree-item="{{ $node['id'] }}" wire:key="fst-node-{{ $node['id'] }}">
            <div
                @class([
                    'flex min-h-10 items-center gap-1.5 rounded-lg px-1.5 py-0.5 hover:bg-gray-50 dark:hover:bg-white/5',
                    'bg-primary-50 dark:bg-primary-400/10' => $matches,
                ])
            >
                @if ($draggable)
                    <span data-tree-handle class="flex size-7 shrink-0 cursor-grab items-center justify-center rounded-md text-gray-400 hover:bg-gray-100 hover:text-gray-700 active:cursor-grabbing dark:text-gray-500 dark:hover:bg-white/10 dark:hover:text-gray-200">
                        <svg class="size-5" aria-hidden="true"><use href="#fst-icon-handle" /></svg>
                    </span>
                @endif

                @if ($hasChildren && $visible === null)
                    <button
                        type="button"
                        wire:click="toggle({{ $node['id'] }})"
                        class="flex size-7 shrink-0 items-center justify-center rounded-md text-gray-500 hover:bg-gray-100 hover:text-gray-800 dark:text-gray-400 dark:hover:bg-white/10 dark:hover:text-gray-100"
                        aria-expanded="{{ $open ? 'true' : 'false' }}"
                    >
                        <svg @class(['size-5 transition', 'rotate-90' => $open]) aria-hidden="true"><use href="#fst-icon-chevron" /></svg>
                    </button>
                @elseif ($isPage)
                    <span class="size-7 shrink-0"></span>
                @else
                    <span class="flex size-7 shrink-0 items-center justify-center text-gray-400 dark:text-gray-500">
                        <svg class="size-5" aria-hidden="true"><use href="#fst-icon-link" /></svg>
                    </span>
                @endif

                @if ($editUrl)
                    <a href="{{ $editUrl }}" @class([
                        'min-w-0 truncate rounded text-sm font-medium hover:underline',
                        'text-gray-950 dark:text-white' => $node['is_published'],
                        'text-gray-500 dark:text-gray-400' => ! $node['is_published'],
                    ])>{{ $node['title'] }}</a>
                @elseif ($this->canReorder())
                    <button type="button" wire:click="mountAction('editItem', { id: {{ $node['id'] }} })" @class([
                        'min-w-0 truncate rounded text-start text-sm font-medium hover:underline',
                        'text-gray-950 dark:text-white' => $node['is_published'],
                        'text-gray-500 dark:text-gray-400' => ! $node['is_published'],
                    ])>{{ $node['title'] }}</button>
                @else
                    <span class="min-w-0 truncate text-sm font-medium text-gray-950 dark:text-white">{{ $node['title'] }}</span>
                @endif

                @unless ($isPage)
                    <x-filament::badge color="gray" size="sm">{{ $kindLabels[$node['kind']] ?? $node['kind'] }}</x-filament::badge>
                @endunless

                <span class="hidden min-w-0 truncate text-xs text-gray-500 md:inline dark:text-gray-400">{{ $node['url'] }}</span>

                <div class="ms-auto flex shrink-0 items-center gap-1.5">
                    @if (! $node['is_published'])
                        <x-filament::badge color="warning" size="sm" icon="heroicon-m-eye-slash">{{ __('filament-site-tree::site-tree.hidden') }}</x-filament::badge>
                    @endif

                    @if ($this->showHeaderToggle())
                        @php($on = (bool) $node['in_header'])
                        @php($hiddenBy = $tree->hiddenBy($node, 'in_header'))
                        <div class="flex w-16 shrink-0 justify-center">
                            <button
                                type="button"
                                role="switch"
                                aria-checked="{{ $on ? 'true' : 'false' }}"
                                @if ($this->canReorder()) wire:click="switchFlag({{ $node['id'] }}, 'in_header')" @else disabled @endif
                                @class([
                                    'fi-toggle',
                                    'fi-toggle-on' => $on,
                                    'fi-toggle-off' => ! $on,
                                    'opacity-40' => $hiddenBy !== null,
                                    ...\Filament\Support\get_component_color_classes(\Filament\Support\View\Components\ToggleComponent::class, $on ? 'primary' : 'gray'),
                                ])
                            ><div><div aria-hidden="true"></div><div aria-hidden="true"></div></div></button>
                        </div>
                    @endif

                    @if ($this->showFooterToggle())
                        @php($on = (bool) $node['in_footer'])
                        @php($hiddenBy = $tree->hiddenBy($node, 'in_footer'))
                        <div class="flex w-16 shrink-0 justify-center">
                            <button
                                type="button"
                                role="switch"
                                aria-checked="{{ $on ? 'true' : 'false' }}"
                                @if ($this->canReorder()) wire:click="switchFlag({{ $node['id'] }}, 'in_footer')" @else disabled @endif
                                @class([
                                    'fi-toggle',
                                    'fi-toggle-on' => $on,
                                    'fi-toggle-off' => ! $on,
                                    'opacity-40' => $hiddenBy !== null,
                                    ...\Filament\Support\get_component_color_classes(\Filament\Support\View\Components\ToggleComponent::class, $on ? 'primary' : 'gray'),
                                ])
                            ><div><div aria-hidden="true"></div><div aria-hidden="true"></div></div></button>
                        </div>
                    @endif

                    @if ($this->showIndexingToggle())
                        @if ($isPage)
                            @php($indexOn = (bool) $node['is_indexable'])
                            <div class="flex w-20 shrink-0 justify-center">
                                <button
                                    type="button"
                                    role="switch"
                                    aria-checked="{{ $indexOn ? 'true' : 'false' }}"
                                    @if ($this->canReorder()) wire:click="switchFlag({{ $node['id'] }}, 'is_indexable')" @else disabled @endif
                                    @class([
                                        'fi-toggle',
                                        'fi-toggle-on' => $indexOn,
                                        'fi-toggle-off' => ! $indexOn,
                                        ...\Filament\Support\get_component_color_classes(\Filament\Support\View\Components\ToggleComponent::class, $indexOn ? 'primary' : 'gray'),
                                    ])
                                ><div><div aria-hidden="true"></div><div aria-hidden="true"></div></div></button>
                            </div>
                        @else
                            <div class="w-20 shrink-0" aria-hidden="true"></div>
                        @endif
                    @endif

                    <div data-row-actions class="flex size-9 items-center justify-center">
                        @if ($actionsFor === $node['id'])
                            <div x-data x-init="$nextTick(() => { const trigger = $el.querySelector('.fi-dropdown-trigger button'); trigger?.focus(); trigger?.dispatchEvent(new KeyboardEvent('keydown', { key: 'ArrowDown', bubbles: true })) })">
                                {{ $this->rowActions($node['id']) }}
                            </div>
                        @else
                            <button
                                type="button"
                                wire:click="showActions({{ $node['id'] }})"
                                aria-haspopup="menu"
                                class="flex size-9 items-center justify-center rounded-lg text-gray-400 hover:bg-gray-100 hover:text-gray-600 dark:text-gray-500 dark:hover:bg-white/10 dark:hover:text-gray-300"
                            >
                                <svg class="size-5" aria-hidden="true"><use href="#fst-icon-actions" /></svg>
                            </button>
                        @endif
                    </div>
                </div>
            </div>

            @if ($open)
                @include('filament-site-tree::pages.site-tree-branch', ['parentId' => $node['id']])
            @elseif ($draggable && ! $hasChildren)
                <ul data-tree-parent="{{ $node['id'] }}" x-init="attach($el)" class="ms-4 min-h-1 ps-2"></ul>
            @endif
        </li>
    @endforeach
</ul>
