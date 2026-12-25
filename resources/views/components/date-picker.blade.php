@props([
    'name',
    'id' => null,
    'value' => '',
    'label' => null,
    'placeholder' => 'DD/MM/YYYY',
    'required' => false,
    'disabled' => false,
    'class' => '',
    'containerClass' => 'w-full'
])

@php
    $inputId = $id ?? $name . '_' . uniqid();
    $initialValue = old($name, $value);
@endphp

<div 
    x-data="indonesianDatePicker({ value: '{{ $initialValue }}' })" 
    class="relative {{ $containerClass }}"
>
    @if($label)
        <label for="{{ $inputId }}" class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
            {{ $label }}
            @if($required)
                <span class="text-rose-400">*</span>
            @endif
        </label>
    @endif

    <!-- Hidden standard ISO value (YYYY-MM-DD) for 100% backend form & controller compatibility -->
    <input 
        type="hidden" 
        name="{{ $name }}" 
        :value="isoDate"
        @if($required) required @endif
    >

    <!-- Visible Indonesian formatted input (DD/MM/YYYY) -->
    <div class="relative flex items-center">
        <input 
            type="text" 
            id="{{ $inputId }}"
            :value="displayDate"
            @input="onInput($event)"
            @keydown.enter.prevent="open = false"
            placeholder="{{ $placeholder }}"
            maxlength="10"
            @if($disabled) disabled @endif
            class="w-full bg-[#070D1A] border border-slate-700/80 hover:border-violet-500/60 focus:border-violet-500 focus:ring-2 focus:ring-violet-500/20 text-slate-100 placeholder-slate-500 text-xs rounded-xl px-3.5 py-2.5 font-mono tracking-wider transition-all duration-200 outline-none pr-10 shadow-inner {{ $class }}"
        >

        <!-- Calendar Dropdown Toggle Button -->
        <button 
            type="button" 
            @click="open = !open" 
            title="Pilih Tanggal (Kalender)"
            class="absolute right-2.5 p-1 rounded-lg text-slate-400 hover:text-violet-300 hover:bg-violet-950/40 transition-colors focus:outline-none"
        >
            <svg class="w-4 h-4 text-violet-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
            </svg>
        </button>
    </div>

    <!-- Calendar Dropdown Modal / Popup (Orchid Style) -->
    <div 
        x-show="open" 
        x-transition:enter="transition ease-out duration-150 transform"
        x-transition:enter-start="opacity-0 scale-95 translate-y-1"
        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
        x-transition:leave="transition ease-in duration-100 transform"
        x-transition:leave-start="opacity-100 scale-100 translate-y-0"
        x-transition:leave-end="opacity-0 scale-95 translate-y-1"
        @click.outside="open = false"
        @keydown.escape.window="open = false"
        class="absolute left-0 z-50 mt-2 w-72 bg-[#0B1325] border border-violet-500/30 rounded-2xl shadow-2xl shadow-violet-950/50 p-3.5 text-slate-100 select-none backdrop-blur-md"
        style="display: none;"
    >
        <!-- Calendar Header: Month + Year Navigator -->
        <div class="flex items-center justify-between pb-2 mb-2 border-b border-slate-800">
            <button 
                type="button" 
                @click="prevMonth()" 
                class="p-1 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800 transition-colors"
                title="Bulan Sebelumnya"
            >
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                </svg>
            </button>
            <div class="text-xs font-bold text-white tracking-wide">
                <span x-text="monthNames[viewMonth]" class="text-violet-300"></span>
                <span x-text="viewYear" class="text-slate-400 font-mono ml-1"></span>
            </div>
            <button 
                type="button" 
                @click="nextMonth()" 
                class="p-1 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800 transition-colors"
                title="Bulan Berikutnya"
            >
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                </svg>
            </button>
        </div>

        <!-- Days of Week Header (Indonesian: Min, Sen, Sel, Rab, Kam, Jum, Sab) -->
        <div class="grid grid-cols-7 gap-1 text-center mb-1">
            <template x-for="(dayName, dIdx) in dayNames" :key="dIdx">
                <div 
                    class="text-[10px] font-bold font-mono tracking-wider py-1"
                    :class="dIdx === 0 ? 'text-rose-400' : (dIdx === 6 ? 'text-teal-400' : 'text-slate-400')"
                    x-text="dayName"
                ></div>
            </template>
        </div>

        <!-- Days Grid -->
        <div class="grid grid-cols-7 gap-1 text-center">
            <template x-for="(dayObj, dIdx) in daysInMonth" :key="dIdx">
                <div>
                    <template x-if="dayObj.day === null">
                        <div class="w-8 h-8"></div>
                    </template>
                    <template x-if="dayObj.day !== null">
                        <button 
                            type="button"
                            @click="selectDate(viewYear, viewMonth, dayObj.day)"
                            :class="{
                                'bg-gradient-to-r from-violet-600 to-indigo-600 text-white font-bold shadow-md shadow-violet-900/60 border border-violet-400/40': dayObj.isSelected,
                                'border border-teal-500/50 text-teal-300 font-semibold bg-teal-950/20': dayObj.isToday && !dayObj.isSelected,
                                'text-slate-300 hover:bg-violet-900/40 hover:text-white': !dayObj.isSelected && !dayObj.isToday
                            }"
                            class="w-8 h-8 rounded-lg text-xs flex items-center justify-center transition-all duration-150 mx-auto"
                        >
                            <span x-text="dayObj.day"></span>
                        </button>
                    </template>
                </div>
            </template>
        </div>

        <!-- Indonesian Quick Chips (Aksi Cepat) -->
        <div class="mt-3 pt-2.5 border-t border-slate-800/80 flex flex-wrap items-center justify-between gap-1 text-[10px]">
            <div class="flex flex-wrap gap-1">
                <button 
                    type="button" 
                    @click="setToday()" 
                    class="px-2 py-0.5 rounded-md bg-teal-950/40 hover:bg-teal-900/60 text-teal-300 border border-teal-500/30 transition-colors"
                >
                    Hari Ini
                </button>
                <button 
                    type="button" 
                    @click="setYesterday()" 
                    class="px-2 py-0.5 rounded-md bg-slate-800 hover:bg-slate-700 text-slate-300 transition-colors"
                >
                    Kemarin
                </button>
                <button 
                    type="button" 
                    @click="setStartOfMonth()" 
                    class="px-2 py-0.5 rounded-md bg-slate-800 hover:bg-slate-700 text-slate-300 transition-colors"
                >
                    Awal Bln
                </button>
            </div>
            <button 
                type="button" 
                @click="clearDate()" 
                class="px-1.5 py-0.5 rounded-md text-slate-400 hover:text-rose-400 transition-colors"
                title="Kosongkan tanggal"
            >
                Hapus
            </button>
        </div>
    </div>
</div>
