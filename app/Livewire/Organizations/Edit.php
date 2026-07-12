<?php

namespace App\Livewire\Organizations;

use App\Enums\HeadquartersType;
use App\Enums\NpcRelationshipType;
use App\Enums\OrganizationRelationshipType;
use App\Enums\OrgOrgRelationshipType;
use App\Livewire\Concerns\HasConnectionFilters;
use App\Models\Character;
use App\Models\CharacterOrganization;
use App\Models\Npc;
use App\Models\NpcOrganization;
use App\Models\Organization;
use App\Models\OrganizationBase;
use App\Models\OrganizationOrganization;
use Flux\Flux;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app', ['title' => 'Edit Organization'])]
#[Title('Edit Organization')]
class Edit extends Component
{
    use HasConnectionFilters;

    private const TYPES = [
        'Corporation', 'Government', 'Military', 'Criminal', 'Religious',
        'Scout Service', 'Mercenary', 'Trade Guild', 'Noble House', 'Other',
    ];

    public Organization $organization;

    public string $name = '';

    public ?string $type = '';

    public ?string $notes = '';

    // Base modal state
    public ?int $editingBaseId = null;

    public int $baseModalInstance = 0;

    public ?int $baseModalPlanetId = null;

    public bool $baseModalIsHeadquarters = false;

    public string $baseModalHeadquartersType = 'main';

    // Connection modal state
    public string $connectionModalType = 'character';

    public ?int $editingConnectionId = null;

    public ?int $connectionModalCharacterId = null;

    public string $connectionModalCharacterRelType = 'member';

    public ?int $connectionModalNpcId = null;

    public string $connectionModalNpcRelType = 'member';

    public ?int $connectionModalOrgId = null;

    public string $connectionModalOrgRelType = 'enemy';

    public string $connectionModalNotes = '';

    public function mount(Organization $organization): void
    {
        $this->organization = $organization;
        $this->name = $organization->name;
        $this->type = $organization->type ?? '';
        $this->notes = $organization->notes ?? '';
    }

    public function save(): void
    {
        $this->validate([
            'name' => 'required|string|max:255',
            'type' => 'nullable|string|max:255',
        ]);

        $this->organization->update([
            'name' => $this->name,
            'type' => $this->type ?: null,
            'notes' => $this->notes ?: null,
        ]);

        Flux::toast('Organization saved.');
    }

    // ---- Bases ----

    /** @return Collection<int, OrganizationBase> */
    #[Computed]
    public function bases(): Collection
    {
        return $this->organization->bases()->with('planet')->get();
    }

    /** @return array<int> */
    #[Computed]
    public function usedBasePlanetIds(): array
    {
        return $this->organization->bases()
            ->when($this->editingBaseId, fn ($q) => $q->where('id', '!=', $this->editingBaseId))
            ->pluck('planet_id')
            ->all();
    }

    public function openBaseModal(?int $id = null): void
    {
        $this->baseModalInstance++;

        if ($id) {
            $base = OrganizationBase::findOrFail($id);
            $this->editingBaseId = $id;
            $this->baseModalPlanetId = $base->planet_id;
            $this->baseModalIsHeadquarters = $base->is_headquarters;
            $this->baseModalHeadquartersType = $base->headquarters_type === null ? 'main' : $base->headquarters_type->value;
        } else {
            $this->editingBaseId = null;
            $this->baseModalPlanetId = null;
            $this->baseModalIsHeadquarters = false;
            $this->baseModalHeadquartersType = 'main';
        }

        $this->modal('base-modal')->show();
    }

