<?php

namespace App\Livewire\Users;

use App\Models\User;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app', ['title' => 'Users'])]
#[Title('Users')]
class Index extends Component
{
    public string $search = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->is_judge, 403);
    }

    public function toggleJudge(int $userId): void
    {
        $user = User::findOrFail($userId);
        $user->update(['is_judge' => ! $user->is_judge]);
    }

    public function render(): View
    {
        $users = User::query()
            ->when($this->search, fn ($q) => $q->where('name', 'like', "%{$this->search}%"))
            ->orderBy('name')
            ->get();

        return view('livewire.users.index', compact('users'));
    }
}
