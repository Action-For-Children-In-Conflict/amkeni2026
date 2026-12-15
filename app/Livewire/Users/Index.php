<?php

namespace App\Livewire\Users;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    /**
     * @var array<int, string>
     */
    public array $roleUpdates = [];

    public function mount(): void
    {
        $this->authorize('manage-users');
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updateRole(int $userId): void
    {
        $this->authorize('manage-users');

        $this->validate([
            "roleUpdates.{$userId}" => ['required', Rule::enum(UserRole::class)],
        ]);

        $role = UserRole::from($this->roleUpdates[$userId]);

        DB::transaction(function () use ($userId, $role): void {
            $superAdmins = User::query()
                ->where('role', UserRole::SuperAdmin->value)
                ->lockForUpdate()
                ->get(['id']);

            $user = User::query()->lockForUpdate()->findOrFail($userId);

            if ($user->id === auth()->id()) {
                throw ValidationException::withMessages([
                    "roleUpdates.{$userId}" => __('You cannot change your own role.'),
                ]);
            }

            if ($user->role === UserRole::SuperAdmin
                && $role !== UserRole::SuperAdmin
                && $superAdmins->count() <= 1) {
                throw ValidationException::withMessages([
                    "roleUpdates.{$userId}" => __('At least one super admin must remain.'),
                ]);
            }

            $user->role = $role;
            $user->save();
        });

        $this->roleUpdates[$userId] = $role->value;
        session()->flash('status', __('User role updated.'));
    }

    public function render()
    {
        $search = trim($this->search);

        return view('livewire.users.index', [
            'users' => User::query()
                ->when($search !== '', function (Builder $query) use ($search): void {
                    $query->where(function (Builder $query) use ($search): void {
                        $query->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
                })
                ->orderBy('name')
                ->paginate(15),
            'roles' => UserRole::cases(),
        ]);
    }
}
