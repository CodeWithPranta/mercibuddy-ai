<div class="app-page">
    <div class="app-page-inner">
        <header class="app-results-head">
            <p class="app-eyebrow">{{ $country?->name }}</p>
            <h1 class="app-page-title">{{ $category?->name }}</h1>
            <p class="app-results-count">
                <strong>{{ $artisans->count() }}</strong>
                {{ Str::plural('artisan', $artisans->count()) }} available
            </p>
        </header>

        <div class="app-searchbar">
            <form role="search" class="app-searchbar-field">
                <label for="artisan-search" class="sr-only">Search artisans</label>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="11" cy="11" r="7" /><path stroke-linecap="round" d="m16.5 16.5 4 4" /></svg>
                <input wire:model.live.debounce.300ms="search" id="artisan-search" type="text" placeholder="Search by name, skill or area..." autocomplete="off">
            </form>
            <label class="app-searchbar-sort">
                <svg class="app-searchbar-sort-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 5h16l-6 7v5l-4 2v-7L4 5Z" />
                </svg>
                <select wire:model.live="sort" aria-label="Sort artisans">
                    <option value="">Apply filter</option>
                    @foreach ($this->sortOptions() as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
                <svg class="app-searchbar-sort-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" />
                </svg>
            </label>
        </div>
        <div wire:loading class="app-loading">Searching...</div>

        @if ($artisans->count() !== 0)
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-2">
                @foreach ($artisans as $artisan)
                    @php
                        $profilePhoto = str_starts_with((string) $artisan->profile_photo, 'http')
                            ? $artisan->profile_photo
                            : asset('storage/'.$artisan->profile_photo);
                        $profileUrl = route('artisan.show', ['artisan' => $artisan->id, 'slug' => Str::slug($artisan->full_name)]);
                        $skills = array_slice(array_values(array_filter((array) $artisan->skills)), 0, 5);
                    @endphp
                    <article class="relative flex min-h-[190px] flex-col rounded-2xl border-2 border-slate-300 bg-white p-3 shadow-sm transition hover:border-slate-400 hover:shadow-md sm:p-4">
                        <div class="grid flex-1 grid-cols-[auto_minmax(0,1fr)] items-start gap-3 pt-2 sm:gap-4">
                            <div class="flex flex-col items-start">
                                <span class="mb-2 inline-flex h-4 w-9 items-center rounded-full bg-slate-200" title="{{ $artisan->is_active ? 'Active' : 'Out of service' }}" aria-label="{{ $artisan->is_active ? 'Active' : 'Out of service' }}" role="status">
                                    <span class="h-4 w-4 rounded-full shadow-sm {{ $artisan->is_active ? 'ml-auto bg-emerald-500' : 'bg-slate-400' }}"></span>
                                </span>
                                <a href="{{ $profileUrl }}" wire:navigate.hover class="block">
                                    <div class="relative h-20 w-20 shrink-0 overflow-hidden rounded-full border-2 border-white bg-slate-100 shadow-sm">
                                        <svg viewBox="0 0 40 40" class="h-full w-full" aria-hidden="true">
                                            <rect width="40" height="40" fill="#334155"/>
                                            <circle cx="20" cy="15" r="8" fill="#cbd5e1"/>
                                            <path d="M4 40 C4 26 36 26 36 40 Z" fill="#94a3b8"/>
                                        </svg>
                                        <img src="{{ $profilePhoto }}" alt="{{ $artisan->full_name }} photo" class="absolute inset-0 h-full w-full object-cover" loading="lazy" onerror="this.style.display='none'">
                                    </div>
                                </a>
                            </div>

                            <a href="{{ $profileUrl }}" wire:navigate.hover class="block w-full">
                                <div class="flex h-[112px] w-full flex-col content-start items-start gap-[3px] overflow-hidden rounded-xl border border-slate-200 bg-slate-50 px-3 py-2">
                                    @forelse ($skills as $skill)
                                        <span class="block w-fit max-w-full truncate text-[12px] font-normal leading-[1.3] text-slate-700">{{ $skill }}</span>
                                    @empty
                                        <span class="text-[13px] font-medium leading-[1.5] text-slate-500">No skills added yet</span>
                                    @endforelse
                                </div>
                            </a>
                        </div>

                        <div class="mt-3 grid grid-cols-[minmax(0,1fr)_auto_minmax(0,1fr)] items-end gap-2 sm:gap-3">
                            <div class="min-w-0">
                                <p class="truncate text-base font-extrabold leading-tight text-slate-900">{{ $artisan->full_name }}</p>
                                <p class="mt-1 truncate text-xs font-semibold text-slate-700">
                                    {{ $artisan->profession ?: $artisan->category?->name }}
                                </p>
                                <p class="mt-1 flex items-center gap-1 truncate text-xs text-slate-700">
                                    <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21s7-6.1 7-11a7 7 0 1 0-14 0c0 4.9 7 11 7 11Z"/><circle cx="12" cy="10" r="2.5"/></svg>
                                    {{ $artisan->city?->name ?: ($artisan->state?->name ?: $artisan->country?->name) }}
                                </p>
                            </div>
                            <div class="flex w-20 shrink-0 flex-col items-center justify-center px-1 text-center sm:w-28 sm:px-3">
                                <p class="text-xl font-extrabold leading-none text-[#0a5c96] sm:text-2xl">{{ $artisan->satisfactionPercentage() }}%</p>
                                <p class="mt-1 whitespace-nowrap text-[9px] font-semibold text-[#0a5c96] sm:text-[11px]">satisfaction rate</p>
                            </div>
                            <span class="flex h-9 w-24 items-center justify-center justify-self-end whitespace-nowrap rounded-full bg-[#d9f7c6] text-xs font-extrabold text-[#043c2c] sm:h-10 sm:w-28 sm:text-sm">
                                @php
                                    $priceLabel = $artisan->priceLabel();
                                @endphp
                                @if ($priceLabel === null || $priceLabel === 'Price on request')
                                    On request
                                @else
                                    {{ $priceLabel }}
                                @endif
                            </span>
                        </div>
                    </article>
                @endforeach
            </div>
        @else
            <div class="app-empty-state">
                <span aria-hidden="true">Oops!</span>
                <p>No artisan available at the moment.</p>
                <a href="/" wire:navigate.hover class="app-artisan-link self-center">Please try after some time</a>
            </div>
        @endif
    </div>
</div>
