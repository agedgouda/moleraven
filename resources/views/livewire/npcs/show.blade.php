<x-entity-show :name="$npc->name" :upp="$npc->uppString()" :image-path="$npc->image_path" :image-alt="$npc->name">
    <x-slot name="identity">
        <div class="grid grid-cols-2 gap-x-6 gap-y-2 text-sm">
            @if ($npc->homeworld)
                <div class="text-zinc-500 dark:text-zinc-400">Homeworld</div>
                <div class="text-zinc-800 dark:text-zinc-200">{{ $npc->homeworld->display_label }}</div>
            @endif
            @if ($npc->lastKnownPlanet)
                <div class="text-zinc-500 dark:text-zinc-400">Last Known Planet</div>
                <div class="text-zinc-800 dark:text-zinc-200">{{ $npc->lastKnownPlanet->display_label }}</div>
            @endif
            @if ($npc->age)
                <div class="text-zinc-500 dark:text-zinc-400">Age</div>
                <div class="text-zinc-800 dark:text-zinc-200">{{ $npc->age }}</div>
            @endif
        </div>
    </x-slot>

    {{-- Two columns: connections | UPP + skills --}}
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">

            @php
                $networkConns = $this->connections->map(fn($c) => ['name' => $c['name'], 'label' => $c['label'], 'relation' => $c['relation'], 'route' => $c['route'], 'imageUrl' => $c['model']?->image_path ? asset('storage/' . $c['model']->image_path) : null])->values()->toArray();
            @endphp
            <x-ego-network :center="['name' => $npc->name, 'type' => 'NPC', 'imageUrl' => $npc->image_path ? asset('storage/' . $npc->image_path) : null]" :connections="$networkConns" />

            {{-- Notes --}}
            @if ($npc->notes)
                <div class="rounded-xl border border-zinc-200 p-6 dark:border-zinc-700">
                    <flux:heading size="lg" class="mb-3">Notes</flux:heading>
                    <p class="text-sm text-zinc-700 dark:text-zinc-300">{{ $npc->notes }}</p>
                </div>
            @endif
        </div>

        {{-- Right column: UPP + Skills --}}
        <div class="space-y-4">
            {{-- UPP --}}
            <div class="overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700">
                <div class="px-6 pt-6 pb-4">
                    <flux:heading size="lg">UPP</flux:heading>
                </div>
                @foreach([['strength','Strength'],['dexterity','Dexterity'],['endurance','Endurance'],['intelligence','Intelligence'],['education','Education'],['social_standing','Social Standing']] as [$field, $label])
                    @php $val = $npc->$field; $dm = \App\Support\Mgt2::dm($val); @endphp
                    <div class="flex items-center gap-3 px-6 py-2 {{ $loop->odd ? 'bg-zinc-200 dark:bg-zinc-800/40' : '' }}">
                        <span class="flex-1 text-sm text-zinc-700 dark:text-zinc-300">{{ $label }}</span>
                        <span class="w-8 text-right font-mono text-sm font-semibold text-zinc-800 dark:text-zinc-200">{{ \App\Support\Mgt2::uppHex($val) }}</span>
                        <span class="w-12 shrink-0 text-right text-xs {{ $dm > 0 ? 'text-green-600' : ($dm < 0 ? 'text-red-500' : 'text-zinc-400') }}">
                            DM {{ $dm >= 0 ? '+'.$dm : $dm }}
                        </span>
                    </div>
                @endforeach
                <div class="pb-2"></div>
            </div>

            {{-- Skills --}}
            @if ($this->skills->isNotEmpty())
                <div class="overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700">
                    <div class="px-6 pt-6 pb-4">
                        <flux:heading size="lg">Skills</flux:heading>
                    </div>
                    <div class="pb-2">
                        @foreach ($this->skills as $skill)
                            <div class="flex items-center justify-between px-6 py-2 {{ $loop->odd ? 'bg-zinc-200 dark:bg-zinc-800/40' : '' }}">
                                <span class="text-sm text-zinc-800 dark:text-zinc-200">{{ $skill->name }}</span>
                                <span class="font-mono text-sm font-semibold text-blue-600 dark:text-blue-400">{{ $skill->level }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-entity-show>
