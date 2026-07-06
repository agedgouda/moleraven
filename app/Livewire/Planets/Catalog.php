<?php

namespace App\Livewire\Planets;

use App\Models\Planet;
use App\Support\TravellerMap;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.public')]
#[Title('Stellar Catalog')]
class Catalog extends Component
{
    #[Url(as: 'q')]
    public string $search = '';

    #[Url]
    public string $sort = 'sector';

    /** @return Collection<int, array{planet: Planet, name: string, uwp: string, sector: string, zone: 'Amber'|'Green'|'Red'}> */
    #[Computed]
    public function planets(): Collection
    {
        return Planet::all()
            ->map(function (Planet $planet) {
                $wd = TravellerMap::getWorldData($planet->sector, $planet->hex) ?? [];

                $name = $planet->name_override ?: ($wd['Name'] ?? ($planet->sector.'/'.$planet->hex));
                $uwp = $planet->uwp_override ?: ($wd['UWP'] ?? '');
                $zone = match ($planet->zone_override ?: ($wd['Zone'] ?? '')) {
                    'R' => 'Red',
                    'A' => 'Amber',
                    default => 'Green',
                };

                return [
                    'planet' => $planet,
                    'name' => $name,
                    'uwp' => $uwp,
                    'sector' => $planet->sector,
                    'zone' => $zone,
                ];
            })
            ->when($this->search, function (Collection $col) {
                $q = strtolower($this->search);

                return $col->filter(
                    fn ($r) => str_contains(strtolower($r['name']), $q)
                        || str_contains(strtolower($r['sector']), $q)
                        || str_contains(strtolower($r['planet']->hex), $q)
                );
            })
            ->sortBy(
                fn ($r) => match ($this->sort) {
                    'name_desc', 'name' => strtolower($r['name']),
                    default => strtolower($r['sector']).'|'.strtolower($r['name']),
                },
                SORT_REGULAR,
                $this->sort === 'name_desc'
            )
            ->values();
    }

    public function render(): View
    {
        return view('livewire.planets.catalog');
    }
}
