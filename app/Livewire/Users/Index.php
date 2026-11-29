<?php

namespace App\Livewire\Users;

use App\Livewire\Concerns\InteractsWithUi;
use App\Models\LoginHistory;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use InteractsWithUi, WithPagination;

    public bool $showForm = false;

    public ?int $editingId = null;

    public array $form = [];

    public ?int $historyUser = null;

    public function mount(): void
    {
        Gate::authorize('users.manage');
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->form = ['name' => '', 'username' => '', 'email' => '', 'role_id' => Role::query()->where('key', 'salesperson')->value('id'),
            'locale' => 'fr', 'is_active' => true, 'password' => '', 'password_confirmation' => ''];
    }

    public function create(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $u = User::query()->findOrFail($id);
        $this->resetForm();
        $this->editingId = $u->id;
        $this->form = array_merge($this->form, $u->only(['name', 'username', 'email', 'role_id', 'locale', 'is_active']));
        $this->showForm = true;
    }

    public function save(): void
    {
        Gate::authorize('users.manage');
        $rules = [
            'form.name' => 'required|string|max:255',
            'form.username' => ['required', 'string', 'max:60', 'alpha_dash', Rule::unique('users', 'username')->ignore($this->editingId)],
            'form.email' => ['nullable', 'email', Rule::unique('users', 'email')->ignore($this->editingId)],
            'form.role_id' => 'required|exists:roles,id',
            'form.locale' => 'required|in:ar,fr,en',
            'form.is_active' => 'boolean',
            'form.password' => $this->editingId ? ['nullable', 'confirmed', Password::min(8)] : ['required', 'confirmed', Password::min(8)],
        ];
        $data = $this->validate($rules)['form'];
        unset($data['password_confirmation']);
        if (($data['password'] ?? '') === '') {
            unset($data['password']);
        }
        $data['email'] = $data['email'] ?: null;

        if ($this->editingId === auth()->id() && (! $data['is_active'] || (int) $data['role_id'] !== (int) auth()->user()->role_id)) {
            $this->notify(__('You cannot deactivate yourself or change your own role.'), 'error');

            return;
        }

        if ($this->editingId) {
            $u = User::query()->findOrFail($this->editingId);
            $u->update($data);
            AuditService::log('user.updated', $u, null, collect($data)->except('password')->all() + ['password_changed' => isset($data['password'])]);
        } else {
            $u = User::query()->create($data);
            AuditService::log('user.created', $u, null, collect($data)->except('password')->all());
        }
        $this->showForm = false;
        $this->notify(__('User saved.'));
    }

    public function render()
    {
        return view('livewire.users.index', [
            'users' => User::query()->with('role')->orderBy('name')->paginate(30),
            'roles' => Role::query()->orderBy('id')->get(),
            'history' => $this->historyUser ? LoginHistory::query()->where('user_id', $this->historyUser)->latest('logged_in_at')->limit(30)->get() : collect(),
        ])->title(__('Users'));
    }
}
