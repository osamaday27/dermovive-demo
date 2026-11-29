<?php

namespace App\Livewire\Settings;

use App\Models\AuditLog as AuditLogModel;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class AuditLog extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    public ?int $openId = null;

    public function mount(): void
    {
        Gate::authorize('settings.manage');
    }

    public function updating(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $s = trim($this->search);
        $logs = AuditLogModel::query()->with('user:id,name')
            ->when($s !== '', fn ($q) => $q->where(fn ($w) => $w->where('action', 'like', "%{$s}%")->orWhere('auditable_type', 'like', "%{$s}%")
                ->orWhere('reason', 'like', "%{$s}%")->orWhere('new_values', 'like', "%{$s}%")))
            ->orderByDesc('id')->paginate(50);

        return view('livewire.settings.audit-log', compact('logs'))->title(__('Audit log'));
    }
}
