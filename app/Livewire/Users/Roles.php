<?php

namespace App\Livewire\Users;

use App\Livewire\Concerns\InteractsWithUi;
use App\Models\Role;
use App\Services\AuditService;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class Roles extends Component
{
    use InteractsWithUi;

    /** [role_id => [permission index => bool]] (indexes avoid dots in Livewire paths) */
    public array $matrix = [];

    public array $newRole = ['key' => '', 'name_fr' => '', 'name_en' => '', 'name_ar' => ''];

    public function mount(): void
    {
        Gate::authorize('users.manage');
        $this->loadMatrix();
    }

    private function loadMatrix(): void
    {
        $this->matrix = [];
        foreach (Role::query()->where('key', '!=', 'admin')->get() as $role) {
            foreach (config('dermovive.permissions') as $i => $perm) {
                $this->matrix[$role->id][$i] = in_array($perm, $role->permissions ?? [], true);
            }
        }
    }

    public function save(): void
    {
        Gate::authorize('users.manage');
        foreach ($this->matrix as $roleId => $perms) {
            $role = Role::query()->where('key', '!=', 'admin')->find($roleId);
            if (! $role) {
                continue;
            }
            $old = $role->permissions;
            $all = config('dermovive.permissions');
            $granted = [];
            foreach ($perms as $i => $on) {
                if ($on && isset($all[$i])) {
                    $granted[] = $all[$i];
                }
            }
            $role->update(['permissions' => $granted]);
            AuditService::log('role.permissions_updated', $role, ['permissions' => $old], ['permissions' => $role->permissions]);
        }
        $this->notify(__('Permissions saved.'));
    }

    public function addRole(): void
    {
        Gate::authorize('users.manage');
        $data = $this->validate([
            'newRole.key' => 'required|alpha_dash|max:50|unique:roles,key',
            'newRole.name_fr' => 'required|string|max:100',
            'newRole.name_en' => 'required|string|max:100',
            'newRole.name_ar' => 'required|string|max:100',
        ])['newRole'];
        Role::query()->create($data + ['permissions' => []]);
        $this->newRole = ['key' => '', 'name_fr' => '', 'name_en' => '', 'name_ar' => ''];
        $this->loadMatrix();
        $this->notify(__('Role created.'));
    }

    public function render()
    {
        return view('livewire.users.roles', [
            'roles' => Role::query()->where('key', '!=', 'admin')->get(),
            'permissions' => config('dermovive.permissions'),
        ])->title(__('Roles and permissions'));
    }
}
