@props([
    'content' => null,
    'canEdit' => false,
    'placeholder' => 'Add notes...',
    'title' => 'Notes',
])

<div class="overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700"
     x-data="{ editing: false }">
    <div class="flex items-center border-b border-zinc-200 bg-zinc-50 px-4 py-2 dark:border-zinc-700 dark:bg-zinc-900">
        <span class="flex-1 font-mono text-xs font-semibold uppercase tracking-widest text-zinc-500">{{ $title }}</span>
        @if ($canEdit)
            <button x-show="!editing" x-on:click="editing = true"
                class="text-xs text-zinc-400 hover:text-zinc-600 dark:hover:text-zinc-300">Edit</button>
            <div x-show="editing" class="flex gap-2">
                <flux:button size="xs" variant="primary" wire:click="saveNotes" x-on:click="editing = false">Save</flux:button>
                <flux:button size="xs" variant="ghost" x-on:click="editing = false; $wire.set('notes', '{{ addslashes($content ?? '') }}')">Cancel</flux:button>
            </div>
        @endif
    </div>
    <div x-show="!editing" class="min-h-16 whitespace-pre-wrap px-6 py-4 text-sm leading-relaxed text-zinc-700 dark:text-zinc-300">{{ $content ?: '' }}<span x-show="{{ json_encode(!$content) }}" class="italic text-zinc-400">No notes recorded.</span></div>
    <div x-show="editing" class="p-4">
        <flux:textarea wire:model="notes" rows="6" :placeholder="$placeholder" />
    </div>
</div>
