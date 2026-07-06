<?php

namespace App\Livewire\Npcs;

use App\Models\Character;
use App\Models\CharacterNpc;
use App\Models\Npc;
use App\Models\NpcOrganization;
use App\Models\NpcSkill;
use App\Models\Organization;
use App\Support\Mgt2;
use App\Support\PlanetImage;
use App\Support\TravellerMap;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.public')]
#[Title('NPC')]
class Show extends Component
{
    public Npc $npc;

    public ?string $notes = null;

    public function mount(): void
    {
        $this->notes = $this->npc->notes;
    }

    public function saveNotes(): void
    {
        abort_unless(auth()->check(), 403);
        $this->npc->update(['notes' => $this->notes]);
    }

    /** @return EloquentCollection<int, NpcSkill> */
    #[Computed]
    public function skills(): EloquentCollection
    {
        return $this->npc->skills()->orderBy('name')->get();
    }

    /** @return list<array{name: string, label: string, relation: string, route: string|null, imageUrl: string|null, ringColor: string|null}> */
    #[Computed]
    public function networkConnections(): array
    {
        /** @var list<array{name: string, label: string, relation: string, route: string|null, imageUrl: string|null, ringColor: string|null}> $result */
        $result = $this->connections()->map(fn ($c) => [
            'name' => $c['name'],
            'label' => $c['label'],
            'relation' => $c['relation'],
            'route' => $c['route'],
            'imageUrl' => $c['model']->image_path ? asset('storage/'.$c['model']->image_path) : null,
            'ringColor' => null,
        ])->values()->toArray();

        if ($planet = $this->npc->lastKnownPlanet) {
            $wd = TravellerMap::getWorldData($planet->sector, $planet->hex) ?? [];
            $result[] = [
                'name' => $planet->name_override ?: ($wd['Name'] ?? ($planet->sector.'/'.$planet->hex)),
                'label' => 'Planet',
                'displayLabel' => 'Last known location',
                'relation' => 'Last known location',
                'route' => route('planets.show', $planet),
                'imageUrl' => 'data:image/svg+xml;base64,'.base64_encode(PlanetImage::svg(
                    $planet->uwp_override ?: ($wd['UWP'] ?? null),
                    $planet->sector,
                    $planet->hex,
                )),
                'ringColor' => match ($planet->zone_override ?: ($wd['Zone'] ?? '')) {
                    'R' => '#ef4444',
                    'A' => '#f59e0b',
                    default => null,
                },
            ];
            usort($result, fn ($a, $b) => strcmp($a['name'], $b['name']));
        }

        return $result;
    }

    /** @return Collection<int, array{model: Character|Organization, name: string, label: string, relation: string, notes: string|null, route: string|null}> */
    #[Computed]
    public function connections(): Collection
    {
        $characters = $this->npc->characterConnections()->with('character')->get()->map(fn (CharacterNpc $c) => [
            'model' => $c->character,
            'name' => $c->character->name,
            'label' => 'PC',
            'relation' => $c->relationship_type->label(),
            'notes' => $c->notes,
            'route' => route('pcs.show', $c->character),
        ]);

        $orgs = $this->npc->organizations()->with('organization')->get()->map(fn (NpcOrganization $c) => [
            'model' => $c->organization,
            'name' => $c->organization->name,
            'label' => 'Organization',
            'relation' => $c->relationship_type->label(),
            'notes' => $c->notes,
            'route' => route('organizations.show', $c->organization),
        ]);

        return $characters->concat($orgs)->sortBy('name')->values();
    }

    /** @return array<int, string> */
    #[Computed]
    public function statOptions(): array
    {
        return Mgt2::statOptions();
    }

    public function render(): View
    {
        return view('livewire.npcs.show');
    }
}
