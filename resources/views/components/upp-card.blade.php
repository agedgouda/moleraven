@props(['model'])

<div class="overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700">
    <div class="border-b border-zinc-200 bg-zinc-50 px-4 py-2 dark:border-zinc-700 dark:bg-zinc-900">
        <span class="font-mono text-xs font-semibold uppercase tracking-widest text-zinc-500">UPP</span>
    </div>
    @foreach([['strength','Strength'],['dexterity','Dexterity'],['endurance','Endurance'],['intelligence','Intelligence'],['education','Education'],['social_standing','Social Standing']] as [$field, $label])
        @php $val = $model->$field; $dm = \App\Support\Mgt2::dm($val); @endphp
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
