<?php

namespace App\Livewire\Statements;

use App\Livewire\Concerns\InteractsWithUi;
use App\Models\Customer;
use App\Models\Supplier;
use App\Services\PartyService;
use App\Services\StatementService;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

class Statement extends Component
{
    use InteractsWithUi;

    #[Locked]
    public string $type = 'customers';

    #[Url]
    public ?int $party = null;

    #[Url]
    public string $from = '';

    #[Url]
    public string $to = '';

    public string $partySearch = '';

    public string $search = '';

    public bool $showAdjust = false;

    public array $adj = ['direction' => 'credit', 'amount' => '', 'date' => '', 'reason' => ''];

    public function mount(string $type): void
    {
        $this->type = $type === 'suppliers' ? 'suppliers' : 'customers';
        Gate::authorize($this->isCustomer() ? 'statements.customers' : 'statements.suppliers');
        $this->from = $this->from ?: now()->startOfYear()->toDateString();
        $this->to = $this->to ?: today()->toDateString();
        $this->adj['date'] = today()->toDateString();
    }

    private function isCustomer(): bool
    {
        return $this->type === 'customers';
    }

    public function selectParty(int $id): void
    {
        $this->party = $id;
        $this->partySearch = '';
    }

    public function saveAdjustment(PartyService $parties): void
    {
        Gate::authorize('ledger.adjust');
        $this->validate([
            'party' => 'required|integer',
            'adj.direction' => 'required|in:debit,credit',
            'adj.amount' => 'required|numeric|gt:0',
            'adj.date' => 'required|date',
            'adj.reason' => 'required|string|min:3|max:1000',
        ]);
        if ($this->attempt(fn () => $parties->adjust($this->isCustomer() ? 'customer' : 'supplier', $this->party, $this->adj['direction'],
            $this->adj['amount'], $this->adj['date'], $this->adj['reason']), __('Adjustment posted.'))) {
            $this->showAdjust = false;
            $this->adj = ['direction' => 'credit', 'amount' => '', 'date' => today()->toDateString(), 'reason' => ''];
        }
    }

    public function render(StatementService $statements)
    {
        $model = $this->isCustomer() ? Customer::class : Supplier::class;
        $results = [];
        if (mb_strlen(trim($this->partySearch)) >= 1) {
            $s = trim($this->partySearch);
            $results = $model::query()->where(fn ($q) => $q->where('name', 'like', "%{$s}%")->orWhere('code', 'like', "{$s}%")->orWhere('phone', 'like', "%{$s}%"))
                ->orderBy('name')->limit(10)->get(['id', 'code', 'name']);
        }
        $partyModel = $this->party ? $model::withTrashed()->find($this->party) : null;
        $statement = $partyModel ? $statements->party($this->isCustomer() ? 'customer' : 'supplier', $partyModel->id, $this->from, $this->to, trim($this->search) ?: null) : null;

        $whatsapp = null;
        if ($partyModel && $statement) {
            $msg = setting('company_name')."\n".__('Account statement').' — '.$partyModel->name."\n"
                .__('Period').': '.\Carbon\Carbon::parse($this->from)->format('d/m/Y').' - '.\Carbon\Carbon::parse($this->to)->format('d/m/Y')."\n"
                .__('Closing balance').': '.money($statement['closing'], true);
            $whatsapp = 'https://wa.me/'.preg_replace('/\D+/', '', (string) $partyModel->phone).'?text='.rawurlencode($msg);
        }

        return view('livewire.statements.statement', [
            'isCustomer' => $this->isCustomer(),
            'results' => $results,
            'partyModel' => $partyModel,
            'statement' => $statement,
            'whatsapp' => $whatsapp,
        ])->title($this->isCustomer() ? __('Customer Statements') : __('Supplier Statements'));
    }
}
