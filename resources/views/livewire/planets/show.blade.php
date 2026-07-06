@php
    $wd   = $this->worldData;
    $uwp  = $this->uwp;
    $pbg  = $this->pbg;
    $zone = $this->travelZone;

    $mapUrl = 'https://travellermap.com/?' . http_build_query([
        'sector' => $planet->sector,
        'hex'    => $planet->hex,
    ]);

    $uwpStr = $wd['UWP'] ?? '???????-?';
    $name   = $wd['Name'] ?? ($planet->sector . ' / ' . $planet->hex);
@endphp

<div class="mx-auto max-w-5xl space-y-6 px-6 py-8">

    {{-- Header --}}
    <div class="overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700">
        {{-- IISS section label --}}
        <div class="flex items-center px-6 py-1.5 bg-zinc-100 dark:bg-zinc-800 border-b border-zinc-200 dark:border-zinc-700">
            <span class="flex-1 font-mono text-[10px] font-semibold uppercase tracking-[0.2em] text-zinc-400">IISS World Survey Report · Ref: {{ strtoupper(substr(md5($planet->sector.$planet->hex), 0, 8)) }}</span>
            @auth
                <flux:button href="{{ route('planets.edit', $planet) }}" icon="pencil" variant="ghost" size="xs" wire:navigate />
            @endauth
        </div>
        <div class="flex items-center gap-6 bg-zinc-50 px-6 py-4 dark:bg-zinc-900">
            <div class="shrink-0 rounded-full"
                 @if ($zone === 'Red') style="box-shadow: 0 0 0 4px #ef4444;"
                 @elseif ($zone === 'Amber') style="box-shadow: 0 0 0 4px #f59e0b;"
                 @endif>
                <x-planet-icon :planet="$planet" class="h-20 w-20" />
            </div>
            <div class="flex-1 min-w-0">
                <div class="flex items-center gap-3 flex-wrap">
                    <h1 class="text-2xl font-bold tracking-tight text-zinc-900 dark:text-white font-mono">{{ $name }}</h1>
                </div>
                <div class="mt-1 text-sm text-zinc-500">{{ $planet->sector }} · Hex {{ $planet->hex }}</div>
                <div class="mt-2 flex items-center gap-4 flex-wrap">
                    <span class="font-mono text-lg font-semibold tracking-widest text-zinc-800 dark:text-zinc-200">{{ $uwpStr }}</span>
                    @if (!empty($this->tradeCodes))
                        <span class="text-sm text-zinc-500">{{ implode(' ', $this->tradeCodes) }}</span>
                    @endif
                </div>
                @if ($wd['Allegiance'] ?? null)
                    <div class="mt-1 text-xs text-zinc-400 font-mono uppercase tracking-widest">Allegiance: {{ $wd['Allegiance'] }}</div>
                @endif
            </div>
        </div>

    </div>

    {{-- Main grid --}}
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">

        {{-- Physical Survey --}}
        <div class="overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700">
            <div class="border-b border-zinc-200 bg-zinc-50 px-4 py-2 dark:border-zinc-700 dark:bg-zinc-900">
                <span class="font-mono text-xs font-semibold uppercase tracking-widest text-zinc-500">§ 1 — Physical Survey</span>
            </div>
            @if (!empty($uwp))
                @foreach ([
                    ['Size', 'Diameter', $uwp['diameter']],
                    ['Size', 'Gravity', $uwp['gravity']],
                    ['Atmo ' . strtoupper(dechex($uwp['atmo'])), 'Atmosphere', $uwp['atmoDesc']],
                    ['Hydro ' . strtoupper(dechex($uwp['hydro'])), 'Hydrosphere', $uwp['hydroDesc']],
                ] as $i => [$code, $label, $value])
                    <div class="flex gap-3 px-4 py-2.5 {{ $i % 2 === 0 ? 'bg-zinc-200/50 dark:bg-zinc-800/30' : '' }}">
                        <span class="w-16 shrink-0 font-mono text-xs text-zinc-400 pt-0.5">{{ $code }}</span>
                        <span class="w-32 shrink-0 text-sm text-zinc-500 dark:text-zinc-400">{{ $label }}</span>
                        <span class="text-sm text-zinc-800 dark:text-zinc-200">{{ $value }}</span>
                    </div>
                @endforeach
            @else
                <div class="px-4 py-4 text-sm text-zinc-400">No UWP data available.</div>
            @endif
        </div>

        {{-- System Data --}}
        <div class="overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700">
            <div class="border-b border-zinc-200 bg-zinc-50 px-4 py-2 dark:border-zinc-700 dark:bg-zinc-900">
                <span class="font-mono text-xs font-semibold uppercase tracking-widest text-zinc-500">§ 2 — System Data</span>
            </div>

            {{-- Stellar breakdown --}}
            @if (!empty($this->stars))
                @foreach ($this->stars as $idx => $star)
                    <div class="px-4 py-3 {{ $idx % 2 === 0 ? 'bg-zinc-200/50 dark:bg-zinc-800/30' : '' }}">
                        <div class="flex items-center gap-2 mb-1">
                            <span class="font-mono text-xs font-bold text-zinc-500">{{ $idx === 0 ? 'Primary' : 'Companion ' . $idx }}</span>
                            <span class="font-mono text-xs text-zinc-400">{{ $star['token'] }}</span>
                        </div>
                        <div class="grid grid-cols-3 gap-2 text-sm">
                            <div>
                                <div class="text-xs text-zinc-400">Class</div>
                                <div class="text-zinc-800 dark:text-zinc-200">{{ $star['typeDesc'] }}</div>
                            </div>
                            <div>
                                <div class="text-xs text-zinc-400">Temperature</div>
                                <div class="font-mono text-zinc-800 dark:text-zinc-200">{{ $star['tempK'] }}</div>
                            </div>
                            <div>
                                <div class="text-xs text-zinc-400">Mass</div>
                                <div class="font-mono text-zinc-800 dark:text-zinc-200">{{ $star['mass'] }}</div>
                            </div>
                        </div>
                    </div>
                @endforeach
                <div class="h-px bg-zinc-200 dark:bg-zinc-700"></div>
            @endif

            @foreach ([
                ['Gas Giants', $pbg['gg'] > 0 ? $pbg['gg'] . ' detected' : 'None detected'],
                ['Planetoid Belts', $pbg['belts'] > 0 ? $pbg['belts'] . ' belt(s)' : 'None'],
                ['Pop. Multiplier', $pbg['popMult'] ?: '—'],
            ] as $i => [$label, $value])
                <div class="flex gap-3 px-4 py-2.5 {{ $i % 2 !== 0 ? 'bg-zinc-200/50 dark:bg-zinc-800/30' : '' }}">
                    <span class="w-40 shrink-0 text-sm text-zinc-500 dark:text-zinc-400">{{ $label }}</span>
                    <span class="font-mono text-sm text-zinc-800 dark:text-zinc-200">{{ $value }}</span>
                </div>
            @endforeach
        </div>

        {{-- Societal Profile --}}
        <div class="overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700">
            <div class="border-b border-zinc-200 bg-zinc-50 px-4 py-2 dark:border-zinc-700 dark:bg-zinc-900">
                <span class="font-mono text-xs font-semibold uppercase tracking-widest text-zinc-500">§ 3 — Societal Profile</span>
            </div>
            @if (!empty($uwp))
                @foreach ([
                    ['Pop ' . strtoupper(dechex($uwp['pop'])), 'Population', $uwp['popDesc']],
                    ['Gov ' . strtoupper(dechex($uwp['gov'])), 'Government', $uwp['govDesc']],
                    ['Law ' . strtoupper(dechex($uwp['law'])), 'Law Level', $uwp['lawDesc']],
                ] as $i => [$code, $label, $value])
                    <div class="flex gap-3 px-4 py-2.5 {{ $i % 2 === 0 ? 'bg-zinc-200/50 dark:bg-zinc-800/30' : '' }}">
                        <span class="w-16 shrink-0 font-mono text-xs text-zinc-400 pt-0.5">{{ $code }}</span>
                        <span class="w-32 shrink-0 text-sm text-zinc-500 dark:text-zinc-400">{{ $label }}</span>
                        <span class="text-sm text-zinc-800 dark:text-zinc-200">{{ $value }}</span>
                    </div>
                @endforeach
            @else
                <div class="px-4 py-4 text-sm text-zinc-400">No UWP data available.</div>
            @endif
        </div>

        {{-- Infrastructure --}}
        <div class="overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700">
            <div class="border-b border-zinc-200 bg-zinc-50 px-4 py-2 dark:border-zinc-700 dark:bg-zinc-900">
                <span class="font-mono text-xs font-semibold uppercase tracking-widest text-zinc-500">§ 4 — Infrastructure</span>
            </div>
            @if (!empty($uwp))
                <div class="flex gap-3 px-4 py-2.5 bg-zinc-200/50 dark:bg-zinc-800/30">
                    <span class="w-16 shrink-0 font-mono text-xs text-zinc-400 pt-0.5">Port {{ $uwp['starport'] }}</span>
                    <span class="w-32 shrink-0 text-sm text-zinc-500 dark:text-zinc-400">Starport</span>
                    <span class="text-sm text-zinc-800 dark:text-zinc-200">{{ $uwp['starportDesc'] }}</span>
                </div>
                <div class="flex gap-3 px-4 py-2.5">
                    <span class="w-16 shrink-0 font-mono text-xs text-zinc-400 pt-0.5">TL {{ $uwp['tech'] }}</span>
                    <span class="w-32 shrink-0 text-sm text-zinc-500 dark:text-zinc-400">Technology</span>
                    <span class="text-sm text-zinc-800 dark:text-zinc-200">{{ $uwp['techDesc'] }}</span>
                </div>
                @if (!empty($this->bases))
                    <div class="flex gap-3 px-4 py-2.5 bg-zinc-200/50 dark:bg-zinc-800/30">
                        <span class="w-16 shrink-0 font-mono text-xs text-zinc-400 pt-0.5">Base</span>
                        <span class="w-32 shrink-0 text-sm text-zinc-500 dark:text-zinc-400">Installations</span>
                        <span class="text-sm text-zinc-800 dark:text-zinc-200">{{ implode(', ', $this->bases) }}</span>
                    </div>
                @endif
                @if (!empty($this->tradeCodes))
                    <div class="flex gap-3 px-4 py-2.5 {{ empty($this->bases) ? 'bg-zinc-200/50 dark:bg-zinc-800/30' : '' }}">
                        <span class="w-16 shrink-0 font-mono text-xs text-zinc-400 pt-0.5">TC</span>
                        <span class="w-32 shrink-0 text-sm text-zinc-500 dark:text-zinc-400">Trade Codes</span>
                        <span class="font-mono text-sm text-zinc-800 dark:text-zinc-200">{{ implode(' ', $this->tradeCodes) }}</span>
                    </div>
                @endif
            @else
                <div class="px-4 py-4 text-sm text-zinc-400">No UWP data available.</div>
            @endif
        </div>
    </div>

    {{-- Sophonts --}}
    @if (!empty($this->sophonts))
        <div class="overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700">
            <div class="border-b border-zinc-200 bg-zinc-50 px-4 py-2 dark:border-zinc-700 dark:bg-zinc-900">
                <span class="font-mono text-xs font-semibold uppercase tracking-widest text-zinc-500">§ 5 — Sophonts &amp; Inhabitants</span>
            </div>
            @foreach ($this->sophonts as $i => $sophont)
                <div class="flex items-center gap-3 px-4 py-2.5 {{ $i % 2 === 0 ? 'bg-zinc-200/50 dark:bg-zinc-800/30' : '' }}">
                    <span class="w-40 shrink-0 text-sm font-medium text-zinc-800 dark:text-zinc-200">
                        {{ $sophont['name'] }}
                        @if ($sophont['native'])
                            <span class="ml-1 rounded bg-zinc-200 px-1 py-0.5 text-[10px] font-semibold uppercase tracking-wider text-zinc-500 dark:bg-zinc-700 dark:text-zinc-400">Native</span>
                        @endif
                    </span>
                    <span class="text-sm text-zinc-500 dark:text-zinc-400">{{ $sophont['status'] }}</span>
                </div>
            @endforeach
        </div>
    @endif

    {{-- Fauna --}}
    @if ($this->nativeAnimals->isNotEmpty())
        <div class="overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700">
            <div class="border-b border-zinc-200 bg-zinc-50 px-4 py-2 dark:border-zinc-700 dark:bg-zinc-900">
                <span class="font-mono text-xs font-semibold uppercase tracking-widest text-zinc-500">§ 6 — Recorded Fauna</span>
            </div>
            <table class="w-full text-sm">
                <thead class="bg-zinc-50 dark:bg-zinc-800/50">
                    <tr>
                        <th class="px-4 py-2 text-left text-xs font-semibold uppercase tracking-wider text-zinc-500">Name</th>
                        <th class="px-4 py-2 text-left text-xs font-semibold uppercase tracking-wider text-zinc-500">Behaviour</th>
                        <th class="px-4 py-2 text-left text-xs font-semibold uppercase tracking-wider text-zinc-500">Hits</th>
                        <th class="px-4 py-2 text-left text-xs font-semibold uppercase tracking-wider text-zinc-500">Speed</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100 dark:divide-zinc-700">
                    @foreach ($this->nativeAnimals as $animal)
                        <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/30">
                            <td class="px-4 py-2.5">
                                <a href="{{ route('animals.show', $animal) }}" class="font-medium text-zinc-800 hover:text-blue-600 dark:text-zinc-200 dark:hover:text-blue-400" wire:navigate>
                                    {{ $animal->name }}
                                </a>
                            </td>
                            <td class="px-4 py-2.5 text-zinc-500 dark:text-zinc-400">
                                @if ($animal->behavior_type)
                                    {{ $animal->behavior_type->label() }}{{ $animal->behavior_subtype ? ' / ' . $animal->behavior_subtype->label() : '' }}
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-4 py-2.5 font-mono text-zinc-600 dark:text-zinc-400">{{ $animal->hits ?? '—' }}</td>
                            <td class="px-4 py-2.5 font-mono text-zinc-600 dark:text-zinc-400">{{ $animal->speed ? $animal->speed . 'm' : '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    {{-- Survey Notes --}}
    <div class="overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700"
         x-data="{ editing: false }">
        <div class="flex items-center border-b border-zinc-200 bg-zinc-50 px-4 py-2 dark:border-zinc-700 dark:bg-zinc-900">
            <span class="flex-1 font-mono text-xs font-semibold uppercase tracking-widest text-zinc-500">§ 7 — Survey Notes</span>
            @auth
                <button x-show="!editing" x-on:click="editing = true"
                    class="text-xs text-zinc-400 hover:text-zinc-600 dark:hover:text-zinc-300">Edit</button>
                <div x-show="editing" class="flex gap-2">
                    <flux:button size="xs" variant="primary" wire:click="saveNotes" x-on:click="editing = false">Save</flux:button>
                    <flux:button size="xs" variant="ghost" x-on:click="editing = false; $wire.set('notes', '{{ addslashes($planet->notes ?? '') }}')">Cancel</flux:button>
                </div>
            @endauth
        </div>
        <div x-show="!editing" class="px-6 py-4 text-sm leading-relaxed text-zinc-700 dark:text-zinc-300 whitespace-pre-wrap min-h-16">{{ $planet->notes ?: '' }}<span x-show="{{ json_encode(!$planet->notes) }}" class="text-zinc-400 italic">No survey notes recorded.</span></div>
        <div x-show="editing" class="p-4">
            <flux:textarea wire:model="notes" rows="6" placeholder="Scout observations, points of interest, hazards, local colour..." />
        </div>
    </div>

    {{-- Jump map --}}
    @php
        $jumpMapBase = 'https://travellermap.com/api/jumpmap?' . http_build_query([
            'sector' => $planet->sector,
            'hex'    => $planet->hex,
            'style'  => 'poster',
        ]);
    @endphp
    <div class="overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700"
         x-data="{ jump: 1 }">
        <div class="border-b border-zinc-200 bg-zinc-50 px-4 py-2 dark:border-zinc-700 dark:bg-zinc-900 flex items-center gap-3">
            <span class="font-mono text-xs font-semibold uppercase tracking-widest text-zinc-500 flex-1">§ 8 — Navigational Chart</span>
            <div class="flex items-center gap-1">
                @foreach ([1,2,3,4,5,6] as $j)
                    <button
                        x-on:click="jump = {{ $j }}"
                        x-bind:class="jump === {{ $j }} ? 'bg-red-700 text-white' : 'text-zinc-500 hover:bg-zinc-200 dark:hover:bg-zinc-700'"
                        class="rounded px-2 py-0.5 font-mono text-xs font-semibold transition-colors"
                    >J{{ $j }}</button>
                @endforeach
            </div>
            <a href="{{ $mapUrl }}" target="_blank" rel="noopener" class="text-xs text-blue-500 hover:underline">Open in TravellerMap ↗</a>
        </div>
        <div class="p-4 flex justify-center">
            <a href="{{ $mapUrl }}" target="_blank" rel="noopener">
                <img
                    x-bind:src="'{{ $jumpMapBase }}&jump=' + jump"
                    x-bind:alt="'Jump-' + jump + ' map for {{ $name }}'"
                    class="rounded-lg border border-zinc-200 dark:border-zinc-700 max-w-full"
                />
            </a>
        </div>
    </div>

</div>
