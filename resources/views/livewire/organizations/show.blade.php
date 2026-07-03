<x-entity-show :name="$organization->name" :image-path="$organization->image_path" :image-alt="$organization->name">
    <x-slot name="identity">
        <div class="grid grid-cols-2 gap-x-6 gap-y-2 text-sm">
            @if ($organization->type)
                <div class="text-zinc-500 dark:text-zinc-400">Type</div>
                <div class="text-zinc-800 dark:text-zinc-200">{{ $organization->type }}</div>
            @endif
            @if ($organization->baseOfOperations)
                <div class="text-zinc-500 dark:text-zinc-400">Base of Operations</div>
                <div class="text-zinc-800 dark:text-zinc-200">{{ $organization->baseOfOperations->display_label }}</div>
            @endif
        </div>
    </x-slot>

    {{-- Two columns: connections + notes | summary --}}
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">

            @php
                $networkConns = $this->connections->map(fn($c) => ['name' => $c['name'], 'label' => $c['label'], 'relation' => $c['relation'], 'route' => $c['route'], 'imageUrl' => $c['model']?->image_path ? asset('storage/' . $c['model']->image_path) : null])->values()->toArray();
            @endphp
            <x-ego-network :center="['name' => $organization->name, 'type' => 'Org', 'imageUrl' => $organization->image_path ? asset('storage/' . $organization->image_path) : null]" :connections="$networkConns" />

            {{-- Notes --}}
            @if ($organization->notes)
                <div class="rounded-xl border border-zinc-200 p-6 dark:border-zinc-700">
                    <flux:heading size="lg" class="mb-3">Notes</flux:heading>
                    <p class="text-sm text-zinc-700 dark:text-zinc-300">{{ $organization->notes }}</p>
                </div>
            @endif
        </div>

        {{-- Right column: Summary --}}
        <div class="space-y-4">
            <div class="overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700">
                <div class="px-6 pt-6 pb-4">
                    <flux:heading size="lg">Summary</flux:heading>
                </div>
                <div class="flex items-center gap-3 px-6 py-2 bg-zinc-200 dark:bg-zinc-800/40">
                    <span class="flex-1 text-sm text-zinc-700 dark:text-zinc-300">Characters</span>
                    <span class="text-sm font-semibold text-zinc-800 dark:text-zinc-200">{{ $organization->characterMemberships()->count() }}</span>
                </div>
                <div class="flex items-center gap-3 px-6 py-2">
                    <span class="flex-1 text-sm text-zinc-700 dark:text-zinc-300">NPCs</span>
                    <span class="text-sm font-semibold text-zinc-800 dark:text-zinc-200">{{ $organization->npcMemberships()->count() }}</span>
                </div>
                <div class="flex items-center gap-3 px-6 py-2 bg-zinc-200 dark:bg-zinc-800/40">
                    <span class="flex-1 text-sm text-zinc-700 dark:text-zinc-300">Organizations</span>
                    <span class="text-sm font-semibold text-zinc-800 dark:text-zinc-200">{{ $organization->orgLinks()->count() + $organization->orgLinkedBy()->count() }}</span>
                </div>
                <div class="pb-2"></div>
            </div>
        </div>
    </div>
</x-entity-show>