    public function saveBase(): void
    {
        $this->validate([
            'baseModalPlanetId' => [
                'required',
                'integer',
                'exists:planets,id',
                Rule::unique('organization_bases', 'planet_id')
                    ->where('organization_id', $this->organization->id)
                    ->ignore($this->editingBaseId),
            ],
        ], [
            'baseModalPlanetId.required' => 'You must select a planet.',
            'baseModalPlanetId.unique' => 'This organization already has a base on that planet.',
        ]);

        $data = [
            'planet_id' => $this->baseModalPlanetId,
            'is_headquarters' => $this->baseModalIsHeadquarters,
            'headquarters_type' => $this->baseModalIsHeadquarters ? $this->baseModalHeadquartersType : null,
        ];

        if ($this->editingBaseId) {
            OrganizationBase::findOrFail($this->editingBaseId)->update($data);
        } else {
            $this->organization->bases()->create($data);
        }

        unset($this->bases);
        $this->modal('base-modal')->close();
        Flux::toast('Base saved.');
    }

    public function deleteBase(int $id): void
    {
        OrganizationBase::findOrFail($id)->delete();
        unset($this->bases);
    }

    // ---- Connections ----

    /** @return Collection<int, CharacterOrganization> */
    #[Computed]
    public function characterConnections(): Collection
    {
        return $this->organization->characterMemberships()->with('character')->get();
    }

    /** @return Collection<int, NpcOrganization> */
    #[Computed]
    public function npcConnections(): Collection
    {
        return $this->organization->npcMemberships()->with('npc')->get();
    }

    #[Computed]
    public function orgConnections(): Collection
    {
        $outgoing = $this->organization->orgLinks()->with('relatedOrganization')->get()
            ->map(fn (OrganizationOrganization $link) => ['id' => $link->id, 'direction' => 'out', 'org' => $link->relatedOrganization, 'relationship_type' => $link->relationship_type, 'notes' => $link->notes]);

        $incoming = $this->organization->orgLinkedBy()->with('organization')->get()
            ->map(fn (OrganizationOrganization $link) => ['id' => $link->id, 'direction' => 'in', 'org' => $link->organization, 'relationship_type' => $link->relationship_type, 'notes' => $link->notes]);

        return $outgoing->concat($incoming)->sortBy(fn ($item) => $item['org']->name)->values();
    }

    #[Computed]
    public function allConnections(): Collection
    {
        $characters = $this->characterConnections->map(fn (CharacterOrganization $c) => $this->makeConnection(
            $c->id, 'character', $c->character->name, 'PC',
            route('pcs.edit', $c->character), $c->relationship_type, $c->notes, $c->character,
        ));

        $npcs = $this->npcConnections->map(fn (NpcOrganization $c) => $this->makeConnection(
            $c->id, 'npc', $c->npc->name, 'NPC',
            route('npcs.edit', $c->npc), $c->relationship_type, $c->notes, $c->npc,
        ));

        $orgs = $this->orgConnections->map(fn (array $c) => $this->makeConnection(
            $c['id'], 'org', $c['org']->name, 'Organization',
            route('organizations.edit', $c['org']), $c['relationship_type'], $c['notes'], $c['org'],
        ));

        return $this->applyConnectionFilters($characters->concat($npcs)->concat($orgs));
    }

    public function openConnectionModal(?int $id = null, string $type = 'character'): void
    {
        $this->connectionModalType = $type;
        $this->editingConnectionId = $id;
        $this->connectionModalNotes = '';

        if ($id && $type === 'character') {
            $conn = CharacterOrganization::findOrFail($id);
            $this->connectionModalCharacterId = $conn->character_id;
            $this->connectionModalCharacterRelType = $conn->relationship_type->value;
            $this->connectionModalNotes = $conn->notes ?? '';
        } elseif ($id && $type === 'npc') {
            $conn = NpcOrganization::findOrFail($id);
            $this->connectionModalNpcId = $conn->npc_id;
            $this->connectionModalNpcRelType = $conn->relationship_type->value;
            $this->connectionModalNotes = $conn->notes ?? '';
        } elseif ($id && $type === 'org') {
            $conn = OrganizationOrganization::findOrFail($id);
            $this->connectionModalOrgId = $conn->related_organization_id;
            $this->connectionModalOrgRelType = $conn->relationship_type->value;
            $this->connectionModalNotes = $conn->notes ?? '';
        } else {
            $this->connectionModalCharacterId = null;
            $this->connectionModalCharacterRelType = 'member';
            $this->connectionModalNpcId = null;
            $this->connectionModalNpcRelType = 'member';
            $this->connectionModalOrgId = null;
            $this->connectionModalOrgRelType = 'enemy';
        }

        $this->modal('org-connection-modal')->show();
    }

