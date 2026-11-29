<div class="space-y-4">
    <div class="flex items-center gap-2">
        <a href="{{ route('users.index') }}" class="tab active">{{ __('Users') }}</a>
        <a href="{{ route('roles.index') }}" class="tab">{{ __('Roles and permissions') }}</a>
        <button type="button" wire:click="create" class="btn btn-primary ms-auto"><x-icon name="plus" class="w-4 h-4"/>{{ __('New user') }}</button>
    </div>
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-4">
        <div class="card xl:col-span-2 overflow-x-auto">
            <table class="table">
                <thead><tr><th>{{ __('Name') }}</th><th>{{ __('Username') }}</th><th>{{ __('Role') }}</th><th>{{ __('Language') }}</th><th>{{ __('Last login') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
                <tbody>
                @foreach ($users as $u)
                    <tr class="{{ $historyUser === $u->id ? 'selected' : '' }}">
                        <td>{{ $u->name }}<div class="text-xs text-muted">{{ $u->email }}</div></td><td class="num">{{ $u->username }}</td><td>{{ $u->role?->label }}</td>
                        <td class="uppercase text-xs">{{ $u->locale }}</td><td class="num text-xs">{{ $u->last_login_at?->format('d/m/Y H:i') ?? '—' }}</td>
                        <td><span class="{{ $u->is_active ? 'badge-success' : 'badge-danger' }}">{{ $u->is_active ? __('Active') : __('Inactive') }}</span></td>
                        <td class="text-end whitespace-nowrap">
                            <button type="button" wire:click="$set('historyUser', {{ $u->id }})" class="btn btn-ghost btn-sm">{{ __('Login history') }}</button>
                            <button type="button" wire:click="edit({{ $u->id }})" class="btn btn-ghost btn-sm"><x-icon name="pencil" class="w-4 h-4"/></button>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="card">
            <div class="card-header"><h3 class="card-title">{{ __('Login history') }}</h3></div>
            <table class="table">
                <tbody>
                @forelse ($history as $h)
                    <tr><td class="num text-xs">{{ $h->logged_in_at->format('d/m/Y H:i') }}</td><td class="num text-xs">{{ $h->ip }}</td></tr>
                @empty
                    <x-empty colspan="2" :message="__('Select a user.')"/>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    {{ $users->links() }}

    <x-modal show="showForm" :title="$editingId ? __('Edit user') : __('New user')">
        <form wire:submit="save" id="user-form" class="grid grid-cols-2 gap-3">
            <x-field :label="__('Full name')" error="form.name"><input type="text" wire:model="form.name" class="input"></x-field>
            <x-field :label="__('Username')" error="form.username"><input type="text" wire:model="form.username" class="input num" dir="ltr" autocomplete="off"></x-field>
            <x-field :label="__('Email')" error="form.email"><input type="email" wire:model="form.email" class="input" dir="ltr"></x-field>
            <x-field :label="__('Role')" error="form.role_id"><select wire:model="form.role_id" class="input">@foreach ($roles as $r)<option value="{{ $r->id }}">{{ $r->label }}</option>@endforeach</select></x-field>
            <x-field :label="__('Language')" error="form.locale"><select wire:model="form.locale" class="input"><option value="fr">Français</option><option value="ar">العربية</option><option value="en">English</option></select></x-field>
            <label class="flex items-center gap-2 text-sm self-end pb-2"><input type="checkbox" wire:model="form.is_active"> {{ __('Active') }}</label>
            <x-field :label="$editingId ? __('New password (leave empty to keep)') : __('Password')" error="form.password"><input type="password" wire:model="form.password" class="input" autocomplete="new-password"></x-field>
            <x-field :label="__('Confirm password')"><input type="password" wire:model="form.password_confirmation" class="input" autocomplete="new-password"></x-field>
        </form>
        <x-slot:footer>
            <button type="button" class="btn btn-secondary" @click="open = false">{{ __('Cancel') }}</button>
            <button type="submit" form="user-form" class="btn btn-primary">{{ __('Save') }}</button>
        </x-slot:footer>
    </x-modal>
</div>
