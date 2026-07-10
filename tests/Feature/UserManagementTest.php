<?php

use App\Livewire\Users\Index as ListUsers;
use App\Models\User;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    $this->user = User::factory()->judge()->create();
    actingAs($this->user);
});

describe('access control', function () {
    it('allows judges to view the user list', function () {
        Livewire::test(ListUsers::class)->assertSuccessful();
    });

    it('forbids non-judges from viewing the user list', function () {
        actingAs(User::factory()->create());

        Livewire::test(ListUsers::class)->assertForbidden();
    });
});

describe('user list', function () {
    it('shows all users', function () {
        $other = User::factory()->create(['name' => 'Other User']);

        Livewire::test(ListUsers::class)
            ->assertSee($this->user->name)
            ->assertSee($other->name);
    });
});

describe('judge toggling', function () {
    it('makes a user a judge', function () {
        $other = User::factory()->create(['is_judge' => false]);

        Livewire::test(ListUsers::class)
            ->call('toggleJudge', $other->id);

        expect($other->fresh()->is_judge)->toBeTrue();
    });

    it('revokes judge status from a user', function () {
        $other = User::factory()->judge()->create();

        Livewire::test(ListUsers::class)
            ->call('toggleJudge', $other->id);

        expect($other->fresh()->is_judge)->toBeFalse();
    });
});
