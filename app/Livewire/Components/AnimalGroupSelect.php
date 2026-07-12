<?php

namespace App\Livewire\Components;

use App\Models\AnimalGroup;
use Flux\Flux;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Modelable;
use Livewire\Component;

class AnimalGroupSelect extends Component
{
    #[Modelable]
    public ?int $value = null;

    public string $selected = '';

    public bool $modalOpen = false;

    public string $newGroupName = '';

    public bool $renameModalOpen = false;

    public string $renameGroupName = '';

    /** @return array<int, string> */
    #[Computed]
    public function groups(): array
    {
        return AnimalGroup::orderBy('name')->pluck('name', 'id')->all();
    }

    public function mount(): void
    {
        $this->selected = $this->value ? (string) $this->value : '';
    }

    public function updatedSelected(string $val): void
    {
        if ($val === 'new') {
            $this->selected = $this->value ? (string) $this->value : '';
            $this->newGroupName = '';
            $this->modalOpen = true;
        } else {
            $this->value = $val !== '' ? (int) $val : null;
        }
    }

    public function createGroup(): void
    {
        $this->validate([
            'newGroupName' => 'required|string|max:255',
        ], [
            'newGroupName.required' => 'Please name the group.',
        ]);

        $group = AnimalGroup::create(['name' => $this->newGroupName]);

        unset($this->groups);
        $this->value = $group->id;
        $this->selected = (string) $group->id;
        $this->modalOpen = false;
        Flux::toast('Group added.');
    }

    public function openRenameModal(): void
    {
        if (! $this->value) {
            return;
        }

        $this->renameGroupName = AnimalGroup::findOrFail($this->value)->name;
        $this->renameModalOpen = true;
    }

    public function renameGroup(): void
    {
        $this->validate([
            'renameGroupName' => 'required|string|max:255',
        ], [
            'renameGroupName.required' => 'Please name the group.',
        ]);

        AnimalGroup::findOrFail($this->value)->update(['name' => $this->renameGroupName]);

        unset($this->groups);
        $this->renameModalOpen = false;
        Flux::toast('Group renamed.');
    }

    public function render(): View
    {
        return view('livewire.components.animal-group-select');
    }
}
