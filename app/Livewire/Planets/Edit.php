<?php

namespace App\Livewire\Planets;

use App\Models\Planet;
use App\Support\TravellerMap;
use Flux\Flux;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app', ['title' => 'Edit Planet'])]
#[Title('Edit Planet')]
class Edit extends Component
{
    public Planet $planet;

    public string $sector = '';

    public string $hex = '';

    public ?string $notes = '';

    // Overrides
    public ?string $nameOverride = null;

    public ?string $uwpOverride = null;

    public ?string $allegianceOverride = null;

    public ?string $zoneOverride = null;

    public ?string $starsOverride = null;

    public ?string $basesOverride = null;

    public ?string $remarksOverride = null;

    public ?string $pbgOverride = null;

    #[Computed]
    public function hexOptions(): array
    {
        if (blank($this->sector)) {
            return [];
        }

        return TravellerMap::worldOptions($this->sector);
    }

    #[Computed]
    public function worldData(): ?array
    {
        return TravellerMap::getWorldData($this->sector, $this->hex);
    }

    public function mount(Planet $planet): void
    {
        $this->planet = $planet;
        $this->sector = $planet->sector;
        $this->hex = $planet->hex;
        $this->notes = $planet->notes;
        $this->nameOverride = $planet->name_override;
        $this->uwpOverride = $planet->uwp_override;
        $this->allegianceOverride = $planet->allegiance_override;
        $this->zoneOverride = $planet->zone_override;
        $this->starsOverride = $planet->stars_override;
        $this->basesOverride = $planet->bases_override;
        $this->remarksOverride = $planet->remarks_override;
        $this->pbgOverride = $planet->pbg_override;
    }

    public function updatedSector(): void
    {
        $this->hex = '';
        unset($this->hexOptions, $this->worldData);
    }

    public function updatedHex(): void
    {
        unset($this->worldData);
    }

    public function save(): void
    {
        $this->validate([
            'sector' => 'required|string',
            'hex' => 'required|string',
            'uwpOverride' => ['nullable', 'regex:/^[A-EX][0-9A-F]{6}-[0-9A-Z]$/i'],
            'zoneOverride' => 'nullable|in:,A,R',
            'pbgOverride' => ['nullable', 'regex:/^[1-9][0-9][0-9]$/'],
        ], [
            'uwpOverride.regex' => 'UWP must match the format A788899-C.',
            'pbgOverride.regex' => 'PBG must be three digits, e.g. 623.',
        ]);

        $this->planet->update([
            'sector' => $this->sector,
            'hex' => $this->hex,
            'notes' => $this->notes ?: null,
            'name_override' => $this->nameOverride ?: null,
            'uwp_override' => $this->uwpOverride ?: null,
            'allegiance_override' => $this->allegianceOverride ?: null,
            'zone_override' => $this->zoneOverride ?: null,
            'stars_override' => $this->starsOverride ?: null,
            'bases_override' => $this->basesOverride ?: null,
            'remarks_override' => $this->remarksOverride ?: null,
            'pbg_override' => $this->pbgOverride ?: null,
        ]);

        Flux::toast('Planet saved.');
    }

    public function render(): View
    {
        return view('livewire.planets.edit', [
            'sectors' => TravellerMap::sectors(),
        ]);
    }
}
