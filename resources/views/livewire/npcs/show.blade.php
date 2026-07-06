<x-entity-show
    :name="$npc->name"
    :upp="$npc->uppString()"
    :image-path="$npc->image_path"
    :image-alt="$npc->name"
    header-label="Personnel File"
    :edit-route="auth()->check() ? route('npcs.edit', $npc) : null"
>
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

            <x-ego-network
                :center="['name' => $npc->name, 'type' => 'NPC', 'imageUrl' => $npc->image_path ? asset('storage/' . $npc->image_path) : null]"
                :connections="$this->networkConnections"
                title="Connections"
            />

            <x-editable-notes
                :content="$npc->notes"
                :can-edit="auth()->check()"
                placeholder="Background, motivations, secrets..."
            />
        </div>

        {{-- Right column: UPP + Skills --}}
        <div class="space-y-4">
            <x-upp-card :model="$npc" />
            <x-skills-card :skills="$this->skills" />
        </div>
    </div>
</x-entity-show>
