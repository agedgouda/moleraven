@props(['skills'])

@if ($skills->isNotEmpty())
    <div class="overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700">
        <div class="border-b border-zinc-200 bg-zinc-50 px-4 py-2 dark:border-zinc-700 dark:bg-zinc-900">
            <span class="font-mono text-xs font-semibold uppercase tracking-widest text-zinc-500">Skills</span>
        </div>
        <div class="pb-2">
            @foreach ($skills as $skill)
                <div class="flex items-center justify-between px-6 py-2 {{ $loop->odd ? 'bg-zinc-200 dark:bg-zinc-800/40' : '' }}">
                    <span class="text-sm text-zinc-800 dark:text-zinc-200">{{ $skill->name }}</span>
                    <span class="font-mono text-sm font-semibold text-blue-600 dark:text-blue-400">{{ $skill->level }}</span>
                </div>
            @endforeach
        </div>
    </div>
@endif
