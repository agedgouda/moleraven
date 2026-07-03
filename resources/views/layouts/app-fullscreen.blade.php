<x-layouts::app.sidebar :title="$title ?? null">
    <div class="relative flex-1 overflow-hidden" style="height: 100vh;">
        {{ $slot }}
    </div>
</x-layouts::app.sidebar>
