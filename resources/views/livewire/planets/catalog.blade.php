<div class="px-6 py-8 space-y-6">

    <div class="flex gap-3">
        <div class="flex-1">
            <flux:input wire:model.live="search" placeholder="Filter by name, sector, or hex..." icon="magnifying-glass" />
        </div>
        <flux:select wire:model.live="sort" class="w-48">
            <option value="sector">Sort: Sector</option>
            <option value="name">Sort: Name A–Z</option>
            <option value="name_desc">Sort: Name Z–A</option>
        </flux:select>
    </div>

    @if ($this->planets->isEmpty())
        <div class="rounded-xl border border-dashed border-zinc-300 p-10 text-center text-sm text-zinc-500 dark:border-zinc-700">
            No planets match your filter.
        </div>
    @else
        @if ($sort === 'sector')
            @foreach ($this->planets->groupBy('sector') as $sector => $rows)
                <div class="overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700">
                    <div class="border-b border-zinc-200 bg-zinc-50 px-4 py-2 dark:border-zinc-700 dark:bg-zinc-900">
                        <span class="font-mono text-xs font-semibold uppercase tracking-widest text-zinc-500">{{ $sector }}</span>
                    </div>
                    <table class="w-full table-fixed text-sm">
                        <colgroup>
                            <col>
                            <col style="width: 5rem">
                            <col style="width: 9rem">
                            <col style="width: 5rem">
                        </colgroup>
                        <tbody class="divide-y divide-zinc-100 dark:divide-zinc-700">
                            @foreach ($rows as $row)
                                <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/30">
                                    <td class="px-4 py-3">
                                        <a href="{{ route('planets.show', $row['planet']) }}" class="flex items-center gap-2.5 font-medium text-zinc-800 hover:text-blue-600 dark:text-zinc-200 dark:hover:text-blue-400" wire:navigate>
                                            <div class="shrink-0 rounded-full"
                                                 @if ($row['zone'] === 'Red') style="box-shadow: 0 0 0 2px #ef4444;"
                                                 @elseif ($row['zone'] === 'Amber') style="box-shadow: 0 0 0 2px #f59e0b;"
                                                 @endif>
                                                <x-planet-icon :planet="$row['planet']" class="h-7 w-7" />
                                            </div>
                                            {{ $row['name'] }}
                                        </a>
                                    </td>
                                    <td class="px-4 py-3 text-right font-mono text-xs text-zinc-400">{{ $row['planet']->hex }}</td>
                                    <td class="px-4 py-3 text-right font-mono text-sm text-zinc-600 dark:text-zinc-400">{{ $row['uwp'] ?: '—' }}</td>
                                    @if ($row['zone'] !== 'Green')
                                        <td class="px-4 py-3">
                                            <span class="rounded px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-widest {{ $row['zone'] === 'Red' ? 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400' : 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400' }}">
                                                {{ $row['zone'] }}
                                            </span>
                                        </td>
                                    @else
                                        <td class="px-4 py-3"></td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endforeach
        @else
            <div class="overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700">
                <table class="w-full table-fixed text-sm">
                    <colgroup>
                        <col>
                        <col style="width: 10rem">
                        <col style="width: 5rem">
                        <col style="width: 9rem">
                        <col style="width: 5rem">
                    </colgroup>
                    <thead class="bg-zinc-50 dark:bg-zinc-800/50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-zinc-500">Name</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-zinc-500">Sector</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-zinc-500">Hex</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-zinc-500">UWP</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100 dark:divide-zinc-700">
                        @foreach ($this->planets as $row)
                            <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/30">
                                <td class="px-4 py-3">
                                    <a href="{{ route('planets.show', $row['planet']) }}" class="flex items-center gap-2.5 font-medium text-zinc-800 hover:text-blue-600 dark:text-zinc-200 dark:hover:text-blue-400" wire:navigate>
                                        <div class="shrink-0 rounded-full"
                                             @if ($row['zone'] === 'Red') style="box-shadow: 0 0 0 2px #ef4444;"
                                             @elseif ($row['zone'] === 'Amber') style="box-shadow: 0 0 0 2px #f59e0b;"
                                             @endif>
                                            <x-planet-icon :planet="$row['planet']" class="h-7 w-7" />
                                        </div>
                                        {{ $row['name'] }}
                                    </a>
                                </td>
                                <td class="px-4 py-3 text-zinc-500 dark:text-zinc-400">{{ $row['sector'] }}</td>
                                <td class="px-4 py-3 text-right font-mono text-xs text-zinc-400">{{ $row['planet']->hex }}</td>
                                <td class="px-4 py-3 text-right font-mono text-sm text-zinc-600 dark:text-zinc-400">{{ $row['uwp'] ?: '—' }}</td>
                                <td class="px-4 py-3">
                                    @if ($row['zone'] !== 'Green')
                                        <span class="rounded px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-widest {{ $row['zone'] === 'Red' ? 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400' : 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400' }}">
                                            {{ $row['zone'] }}
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    @endif

</div>
