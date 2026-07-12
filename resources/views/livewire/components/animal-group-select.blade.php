<div class="flex items-center gap-2">
    <div class="flex-1">
        <flux:select wire:model.live="selected" placeholder="Select group...">
            <option value="">— none —</option>
            <option value="new">+ Create group...</option>
            @foreach($this->groups as $id => $name)
                <option value="{{ $id }}">{{ $name }}</option>
            @endforeach
        </flux:select>
    </div>

    @if ($value)
        <flux:button size="sm" icon="pencil" variant="ghost" wire:click="openRenameModal" />
    @endif

    <flux:modal wire:model="modalOpen" class="md:w-96">
        <flux:heading>Create Group</flux:heading>
        <div class="mt-4 space-y-4">
            <flux:field>
                <flux:label>Group Name @if(blank($newGroupName))<flux:badge color="red" size="sm">Required</flux:badge>@endif</flux:label>
                <flux:input wire:model="newGroupName" placeholder="e.g. Bees, Bears" autofocus />
                <flux:error name="newGroupName" />
            </flux:field>
        </div>
        <div class="mt-6 flex justify-end gap-2">
            <flux:modal.close><flux:button variant="ghost">Cancel</flux:button></flux:modal.close>
            <flux:button wire:click="createGroup" variant="primary">Create Group</flux:button>
        </div>
    </flux:modal>

    <flux:modal wire:model="renameModalOpen" class="md:w-96">
        <flux:heading>Rename Group</flux:heading>
        <div class="mt-4 space-y-4">
            <flux:field>
                <flux:label>Group Name @if(blank($renameGroupName))<flux:badge color="red" size="sm">Required</flux:badge>@endif</flux:label>
                <flux:input wire:model="renameGroupName" placeholder="e.g. Bees, Bears" autofocus />
                <flux:error name="renameGroupName" />
            </flux:field>
        </div>
        <div class="mt-6 flex justify-end gap-2">
            <flux:modal.close><flux:button variant="ghost">Cancel</flux:button></flux:modal.close>
            <flux:button wire:click="renameGroup" variant="primary">Save</flux:button>
        </div>
    </flux:modal>
</div>
