@props([
    'position' => null,
])

@php
    use Filament\Actions\Action;
    use Illuminate\Support\Arr;

    $user = filament()->auth()->user();

    $items = $this->getUserMenuItems();

    $itemsBeforeAndAfterThemeSwitcher = collect($items)
        ->groupBy(fn (Action $item): bool => $item->getSort() < 0, preserveKeys: true)
        ->all();
    $itemsBeforeThemeSwitcher = $itemsBeforeAndAfterThemeSwitcher[true] ?? collect();
    $itemsAfterThemeSwitcher = $itemsBeforeAndAfterThemeSwitcher[false] ?? collect();

    $hasProfileHeader = $itemsBeforeThemeSwitcher->has('profile') &&
        blank(($item = Arr::first($itemsBeforeThemeSwitcher))->getUrl()) &&
        (! $item->hasAction());

    if ($itemsBeforeThemeSwitcher->has('profile')) {
        $itemsBeforeThemeSwitcher = $itemsBeforeThemeSwitcher->prepend($itemsBeforeThemeSwitcher->pull('profile'), 'profile');
    }

    $position ??= method_exists(filament(), 'getUserMenuPosition') ? filament()->getUserMenuPosition() : 'sidebar';
    $isTopbar = enum_exists(\Filament\Enums\UserMenuPosition::class) ? ($position === \Filament\Enums\UserMenuPosition::Topbar) : ($position === 'topbar');
    // Width::ThreeExtraSmall only exists from Filament v4.11. Referencing it on an
    // older 4.x host is a fatal "Undefined constant" on every panel page.
    $dropdownWidth = defined(\Filament\Support\Enums\Width::class.'::ThreeExtraSmall')
        ? \Filament\Support\Enums\Width::ThreeExtraSmall
        : \Filament\Support\Enums\Width::ExtraSmall;

    $isSidebarCollapsibleOnDesktop = filament()->isSidebarCollapsibleOnDesktop();
    $userName = filament()->getUserName($user);
    $userEmail = $user->email ?? null;
@endphp

{{ \Filament\Support\Facades\FilamentView::renderHook(\Filament\View\PanelsRenderHook::USER_MENU_BEFORE) }}

<x-filament::dropdown
    :placement="$isTopbar ? 'bottom-end' : 'top-end'"
    :teleport="$isTopbar"
    :width="$dropdownWidth"
    :attributes="
        \Filament\Support\prepare_inherited_attributes($attributes)
            ->class(['fi-user-menu mky-user-menu'])
    "
>
    <x-slot name="trigger">
        @if ($isTopbar)
            <div class="group relative flex items-center rounded-xl transition duration-200 ease-in-out">
                <button
                    aria-label="{{ __('filament-panels::layout.actions.open_user_menu.label') }}"
                    type="button"
                    class="fi-user-menu-trigger mky-user-menu-trigger"
                >
                    <x-filament-panels::avatar.user :user="$user" loading="lazy" />

                    <span
                        class="mky-user-menu-status absolute right-0 bottom-0 block size-2.5 rounded-full bg-success-400"
                        aria-hidden="true"
                    ></span>
                </button>
            </div>
        @else
            <button
                aria-label="{{ __('filament-panels::layout.actions.open_user_menu.label') }}"
                type="button"
                class="fi-user-menu-trigger"
            >
                <x-filament-panels::avatar.user :user="$user" loading="lazy" />

                <span
                    @if ($isSidebarCollapsibleOnDesktop)
                        x-show="! $store.sidebar.isCollapsed"
                    @endif
                    class="fi-user-menu-trigger-text"
                >
                    {{ $userName }}
                </span>

                {{
                    \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::ChevronUp, alias: \Filament\View\PanelsIconAlias::USER_MENU_TOGGLE_BUTTON, attributes: new \Illuminate\View\ComponentAttributeBag([
                        'x-show' => $isSidebarCollapsibleOnDesktop ? '! $store.sidebar.isCollapsed' : null,
                    ]))
                }}
            </button>
        @endif
    </x-slot>

    <div class="mky-user-menu-account">
        <x-filament-panels::avatar.user :user="$user" loading="lazy" />

        <div class="min-w-0">
            <p class="truncate text-sm font-medium text-gray-900 dark:text-white">
                {{ $userName }}
            </p>

            @if (filled($userEmail))
                <p class="truncate text-xs text-gray-500 dark:text-gray-400">
                    {{ $userEmail }}
                </p>
            @endif
        </div>
    </div>

    @if ($hasProfileHeader)
        @php
            $item = $itemsBeforeThemeSwitcher['profile'];
            $itemColor = $item->getColor();
            $itemIcon = $item->getIcon();
            // Filament's default profile item (no profile page) is a static header
            // labelled with the user's name, which the account block above already
            // shows. Only render it when an app gave it a different label.
            $profileHeaderRepeatsAccount = trim(strip_tags((string) $item->getLabel())) === trim(strip_tags((string) $userName));

            unset($itemsBeforeThemeSwitcher['profile']);
        @endphp

        {{ \Filament\Support\Facades\FilamentView::renderHook(\Filament\View\PanelsRenderHook::USER_MENU_PROFILE_BEFORE) }}

        @unless ($profileHeaderRepeatsAccount)
            <x-filament::dropdown.header :color="$itemColor" :icon="$itemIcon">
                {{ $item->getLabel() }}
            </x-filament::dropdown.header>
        @endunless

        {{ \Filament\Support\Facades\FilamentView::renderHook(\Filament\View\PanelsRenderHook::USER_MENU_PROFILE_AFTER) }}
    @endif

    @if ($itemsBeforeThemeSwitcher->isNotEmpty())
        <x-filament::dropdown.list class="mky-user-menu-list">
            @foreach ($itemsBeforeThemeSwitcher as $key => $item)
                @if ($key === 'profile')
                    {{ \Filament\Support\Facades\FilamentView::renderHook(\Filament\View\PanelsRenderHook::USER_MENU_PROFILE_BEFORE) }}

                    {{ $item }}

                    {{ \Filament\Support\Facades\FilamentView::renderHook(\Filament\View\PanelsRenderHook::USER_MENU_PROFILE_AFTER) }}
                @else
                    {{ $item }}
                @endif
            @endforeach
        </x-filament::dropdown.list>
    @endif

    @if ($itemsAfterThemeSwitcher->isNotEmpty())
        <x-filament::dropdown.list class="mky-user-menu-list">
            @foreach ($itemsAfterThemeSwitcher as $key => $item)
                @if ($key === 'profile')
                    {{ \Filament\Support\Facades\FilamentView::renderHook(\Filament\View\PanelsRenderHook::USER_MENU_PROFILE_BEFORE) }}

                    {{ $item }}

                    {{ \Filament\Support\Facades\FilamentView::renderHook(\Filament\View\PanelsRenderHook::USER_MENU_PROFILE_AFTER) }}
                @else
                    {{ $item }}
                @endif
            @endforeach
        </x-filament::dropdown.list>
    @endif

    @if (filament()->hasDarkMode() && (! filament()->hasDarkModeForced()))
        <x-filament::dropdown.list class="mky-user-menu-theme">
            <x-mekaya::theme-switcher />
        </x-filament::dropdown.list>
    @endif
</x-filament::dropdown>

{{ \Filament\Support\Facades\FilamentView::renderHook(\Filament\View\PanelsRenderHook::USER_MENU_AFTER) }}
