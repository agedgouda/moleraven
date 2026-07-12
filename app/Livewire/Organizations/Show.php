<?php

namespace App\Livewire\Organizations;

use App\Models\Character;
use App\Models\CharacterOrganization;
use App\Models\Npc;
use App\Models\NpcOrganization;
use App\Models\Organization;
use App\Models\OrganizationOrganization;
use App\Support\PlanetImage;
use App\Support\TravellerMap;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.public')]
#[Title('Organization')]
class Show extends Component
{
    public Organization $organization;

    public ?string $notes = null;

    public function mount(): void
    {
        $this->organization->loadMissing('bases.planet');
        $this->notes = $this->organization->notes;
    }

    public function saveNotes(): void
    {
        abort_unless(auth()->check(), 403);
        $this->organization->update(['notes' => $this->notes]);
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

        foreach ($this->organization->bases as $base) {
            $planet = $base->planet;
            $wd = TravellerMap::getWorldData($planet->sector, $planet->hex) ?? [];
            $relation = $base->is_headquarters ? $base->headquarters_type->label().' HQ' : 'Base of operations';
            $result[] = [
                'name' => $planet->name_override ?: ($wd['Name'] ?? ($planet->sector.'/'.$planet->hex)),
                'label' => 'Planet',
                'displayLabel' => $relation,
                'relation' => $relation,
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
        }
        usort($result, fn ($a, $b) => strcmp($a['name'], $b['name']));

        return $result;
    }

    /** @return Collection<int, array{model: Character|Npc|Organization, name: string, label: string, relation: string, notes: string|null, route: string|null}> */
    #[Computed]
    public function connections(): Collection
    {
        $characters = $this->organization->characterMemberships()->with('character')->get()->map(fn (CharacterOrganization $c) => [
            'model' => $c->character,
            'name' => $c->character->name,
            'label' => 'PC',
            'relation' => $c->relationship_type->label(),
            'notes' => $c->notes,
            'route' => route('pcs.show', $c->character),
        ]);

        $npcs = $this->organization->npcMemberships()->with('npc')->get()->map(fn (NpcOrganization $c) => [
            'model' => $c->npc,
            'name' => $c->npc->name,
            'label' => 'NPC',
            'relation' => $c->relationship_type->label(),
            'notes' => $c->notes,
            'route' => route('npcs.show', $c->npc),
        ]);

        $outgoing = $this->organization->orgLinks()->with('relatedOrganization')->get()->map(fn (OrganizationOrganization $c) => [
            'model' => $c->relatedOrganization,
            'name' => $c->relatedOrganization->name,
            'label' => 'Organization',
            'relation' => $c->relationship_type->label(),
            'notes' => $c->notes,
            'route' => route('organizations.show', $c->relatedOrganization),
        ]);

        $incoming = $this->organization->orgLinkedBy()->with('organization')->get()->map(fn (OrganizationOrganization $c) => [
            'model' => $c->organization,
            'name' => $c->organization->name,
            'label' => 'Organization',
            'relation' => $c->relationship_type->label(),
            'notes' => $c->notes,
            'route' => route('organizations.show', $c->organization),
        ]);

        return $characters->concat($npcs)->concat($outgoing)->concat($incoming)->sortBy('name')->values();
    }

    public function render(): View
    {
        return view('livewire.organizations.show');
    }
}
