<?php

use App\Livewire\DiaryEntries\Create as CreateDiaryEntry;
use App\Livewire\Home\Index as HomeIndex;
use App\Livewire\Party\Index as PartyIndex;
use App\Models\Character;
use App\Models\DiaryEntry;
use App\Models\User;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

describe('judge diary entries', function () {
    it('lets a judge create a diary entry with no character', function () {
        $judge = User::factory()->judge()->create();
        actingAs($judge);

        Livewire::test(CreateDiaryEntry::class)
            ->set('entryDate', '1105-002')
            ->set('entry', 'The judge writes a note.')
            ->call('save')
            ->assertHasNoErrors();

        $entry = DiaryEntry::where('entry_date', '1105-002')->first();
        expect($entry)->not->toBeNull()
            ->and($entry->character_id)->toBeNull();
    });

    it('shows the new diary entry button on the party page for judges only', function () {
        $judge = User::factory()->judge()->create();
        $player = User::factory()->create();

        actingAs($judge);
        Livewire::test(PartyIndex::class)->assertSee('New Diary Entry');

        actingAs($player);
        Livewire::test(PartyIndex::class)->assertDontSee('New Diary Entry');
    });

    it('lists characterless diary entries on the party page', function () {
        Character::factory()->create(['status' => 'active']);
        DiaryEntry::factory()->create(['character_id' => null, 'entry' => 'Judge narration entry']);

        actingAs(User::factory()->create());

        Livewire::test(PartyIndex::class)->assertSee('Judge narration entry');
    });

    it('shows a characterless diary entry on the home page', function () {
        DiaryEntry::factory()->create([
            'character_id' => null,
            'entry_date' => '1105-999',
            'entry' => 'Judge narration entry',
        ]);

        Livewire::test(HomeIndex::class)->assertSee('Judge narration entry');
    });

    it('lets a judge edit a characterless diary entry from the home page', function () {
        $judge = User::factory()->judge()->create();
        $entry = DiaryEntry::factory()->create(['character_id' => null, 'entry_date' => '1105-998']);

        actingAs($judge);

        Livewire::test(HomeIndex::class)->assertSee(route('diary.edit', $entry));
    });
});

describe('new diary entry default date', function () {
    it('defaults to 1105-001 when there are no existing entries', function () {
        $character = Character::factory()->create();
        actingAs($character->user);

        Livewire::test(CreateDiaryEntry::class, ['character' => $character])
            ->assertSet('entryDate', '1105-001');
    });

    it('defaults to one past the highest entry date across the whole campaign', function () {
        $characterA = Character::factory()->create();
        $characterB = Character::factory()->create();
        DiaryEntry::factory()->for($characterA)->create(['entry_date' => '1105-010']);
        DiaryEntry::factory()->for($characterB)->create(['entry_date' => '1105-020']);
        DiaryEntry::factory()->create(['character_id' => null, 'entry_date' => '1105-015']);

        actingAs($characterA->user);

        Livewire::test(CreateDiaryEntry::class, ['character' => $characterA])
            ->assertSet('entryDate', '1105-021');
    });
});
