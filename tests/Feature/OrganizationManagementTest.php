<?php

use App\Enums\HeadquartersType;
use App\Enums\OrganizationRelationshipType;
use App\Livewire\Npcs\Edit as EditNpc;
use App\Livewire\Organizations\Create as CreateOrganization;
use App\Livewire\Organizations\Edit as EditOrganization;
use App\Livewire\Organizations\Index as ListOrganizations;
use App\Livewire\Pcs\Edit as EditCharacter;
use App\Models\Character;
use App\Models\CharacterOrganization;
use App\Models\Npc;
use App\Models\Organization;
use App\Models\OrganizationBase;
use App\Models\Planet;
use App\Models\User;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    $this->user = User::factory()->create();
    actingAs($this->user);
});

describe('organization list', function () {
    it('shows all organizations', function () {
        Organization::factory()->create(['name' => 'Zhodani Consulate']);

        Livewire::test(ListOrganizations::class)->assertSee('Zhodani Consulate');
    });
});

describe('organization creation', function () {
    it('can create an organization', function () {
        Livewire::test(CreateOrganization::class)
            ->set('name', 'Imperial Navy')
            ->set('type', 'Military')
            ->call('save')
            ->assertHasNoErrors();

        expect(Organization::where('name', 'Imperial Navy')->exists())->toBeTrue();
    });
});

describe('organization editing', function () {
    it('can edit an organization', function () {
        $org = Organization::factory()->create();

        Livewire::test(EditOrganization::class, ['organization' => $org])
            ->set('name', 'Updated Name')
            ->set('type', 'Criminal')
            ->call('save')
            ->assertHasNoErrors();

        expect($org->fresh()->name)->toBe('Updated Name');
    });
});

describe('character organizations (from character)', function () {
    it('can connect a character to an organization', function () {
        $character = Character::factory()->for($this->user)->create();
        $org = Organization::factory()->create();

        Livewire::test(EditCharacter::class, ['character' => $character])
            ->set('connectionModalType', 'org')
            ->set('connectionModalOrgId', $org->id)
            ->set('connectionModalOrgRelType', OrganizationRelationshipType::Member->value)
            ->call('saveConnection')
            ->assertHasNoErrors();

        expect($character->organizations()->where('organization_id', $org->id)->exists())->toBeTrue();
    });

    it('can edit a character organization connection', function () {
        $character = Character::factory()->for($this->user)->create();
        $org = Organization::factory()->create();
        $membership = CharacterOrganization::create([
            'character_id' => $character->id,
            'organization_id' => $org->id,
            'relationship_type' => OrganizationRelationshipType::Member,
        ]);

        Livewire::test(EditCharacter::class, ['character' => $character])
            ->set('connectionModalType', 'org')
            ->set('editingConnectionId', $membership->id)
            ->set('connectionModalOrgId', $org->id)
            ->set('connectionModalOrgRelType', OrganizationRelationshipType::FormerMember->value)
            ->call('saveConnection')
            ->assertHasNoErrors();

        expect($membership->fresh()->relationship_type)->toBe(OrganizationRelationshipType::FormerMember);
    });

    it('can delete a character organization connection', function () {
        $character = Character::factory()->for($this->user)->create();
        $org = Organization::factory()->create();
        $membership = CharacterOrganization::create([
            'character_id' => $character->id,
            'organization_id' => $org->id,
            'relationship_type' => OrganizationRelationshipType::Enemy,
        ]);

        Livewire::test(EditCharacter::class, ['character' => $character])
            ->call('deleteConnection', $membership->id, 'org')
            ->assertHasNoErrors();

        expect(CharacterOrganization::find($membership->id))->toBeNull();
    });
});

describe('NPC organizations (from NPC)', function () {
    it('can connect an NPC to an organization', function () {
        $npc = Npc::factory()->create();
        $org = Organization::factory()->create();

        Livewire::test(EditNpc::class, ['npc' => $npc])
            ->set('connectionModalType', 'org')
            ->set('connectionModalOrgId', $org->id)
            ->set('connectionModalOrgRelType', OrganizationRelationshipType::Patron->value)
            ->call('saveConnection')
            ->assertHasNoErrors();

        expect($npc->organizations()->where('organization_id', $org->id)->exists())->toBeTrue();
    });
});

describe('organization members (from organization)', function () {
    it('can add a character member from the organization side', function () {
        $org = Organization::factory()->create();
        $character = Character::factory()->for($this->user)->create();

        Livewire::test(EditOrganization::class, ['organization' => $org])
            ->set('connectionModalType', 'character')
            ->set('connectionModalCharacterId', $character->id)
            ->set('connectionModalCharacterRelType', OrganizationRelationshipType::Ally->value)
            ->call('saveConnection')
            ->assertHasNoErrors();

        expect($org->characterMemberships()->where('character_id', $character->id)->exists())->toBeTrue();
    });

    it('can add an NPC member from the organization side', function () {
        $org = Organization::factory()->create();
        $npc = Npc::factory()->create();

        Livewire::test(EditOrganization::class, ['organization' => $org])
            ->set('connectionModalType', 'npc')
            ->set('connectionModalNpcId', $npc->id)
            ->set('connectionModalNpcRelType', OrganizationRelationshipType::Contact->value)
            ->call('saveConnection')
            ->assertHasNoErrors();

        expect($org->npcMemberships()->where('npc_id', $npc->id)->exists())->toBeTrue();
    });
});

