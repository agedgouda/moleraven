<div>
    <flux:select wire:model.live="selected" placeholder="Select group...">
        <option value="">— none —</option>
        <option value="new">+ Create group...</option>
        @foreach($this->groups as $id => $name)
            <option value="{{ $id }}">{{ $name }}</option>
        @endforeach
    </flux:select>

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
</div>
