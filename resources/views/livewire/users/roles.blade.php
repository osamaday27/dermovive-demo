<div class="space-y-4">
    <div class="flex items-center gap-2">
        <a href="{{ route('users.index') }}" class="tab">{{ __('Users') }}</a>
        <a href="{{ route('roles.index') }}" class="tab active">{{ __('Roles and permissions') }}</a>
        <button type="button" wire:click="save" class="btn btn-primary ms-auto">{{ __('Save permissions') }}</button>
    </div>
    <p class="text-sm text-muted">{{ __('The Administrator role always has full access. Permissions are enforced on every server action, not only by hiding menus.') }}</p>
    <div class="card overflow-x-auto">
        <table class="table">
            <thead><tr><th>{{ __('Permission') }}</th>@foreach ($roles as $r)<th class="text-center">{{ $r->label }}</th>@endforeach</tr></thead>
            <tbody>
            @foreach ($permissions as $pi => $perm)
                <tr>
                    <td>{{ __('labels.permission.'.$perm) }} <span class="text-xs text-muted num">{{ $perm }}</span></td>
                    @foreach ($roles as $r)
                        <td class="text-center"><input type="checkbox" wire:model="matrix.{{ $r->id }}.{{ $pi }}"></td>
                    @endforeach
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="card">
        <div class="card-header"><h3 class="card-title">{{ __('New role') }}</h3></div>
        <div class="card-body grid grid-cols-1 md:grid-cols-5 gap-3 items-end">
            <x-field :label="__('Key')" error="newRole.key"><input type="text" wire:model="newRole.key" class="input num" dir="ltr"></x-field>
            <x-field :label="__('Name (FR)')" error="newRole.name_fr"><input type="text" wire:model="newRole.name_fr" class="input"></x-field>
            <x-field :label="__('Name (EN)')" error="newRole.name_en"><input type="text" wire:model="newRole.name_en" class="input"></x-field>
            <x-field :label="__('Name (AR)')" error="newRole.name_ar"><input type="text" wire:model="newRole.name_ar" class="input" dir="rtl"></x-field>
            <button type="button" wire:click="addRole" class="btn btn-secondary">{{ __('Add role') }}</button>
        </div>
    </div>
</div>
