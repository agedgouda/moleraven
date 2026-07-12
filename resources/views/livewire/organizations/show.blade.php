<x-entity-show
    :name="$organization->name"
    :image-path="$organization->image_path"
    :image-alt="$organization->name"
    header-label="Organization Dossier"
    :edit-route="auth()->check() ? route('organizations.edit', $organization) : null"
>
    <x-slot name="identity">
        <div class="grid grid-cols-2 gap-x-6 gap-y-2 text-sm">
            @if ($organization->type)
                <div class="text-zinc-500 dark:text-zinc-400">Type</div>
                <div class="text-zinc-800 dark:text-zinc-200">{{ $organization->type }}</div>
            @endif
            @if ($organization->bases->isNotEmpty())
                <div class="text-zinc-500 dark:text-zinc-400">Bases of Operations</div>
                <div class="text-zinc-800 dark:text-zinc-200">
                    @foreach ($organization->bases as $base)
                        <div>
                            {{ $base->planet->display_label }}
                            @if ($base->is_headquarters)
                                <flux:badge size="sm" color="{{ $base->headquarters_type->color() }}">{{ $base->headquarters_type->label() }} HQ</flux:badge>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </x-slot>

    {{-- Two columns: connections + notes | summary --}}
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">

            <x-ego-network
                :center="['name' => $organization->name, 'type' => 'Org', 'imageUrl' => $organization->image_path ? asset('storage/' . $organization->image_path) : null]"
                :connections="$this->networkConnections"
                title="Connections"
            />

            <x-editable-notes
                :content="$organization->notes"
                :can-edit="auth()->check()"
                placeholder="Purpose, history, known operations..."
            />
        </div>

        {{-- Right column: Summary --}}
        <div class="space-y-4">
            <div class="overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700">
                <div class="border-b border-zinc-200 bg-zinc-50 px-4 py-2 dark:border-zinc-700 dark:bg-zinc-900">
                    <span class="font-mono text-xs font-semibold uppercase tracking-widest text-zinc-500">Summary</span>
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
