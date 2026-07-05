@props(['id' => 'confirm-delete'])

<div
    x-data="{
        message: 'Are you sure you want to delete this? This cannot be undone.',
        pending: null,
        open(detail) {
            this.message = detail.message ?? 'Are you sure you want to delete this? This cannot be undone.';
            this.pending = detail;
            $flux.modal('{{ $id }}').show();
        },
        confirm() {
            if (this.pending?.action) {
                $wire[this.pending.action](...(this.pending.params ?? []));
            }
            $flux.modal('{{ $id }}').close();
        }
    }"
    x-on:confirm-delete.window="open($event.detail)"
>
    <flux:modal name="{{ $id }}" class="max-w-sm">
        <flux:heading size="lg">Confirm Delete</flux:heading>
        <flux:subheading x-text="message" class="mt-2"></flux:subheading>
        <div class="mt-6 flex justify-end gap-2">
            <flux:modal.close>
                <flux:button variant="ghost">Cancel</flux:button>
            </flux:modal.close>
            <flux:button variant="danger" x-on:click="confirm()">Delete</flux:button>
        </div>
    </flux:modal>
</div>
