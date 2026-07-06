<div class="flex h-full w-full flex-1 flex-col gap-6 p-6">
    <div class="flex items-center gap-3">
        <flux:button href="{{ route('planets.show', $planet) }}" icon="arrow-left" variant="ghost" size="sm" wire:navigate />
        <span class="text-2xl font-semibold text-zinc-800 dark:text-white">{{ $planet->display_label }}</span>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        {{-- Left: Form --}}
        <div class="space-y-6">

            {{-- Location --}}
            <div class="space-y-4 rounded-xl border border-zinc-200 p-6 dark:border-zinc-700">
                <flux:heading size="lg">Location</flux:heading>

                <flux:field>
                    <flux:label>Sector</flux:label>
                    <flux:select wire:model.live="sector" placeholder="Select sector...">
                        @foreach($sectors as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </flux:select>
                    <flux:error name="sector" />
                </flux:field>

                <flux:field>
                    <flux:label>Hex</flux:label>
                    <flux:select wire:model.live="hex" placeholder="{{ blank($sector) ? 'Select a sector first' : 'Select hex...' }}" :disabled="blank($sector)">
                        @foreach($this->hexOptions as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </flux:select>
                    <flux:error name="hex" />
                </flux:field>
            </div>

            {{-- Campaign overrides --}}
            <div class="space-y-4 rounded-xl border border-zinc-200 p-6 dark:border-zinc-700">
                <div>
                    <flux:heading size="lg">IISS Data Override</flux:heading>
                    <flux:subheading>Leave any field blank to use TravellerMap data.</flux:subheading>
                </div>

                <flux:field>
                    <flux:label>World Name</flux:label>
                    <flux:input wire:model="nameOverride" placeholder="{{ $this->worldData['Name'] ?? 'e.g. Regina' }}" />
                </flux:field>

                <flux:field>
                    <flux:label>UWP</flux:label>
                    <flux:input wire:model="uwpOverride" placeholder="{{ $this->worldData['UWP'] ?? 'e.g. A788899-C' }}" class="font-mono" />
                    <flux:description>Format: A788899-C (Starport, Size, Atmo, Hydro, Pop, Gov, Law, Tech)</flux:description>
                    <flux:error name="uwpOverride" />
                </flux:field>

                <div class="grid grid-cols-2 gap-4">
                    <flux:field>
                        <flux:label>Travel Zone</flux:label>
                        <flux:select wire:model="zoneOverride">
                            <option value="">— use TravellerMap —</option>
                            <option value="">Green (clear)</option>
                            <option value="A">Amber</option>
                            <option value="R">Red</option>
                        </flux:select>
                        <flux:error name="zoneOverride" />
                    </flux:field>

                    <flux:field>
                        <flux:label>Allegiance</flux:label>
                        <flux:input wire:model="allegianceOverride" placeholder="{{ $this->worldData['Allegiance'] ?? 'e.g. Im' }}" class="font-mono" />
                    </flux:field>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <flux:field>
                        <flux:label>Stars</flux:label>
                        <flux:input wire:model="starsOverride" placeholder="{{ $this->worldData['Stars'] ?? 'e.g. G2 V M1 V' }}" class="font-mono" />
                    </flux:field>

                    <flux:field>
                        <flux:label>PBG</flux:label>
                        <flux:input wire:model="pbgOverride" placeholder="{{ $this->worldData['PBG'] ?? 'e.g. 623' }}" class="font-mono" />
                        <flux:description>Pop multiplier, Belts, Gas Giants</flux:description>
                        <flux:error name="pbgOverride" />
                    </flux:field>
                </div>

                <flux:field>
                    <flux:label>Bases</flux:label>
                    <flux:input wire:model="basesOverride" placeholder="{{ $this->worldData['Bases'] ?? 'e.g. NS' }}" class="font-mono" />
                    <flux:description>N=Naval S=Scout W=Way Station D=Depot T=Consulate</flux:description>
                </flux:field>

                <flux:field>
                    <flux:label>Trade Codes</flux:label>
                    <flux:input wire:model="remarksOverride" placeholder="{{ $this->worldData['Remarks'] ?? 'e.g. Ri Pa Ph Ga' }}" class="font-mono" />
                    <flux:description>Space-separated codes: Ag As Ba De Fl Ga Hi Ht Ic In Lo Lt Na Ni Po Ri Va Wa</flux:description>
                </flux:field>
            </div>

            {{-- Survey notes --}}
            <div class="rounded-xl border border-zinc-200 p-6 dark:border-zinc-700">
                <flux:field>
                    <flux:label>Survey Notes</flux:label>
                    <flux:textarea wire:model="notes" rows="5" placeholder="Campaign notes, scout observations, points of interest..." />
                </flux:field>
            </div>

            <div class="flex gap-3">
                <flux:button wire:click="save" variant="primary">Save</flux:button>
                <flux:button href="{{ route('planets.show', $planet) }}" variant="ghost" wire:navigate>Back</flux:button>
            </div>
        </div>

        {{-- Right: World data preview from TravellerMap --}}
        <div class="space-y-4">
            @php $world = $this->worldData; @endphp
            @if (!$sector || !$hex)
                <div class="rounded-xl border border-dashed border-zinc-300 p-6 text-center text-sm text-zinc-500 dark:border-zinc-700">
                    Select a sector and hex to load world data.
                </div>
            @elseif (!$world)
                <div class="rounded-xl border border-red-200 bg-red-50 p-6 text-sm text-red-600 dark:border-red-800 dark:bg-red-900/20 dark:text-red-400">
                    World not found. Check the sector and hex code.
                </div>
            @else
                <div class="overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700">
                    <div class="border-b border-zinc-200 bg-zinc-50 px-4 py-2 dark:border-zinc-700 dark:bg-zinc-900">
                        <span class="text-xs font-semibold uppercase tracking-widest text-zinc-400">TravellerMap Source Data</span>
                    </div>
                    <div class="p-4 space-y-3">
                        <img
                            src="https://travellermap.com/api/jumpmap?{{ http_build_query(['sector' => $sector, 'hex' => $hex, 'jump' => 1, 'style' => 'poster']) }}"
                            alt="Jump map for {{ $world['Name'] ?? $hex }}"
                            class="w-full rounded border border-zinc-200 dark:border-zinc-700"
                        >

                        <div class="flex items-baseline gap-3 flex-wrap">
                            <span class="font-bold text-zinc-900 dark:text-white">{{ $world['Name'] ?? 'Unknown' }}</span>
                            <span class="font-mono text-sm tracking-widest text-blue-600 dark:text-blue-400">{{ $world['UWP'] ?? '' }}</span>
                            @if (($world['Zone'] ?? '') === 'A')
                                <span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-800">Amber</span>
                            @elseif (($world['Zone'] ?? '') === 'R')
                                <span class="rounded-full bg-red-100 px-2 py-0.5 text-xs font-semibold text-red-800">Red</span>
                            @endif
                        </div>

                        <div class="grid grid-cols-2 gap-x-4 gap-y-1 text-sm text-zinc-600 dark:text-zinc-400">
                            @foreach ([
                                ['Allegiance', $world['Allegiance'] ?? null],
                                ['Bases', $world['Bases'] ?? null],
                                ['PBG', $world['PBG'] ?? null],
                                ['Stars', $world['Stars'] ?? null],
                            ] as [$label, $val])
                                @if ($val)
                                    <div><span class="font-medium text-zinc-500">{{ $label }}:</span> <span class="font-mono">{{ $val }}</span></div>
                                @endif
                            @endforeach
                        </div>

                        @if (!empty($world['Remarks']))
                            <div class="flex flex-wrap gap-1">
                                @foreach (array_filter(explode(' ', $world['Remarks'])) as $code)
                                    <span class="rounded bg-zinc-100 px-1.5 py-0.5 font-mono text-xs text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300">{{ $code }}</span>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