    public function saveConnection(): void
    {
        if ($this->connectionModalType === 'character') {
            $this->validate(
                ['connectionModalCharacterId' => 'required|integer|exists:characters,id'],
                ['connectionModalCharacterId.required' => 'You must select a character.'],
            );

            $data = [
                'character_id' => $this->connectionModalCharacterId,
                'relationship_type' => $this->connectionModalCharacterRelType,
                'notes' => $this->connectionModalNotes ?: null,
            ];

            if ($this->editingConnectionId) {
                CharacterOrganization::findOrFail($this->editingConnectionId)->update($data);
            } else {
                $this->organization->characterMemberships()->create($data);
            }

            unset($this->characterConnections, $this->allConnections);
        } elseif ($this->connectionModalType === 'npc') {
            $this->validate(
                ['connectionModalNpcId' => 'required|integer|exists:npcs,id'],
                ['connectionModalNpcId.required' => 'You must select an NPC.'],
            );

            $data = [
                'npc_id' => $this->connectionModalNpcId,
                'relationship_type' => $this->connectionModalNpcRelType,
                'notes' => $this->connectionModalNotes ?: null,
            ];

            if ($this->editingConnectionId) {
                NpcOrganization::findOrFail($this->editingConnectionId)->update($data);
            } else {
                $this->organization->npcMemberships()->create($data);
            }

            unset($this->npcConnections, $this->allConnections);
        } else {
            $this->validate(
                ['connectionModalOrgId' => 'required|integer|exists:organizations,id'],
                ['connectionModalOrgId.required' => 'You must select an organization.'],
            );

            $data = [
                'related_organization_id' => $this->connectionModalOrgId,
                'relationship_type' => $this->connectionModalOrgRelType,
                'notes' => $this->connectionModalNotes ?: null,
            ];

            if ($this->editingConnectionId) {
                OrganizationOrganization::findOrFail($this->editingConnectionId)->update($data);
            } else {
                $this->organization->orgLinks()->create($data);
            }

            unset($this->orgConnections, $this->allConnections);
        }

        $this->modal('org-connection-modal')->close();
        Flux::toast('Connection saved.');
    }

    public function deleteConnection(int $id, string $type): void
    {
        if ($type === 'character') {
            CharacterOrganization::findOrFail($id)->delete();
            unset($this->characterConnections, $this->allConnections);
        } elseif ($type === 'npc') {
            NpcOrganization::findOrFail($id)->delete();
            unset($this->npcConnections, $this->allConnections);
        } else {
            OrganizationOrganization::findOrFail($id)->delete();
            unset($this->orgConnections, $this->allConnections);
        }
    }

    public function render(): View
    {
        $allCharacters = Character::orderBy('name')->get(['id', 'name']);
        $allNpcs = Npc::orderBy('name')->get(['id', 'name']);
        $allOrgs = Organization::where('id', '!=', $this->organization->id)->orderBy('name')->get(['id', 'name']);

        return view('livewire.organizations.edit', [
            'types' => self::TYPES,
            'headquartersTypes' => HeadquartersType::cases(),
            'orgRelationshipTypes' => OrganizationRelationshipType::cases(),
            'orgOrgRelationshipTypes' => OrgOrgRelationshipType::cases(),
            'npcRelationshipTypes' => NpcRelationshipType::cases(),
            'allCharacters' => $allCharacters,
            'allNpcs' => $allNpcs,
            'allOrgs' => $allOrgs,
        ]);
    }
}
