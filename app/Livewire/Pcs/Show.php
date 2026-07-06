<?php

namespace App\Livewire\Pcs;

use App\Models\CareerTerm;
use App\Models\Character;
use App\Models\CharacterNpc;
use App\Models\CharacterOrganization;
use App\Models\DiaryEntry;
use App\Models\InventoryItem;
use App\Models\Npc;
use App\Models\Organization;
use App\Models\Skill;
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
#[Title('PC')]
class Show extends Component
{
    public Character $character;

    public ?string $notes = null;

    public function mount(): void
    {
        $this->notes = $this->character->notes;
    }

    public function saveNotes(): void
    {
        abort_unless(auth()->id() === $this->character->user_id, 403);
        $this->character->update(['notes' => $this->notes]);
    }

    /** @return EloquentCollection<int, Skill> */
    #[Computed]
    public function skills(): EloquentCollection
    {
        return $this->character->skills()->orderBy('name')->get();
    }

    /** @return EloquentCollection<int, CareerTerm> */
    #[Computed]
    public function careerTerms(): EloquentCollection
    {
        return $this->character->careerTerms()->orderBy('term')->get();
    }

    /** @return EloquentCollection<int, InventoryItem> */
    #[Computed]
    public function inventoryItems(): EloquentCollection
    {
        return $this->character->inventoryItems()->orderBy('name')->get();
    }

    /** @return list<array{name: string, label: string, relation: string, route: string, imageUrl: string|null, ringColor: string|null}> */
    #[Computed]
    public function networkConnections(): array
    {
        /** @var list<array{name: string, label: string, relation: string, route: string, imageUrl: string|null, ringColor: string|null}> $result */
        $result = $this->connections()->map(fn ($c) => [
            'name' => $c['name'],
            'label' => $c['label'],
            'relation' => $c['relation'],
            'route' => $c['route'],
            'imageUrl' => $c['model']->image_path ? asset('storage/'.$c['model']->image_path) : null,
            'ringColor' => null,
        ])->values()->toArray();

        if ($planet = $this->character->lastKnownPlanet) {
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

    /** @return Collection<int, array{model: Npc|Organization, name: string, label: string, relation: string, notes: string|null, route: string}> */
    #[Computed]
    public function connections(): Collection
    {
        $npcs = $this->character->characterNpcs()->with('npc')->get()->map(fn (CharacterNpc $c) => [
            'model' => $c->npc,
            'name' => $c->npc->name,
            'label' => 'NPC',
            'relation' => $c->relationship_type->label(),
            'notes' => $c->notes,
            'route' => route('npcs.show', $c->npc),
        ]);

        $orgs = $this->character->organizations()->with('organization')->get()->map(fn (CharacterOrganization $c) => [
            'model' => $c->organization,
            'name' => $c->organization->name,
            'label' => 'Organization',
            'relation' => $c->relationship_type->label(),
            'notes' => $c->notes,
            'route' => route('organizations.show', $c->organization),
        ]);

        return $npcs->concat($orgs)->sortBy('name')->values();
    }

    /** @return array<int, string> */
    #[Computed]
    public function statOptions(): array
    {
        return Mgt2::statOptions();
    }

    public function deleteDiaryEntry(int $id): void
    {
        $entry = DiaryEntry::findOrFail($id);

        abort_unless($entry->character_id === $this->character->id, 403);

        $entry->delete();
    }

    public function render(): View
    {
        return view('livewire.pcs.show');
    }
}
