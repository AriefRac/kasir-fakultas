{{--
    Dropdown bergaya tema di atas <select> asli (lihat resources/js/select-menu.js).
    Slot: satu <select x-ref="native" class="select-native">. buttonId dipakai <label for>.
--}}
@props(['buttonId', 'invalid' => false, 'describedBy' => null])
<div x-data="selectMenu" class="relative" @keydown.escape.stop="smOpen && close()" @click.outside="smOpen && close(false)">
    {{ $slot }}
    <button type="button" id="{{ $buttonId }}" x-ref="button"
            class="form-control flex items-center justify-between gap-2 pr-3 text-left disabled:cursor-not-allowed disabled:bg-page disabled:text-ink-3"
            @click="toggle()" @keydown.arrow-down.prevent="move(1)" @keydown.arrow-up.prevent="move(-1)"
            :disabled="smDisabled" :aria-expanded="smOpen.toString()" aria-haspopup="listbox"
            @if ($invalid) aria-invalid="true" @endif @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif>
        <span class="truncate" :class="isPlaceholder && 'text-ink-3'" x-text="selectedLabel || ' '"></span>
        <x-icon name="chevron-down" class="size-4 shrink-0 text-ink-3 transition-transform duration-150" x-bind:class="smOpen && 'rotate-180'" />
    </button>
    <ul x-ref="list" x-show="smOpen" x-cloak x-transition.opacity.duration.100ms role="listbox" tabindex="-1"
        :aria-activedescendant="smActive >= 0 ? optionId(smActive) : null" aria-labelledby="{{ $buttonId }}"
        class="fixed z-[70] max-h-64 min-w-48 max-w-[min(28rem,calc(100vw-1rem))] overflow-y-auto overscroll-contain rounded-2xl border border-line bg-surface p-1.5 shadow-pop focus:outline-none"
        @keydown.arrow-down.prevent="move(1)" @keydown.arrow-up.prevent="move(-1)"
        @keydown.home.prevent="edge(false)" @keydown.end.prevent="edge(true)"
        @keydown.enter.prevent="choose(smActive)" @keydown.space.prevent="choose(smActive)" @keydown.tab="close(false)">
        <template x-for="(option, index) in smItems" :key="index">
            <li :id="optionId(index)" role="option" :aria-selected="(option.value === smValue).toString()" :aria-disabled="option.disabled.toString()"
                @click="choose(index)" @mouseenter="smActive = index"
                class="flex min-h-10 cursor-pointer items-center justify-between gap-2 rounded-control px-3 py-2 text-[15px]"
                :class="{
                    'bg-primary-soft font-semibold text-primary': option.value === smValue,
                    'bg-page': smActive === index && option.value !== smValue,
                    'text-ink-3': option.value === '' && option.value !== smValue,
                    'cursor-not-allowed opacity-50': option.disabled,
                }">
                <span x-text="option.label"></span>
                <x-icon name="check" class="size-4 shrink-0" x-show="option.value === smValue" />
            </li>
        </template>
    </ul>
</div>
