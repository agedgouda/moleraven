<?php

use App\Livewire\Animals\Create as CreateAnimal;
use App\Livewire\Animals\Edit as EditAnimal;
use App\Livewire\Animals\Index as IndexAnimals;
use App\Livewire\Animals\Show as ShowAnimal;
use App\Livewire\Components\AnimalGroupSelect;
use App\Models\Animal;
use App\Models\AnimalGroup;
use App\Models\User;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    $this->user = User::factory()->create();
    actingAs($this->user);
});

describe('animal groups', function () {
    it('creates a new group and assigns it from the edit page', function () {
        $animal = Animal::factory()->create();

        Livewire::test(EditAnimal::class, ['animal' => $animal])
            ->assertHasNoErrors();

        $group = AnimalGroup::factory()->create(['name' => 'Bees']);

        Livewire::test(EditAnimal::class, ['animal' => $animal])
            ->set('animalGroupId', $group->id)
            ->call('save')
            ->assertHasNoErrors();

        expect($animal->fresh()->animal_group_id)->toBe($group->id);
    });

    it('lists other members of the same group but not itself', function () {
        $group = AnimalGroup::factory()->create(['name' => 'Bees']);
        $queen = Animal::factory()->create(['name' => 'Queen Bee', 'animal_group_id' => $group->id]);
        Animal::factory()->create(['name' => 'Worker Bee', 'animal_group_id' => $group->id]);
        Animal::factory()->create(['name' => 'Drone Bee', 'animal_group_id' => $group->id]);
        Animal::factory()->create(['name' => 'Grizzly Bear']);

        Livewire::test(EditAnimal::class, ['animal' => $queen])
            ->assertSee('Worker Bee')
            ->assertSee('Drone Bee')
            ->assertDontSee('Grizzly Bear');
    });

    it('shows no group members when the animal has no group', function () {
        $animal = Animal::factory()->create();

        Livewire::test(EditAnimal::class, ['animal' => $animal])
            ->assertSee('Assign this animal to a group');
    });

    it('creates a new animal pre-assigned to a group via the group query param', function () {
        $group = AnimalGroup::factory()->create(['name' => 'Bears']);

        Livewire::test(CreateAnimal::class, ['group' => $group->id])
            ->set('name', 'Polar Bear')
            ->call('save');

        $animal = Animal::where('name', 'Polar Bear')->firstOrFail();
        expect($animal->animal_group_id)->toBe($group->id);
    });

    it('creates a new animal ungrouped when no group is given', function () {
        Livewire::test(CreateAnimal::class)
            ->set('name', 'Lone Wolf')
            ->call('save');

        $animal = Animal::where('name', 'Lone Wolf')->firstOrFail();
        expect($animal->animal_group_id)->toBeNull();
    });

    it('shows group members on the public show page', function () {
        $group = AnimalGroup::factory()->create(['name' => 'Bears']);
        $grizzly = Animal::factory()->create(['name' => 'Grizzly Bear', 'animal_group_id' => $group->id]);
        $polar = Animal::factory()->create(['name' => 'Polar Bear', 'animal_group_id' => $group->id]);

        Livewire::test(ShowAnimal::class, ['animal' => $grizzly])
            ->assertSee('Bears group')
            ->assertSee('Polar Bear');
    });

    it('sorts the animal index by group then by name', function () {
        $bears = AnimalGroup::factory()->create(['name' => 'Bears']);
        $bees = AnimalGroup::factory()->create(['name' => 'Bees']);

        Animal::factory()->create(['name' => 'Polar Bear', 'animal_group_id' => $bears->id]);
        Animal::factory()->create(['name' => 'Grizzly Bear', 'animal_group_id' => $bears->id]);
        Animal::factory()->create(['name' => 'Worker Bee', 'animal_group_id' => $bees->id]);
        Animal::factory()->create(['name' => 'Aardvark']);

        Livewire::test(IndexAnimals::class)
            ->assertSeeInOrder(['Aardvark', 'Grizzly Bear', 'Polar Bear', 'Worker Bee']);
    });

    it('renames a selected group', function () {
        $group = AnimalGroup::factory()->create(['name' => 'Unnamed Group']);

        Livewire::test(AnimalGroupSelect::class, ['value' => $group->id])
            ->call('openRenameModal')
            ->assertSet('renameGroupName', 'Unnamed Group')
            ->set('renameGroupName', 'Bees')
            ->call('renameGroup')
            ->assertHasNoErrors();

        expect($group->fresh()->name)->toBe('Bees');
    });

    it('requires a name to rename a group', function () {
        $group = AnimalGroup::factory()->create(['name' => 'Unnamed Group']);

        Livewire::test(AnimalGroupSelect::class, ['value' => $group->id])
            ->call('openRenameModal')
            ->set('renameGroupName', '')
            ->call('renameGroup')
            ->assertHasErrors('renameGroupName');

        expect($group->fresh()->name)->toBe('Unnamed Group');
    });

    it('does not show a rename button when no group is selected', function () {
        Livewire::test(AnimalGroupSelect::class)
            ->assertDontSee('openRenameModal', false);
    });
});
