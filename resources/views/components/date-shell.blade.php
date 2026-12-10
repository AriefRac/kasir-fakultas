{{--
    Kalender bergaya tema di atas <input type="date"> asli (lihat resources/js/date-picker.js).
    Slot: satu <input type="date" x-ref="native" class="select-native">. buttonId dipakai <label for>.
--}}
@props(['buttonId', 'invalid' => false, 'describedBy' => null, 'placeholder' => 'Pilih tanggal'])
<div x-data="datePicker" class="relative" @keydown.escape.stop="dpOpen && close()" @click.outside="dpOpen && close(false)">
    {{ $slot }}
    <button type="button" id="{{ $buttonId }}" x-ref="button"
            class="form-control flex items-center justify-between gap-2 pr-3 text-left disabled:cursor-not-allowed disabled:bg-page disabled:text-ink-3"
            @click="toggle()" @keydown.arrow-down.prevent="show()" :disabled="dpDisabled" :aria-expanded="dpOpen.toString()" aria-haspopup="dialog"
            @if ($invalid) aria-invalid="true" @endif @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif>
        <span class="truncate" :class="label === '' && 'text-ink-3'" x-text="label || @js($placeholder)">{{ $placeholder }}</span>
        <x-icon name="calendar-days" class="size-[18px] shrink-0 text-ink-3" />
    </button>
    <div x-ref="panel" x-show="dpOpen" x-cloak x-transition.opacity.duration.100ms role="dialog" aria-modal="false" aria-label="Pilih tanggal"
         class="fixed z-[70] w-[296px] rounded-2xl border border-line bg-surface p-3 shadow-pop">
        <div class="flex items-center justify-between gap-2">
            <button type="button" class="flex size-9 items-center justify-center rounded-control text-ink-2 hover:bg-page" @click="shiftMonth(-1)" aria-label="Bulan sebelumnya">
                <x-icon name="chevron-left" class="size-5" />
            </button>
            <p class="text-[15px] font-bold" x-text="monthLabel" aria-live="polite"></p>
            <button type="button" class="flex size-9 items-center justify-center rounded-control text-ink-2 hover:bg-page" @click="shiftMonth(1)" aria-label="Bulan berikutnya">
                <x-icon name="chevron-right" class="size-5" />
            </button>
        </div>
        <div class="mt-2 grid grid-cols-7 text-center text-[12px] font-semibold text-ink-3" aria-hidden="true">
            <template x-for="weekday in weekdays" :key="weekday"><span class="py-1" x-text="weekday"></span></template>
        </div>
        <div x-ref="grid" class="grid grid-cols-7 gap-0.5" role="grid"
             @keydown.arrow-left.prevent="moveFocus(-1)" @keydown.arrow-right.prevent="moveFocus(1)"
             @keydown.arrow-up.prevent="moveFocus(-7)" @keydown.arrow-down.prevent="moveFocus(7)"
             @keydown.page-up.prevent="moveFocus(0, -1)" @keydown.page-down.prevent="moveFocus(0, 1)">
            <template x-for="day in days" :key="day.iso">
                <button type="button" :data-iso="day.iso" :tabindex="day.iso === dpFocus ? 0 : -1"
                        @click="pick(day.iso)" @focus="dpFocus = day.iso" :disabled="day.isDisabled"
                        :aria-label="day.label" :aria-pressed="day.isSelected.toString()" :aria-current="day.isToday ? 'date' : null"
                        class="relative flex h-9 items-center justify-center rounded-control text-[14px] focus-visible:outline-2 focus-visible:outline-primary disabled:cursor-not-allowed disabled:opacity-30"
                        :class="{
                            'bg-primary font-bold text-white hover:bg-primary-hover': day.isSelected,
                            'hover:bg-page': !day.isSelected,
                            'text-ink': day.inMonth && !day.isSelected,
                            'text-ink-3': !day.inMonth && !day.isSelected,
                            'font-bold text-primary': day.isToday && !day.isSelected,
                        }">
                    <span x-text="day.day"></span>
                    <span x-show="day.isToday && !day.isSelected" class="absolute bottom-1 size-1 rounded-full bg-primary" aria-hidden="true"></span>
                </button>
            </template>
        </div>
        <div class="mt-2 flex items-center justify-between border-t border-line pt-2">
            <button type="button" class="h-9 rounded-control px-3 text-[14px] font-semibold text-ink-2 hover:bg-page" @click="clear()">Hapus</button>
            <button type="button" class="h-9 rounded-control px-3 text-[14px] font-semibold text-primary hover:bg-primary-soft" @click="pickToday()">Hari ini</button>
        </div>
    </div>
</div>