describe('organization bases', function () {
    it('can add a plain base of operations', function () {
        $org = Organization::factory()->create();
        $planet = Planet::factory()->create();

        Livewire::test(EditOrganization::class, ['organization' => $org])
            ->set('baseModalPlanetId', $planet->id)
            ->call('saveBase')
            ->assertHasNoErrors();

        $base = $org->bases()->first();
        expect($base)->not->toBeNull()
            ->and($base->planet_id)->toBe($planet->id)
            ->and($base->is_headquarters)->toBeFalse()
            ->and($base->headquarters_type)->toBeNull();
    });

    it('can add a headquarters base with a type', function () {
        $org = Organization::factory()->create();
        $planet = Planet::factory()->create();

        Livewire::test(EditOrganization::class, ['organization' => $org])
            ->set('baseModalPlanetId', $planet->id)
            ->set('baseModalIsHeadquarters', true)
            ->set('baseModalHeadquartersType', HeadquartersType::Sector->value)
            ->call('saveBase')
            ->assertHasNoErrors();

        $base = $org->bases()->first();
        expect($base->is_headquarters)->toBeTrue()
            ->and($base->headquarters_type)->toBe(HeadquartersType::Sector);
    });

    it('allows an organization to have multiple bases', function () {
        $org = Organization::factory()->create();
        $planetA = Planet::factory()->create();
        $planetB = Planet::factory()->create();

        Livewire::test(EditOrganization::class, ['organization' => $org])
            ->set('baseModalPlanetId', $planetA->id)
            ->call('saveBase')
            ->set('baseModalPlanetId', $planetB->id)
            ->call('saveBase');

        expect($org->bases()->count())->toBe(2);
    });

    it('can edit an existing base', function () {
        $org = Organization::factory()->create();
        $base = OrganizationBase::factory()->for($org)->create();
        $newPlanet = Planet::factory()->create();

        Livewire::test(EditOrganization::class, ['organization' => $org])
            ->call('openBaseModal', $base->id)
            ->set('baseModalPlanetId', $newPlanet->id)
            ->set('baseModalIsHeadquarters', true)
            ->set('baseModalHeadquartersType', HeadquartersType::Main->value)
            ->call('saveBase')
            ->assertHasNoErrors();

        expect($base->fresh()->planet_id)->toBe($newPlanet->id)
            ->and($base->fresh()->is_headquarters)->toBeTrue()
            ->and($base->fresh()->headquarters_type)->toBe(HeadquartersType::Main);
    });

    it('can delete a base', function () {
        $org = Organization::factory()->create();
        $base = OrganizationBase::factory()->for($org)->create();

        Livewire::test(EditOrganization::class, ['organization' => $org])
            ->call('deleteBase', $base->id);

        expect(OrganizationBase::find($base->id))->toBeNull();
    });

    it('requires a planet to save a base', function () {
        $org = Organization::factory()->create();

        Livewire::test(EditOrganization::class, ['organization' => $org])
            ->call('saveBase')
            ->assertHasErrors('baseModalPlanetId');
    });

    it('rejects a second base on the same planet for the same organization', function () {
        $org = Organization::factory()->create();
        $planet = Planet::factory()->create();
        OrganizationBase::factory()->for($org)->for($planet)->create();

        Livewire::test(EditOrganization::class, ['organization' => $org])
            ->set('baseModalPlanetId', $planet->id)
            ->call('saveBase')
            ->assertHasErrors('baseModalPlanetId');

        expect($org->bases()->count())->toBe(1);
    });

    it('allows two different organizations to each have a base on the same planet', function () {
        $planet = Planet::factory()->create();
        $orgA = Organization::factory()->create();
        $orgB = Organization::factory()->create();
        OrganizationBase::factory()->for($orgA)->for($planet)->create();

        Livewire::test(EditOrganization::class, ['organization' => $orgB])
            ->set('baseModalPlanetId', $planet->id)
            ->call('saveBase')
            ->assertHasNoErrors();

        expect($orgB->bases()->count())->toBe(1);
    });

    it('allows editing a base without triggering the uniqueness error against itself', function () {
        $org = Organization::factory()->create();
        $planet = Planet::factory()->create();
        $base = OrganizationBase::factory()->for($org)->for($planet)->create();

        Livewire::test(EditOrganization::class, ['organization' => $org])
            ->call('openBaseModal', $base->id)
            ->set('baseModalIsHeadquarters', true)
            ->set('baseModalHeadquartersType', HeadquartersType::Main->value)
            ->call('saveBase')
            ->assertHasNoErrors();

        expect($base->fresh()->is_headquarters)->toBeTrue();
    });

    it('excludes a planet from the add-base selector once a base has been added there, without a page refresh', function () {
        $org = Organization::factory()->create();
        $planetA = Planet::factory()->create();
        $planetB = Planet::factory()->create();

        $component = Livewire::test(EditOrganization::class, ['organization' => $org])
            ->call('openBaseModal')
            ->set('baseModalPlanetId', $planetA->id)
            ->call('saveBase')
            ->call('openBaseModal');

        $component->assertDontSee('value="'.$planetA->id.'"', false)
            ->assertSee('value="'.$planetB->id.'"', false);
    });

    it('re-adds a planet to the add-base selector once its base is deleted, without a page refresh', function () {
        $org = Organization::factory()->create();
        $planet = Planet::factory()->create();
        $base = OrganizationBase::factory()->for($org)->for($planet)->create();

        $component = Livewire::test(EditOrganization::class, ['organization' => $org])
            ->call('deleteBase', $base->id)
            ->call('openBaseModal');

        $component->assertSee('value="'.$planet->id.'"', false);
    });
});
