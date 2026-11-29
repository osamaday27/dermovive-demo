<?php

namespace App\Livewire\Treasury;

use App\Livewire\Concerns\InteractsWithUi;
use App\Models\TreasuryAccount;
use App\Models\TreasuryEntry;
use App\Models\TreasuryTransfer;
use App\Services\ReportService;
use App\Services\StatementService;
use App\Services\TreasuryService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Url;
use Livewire\Component;

class Index extends Component
{
    use InteractsWithUi;

    public const SECTIONS = ['statement', 'transfers', 'daily', 'entries', 'accounts'];

    /** '' = hub (balances strip + operation cards). */
    #[Url]
    public string $section = '';

    #[Url]
    public ?int $account = null;

    #[Url]
    public string $from = '';

    #[Url]
    public string $to = '';

    public bool $showTransfer = false;

    public bool $showEntry = false;

    public array $transfer = [];

    public array $entry = [];

    public bool $showReverse = false;

    public string $reverseType = '';

    public ?int $reverseId = null;

    public string $reverseReason = '';

    public function mount(): void
    {
        $this->from = $this->from ?: now()->startOfMonth()->toDateString();
        $this->to = $this->to ?: today()->toDateString();
        $this->account = $this->account ?: TreasuryAccount::query()->active()->ordered()->value('id');
        if (! in_array($this->section, self::SECTIONS, true)) {
            $this->section = '';
        }
        $this->resetForms();
    }

    public function openStatement(int $account): void
    {
        $this->account = $account;
        $this->section = 'statement';
    }

    public function openEntry(): void
    {
        Gate::authorize('treasury.manage');
        $this->resetForms();
        $this->showEntry = true;
    }

    public function openTransfer(): void
    {
        Gate::authorize('treasury.manage');
        $this->resetForms();
        $this->showTransfer = true;
    }

    private function resetForms(): void
    {
        $this->transfer = ['from' => $this->account, 'to' => '', 'amount' => '', 'date' => today()->toDateString(), 'notes' => ''];
        $this->entry = ['account' => $this->account, 'kind' => 'cash_in', 'amount' => '', 'date' => today()->toDateString(), 'description' => ''];
    }

    public function saveTransfer(TreasuryService $service): void
    {
        Gate::authorize('treasury.manage');
        $this->validate([
            'transfer.from' => 'required|exists:treasury_accounts,id',
            'transfer.to' => 'required|exists:treasury_accounts,id|different:transfer.from',
            'transfer.amount' => 'required|numeric|gt:0',
            'transfer.date' => 'required|date',
        ]);
        if ($this->attempt(fn () => $service->transfer((int) $this->transfer['from'], (int) $this->transfer['to'], $this->transfer['amount'],
            $this->transfer['date'], $this->transfer['notes'] ?: null), __('Transfer posted.'))) {
            $this->showTransfer = false;
            $this->resetForms();
        }
    }

    public function saveEntry(TreasuryService $service): void
    {
        Gate::authorize('treasury.manage');
        $this->validate([
            'entry.account' => 'required|exists:treasury_accounts,id',
            'entry.kind' => 'required|in:opening,cash_in,cash_out',
            'entry.amount' => 'required|numeric|gt:0',
            'entry.date' => 'required|date',
            'entry.description' => 'required|string|min:3|max:500',
        ]);
        if ($this->attempt(fn () => $service->entry((int) $this->entry['account'], $this->entry['kind'], $this->entry['amount'],
            $this->entry['date'], $this->entry['description']), __('Entry posted.'))) {
            $this->showEntry = false;
            $this->resetForms();
        }
    }

    public function askReverse(string $type, int $id): void
    {
        Gate::authorize('treasury.manage');
        $this->reverseType = $type;
        $this->reverseId = $id;
        $this->reverseReason = '';
        $this->showReverse = true;
    }

    public function reverse(TreasuryService $service): void
    {
        Gate::authorize('treasury.manage');
        $this->validate(['reverseReason' => 'required|string|min:3']);
        $ok = $this->attempt(function () use ($service) {
            $this->reverseType === 'transfer'
                ? $service->reverseTransfer(TreasuryTransfer::query()->findOrFail($this->reverseId), $this->reverseReason)
                : $service->reverseEntry(TreasuryEntry::query()->findOrFail($this->reverseId), $this->reverseReason);

            return true;
        }, __('Reversal posted.'));
        if ($ok) {
            $this->showReverse = false;
        }
    }

    public function render(ReportService $reports, StatementService $statements)
    {
        $accounts = TreasuryAccount::query()->active()->ordered()->get();
        $balances = collect($reports->treasuryBalances())->keyBy('id');
        $statement = $this->account && $this->section === 'statement' ? $statements->treasury($this->account, $this->from, $this->to) : null;
        $limit = $this->section === '' ? 10 : 50;
        $accountRows = $this->section === 'accounts'
            ? DB::table('treasury_accounts as a')->leftJoin('treasury_transactions as t', 't.treasury_account_id', '=', 'a.id')
                ->groupBy('a.id', 'a.code', 'a.type', 'a.account_number', 'a.is_active', 'a.sort_order')->orderBy('a.sort_order')
                ->selectRaw("a.id, a.code, a.type, a.account_number, a.is_active,
                    COALESCE(SUM(CASE WHEN t.type IN ('opening', 'opening_reversal') THEN t.amount_in - t.amount_out ELSE 0 END),0) opening,
                    COALESCE(SUM(t.amount_in - t.amount_out),0) balance, MAX(t.date) last_date")
                ->get()
            : collect();
        $daily = DB::table('treasury_transactions')->where('treasury_account_id', $this->account)->whereBetween('date', [$this->from, $this->to])
            ->whereNotIn('type', ['transfer_in', 'transfer_out'])
            ->groupBy('date')->orderBy('date')->selectRaw('date, SUM(amount_in) i, SUM(amount_out) o')->get();

        return view('livewire.treasury.index', [
            'accounts' => $accounts,
            'balances' => $balances,
            'statement' => $statement,
            'chart' => ['type' => 'bar', 'labels' => $daily->pluck('date')->map(fn ($d) => \Carbon\Carbon::parse($d)->format('d/m'))->all(),
                'datasets' => [['label' => __('Inflows'), 'data' => $daily->pluck('i')->map(fn ($v) => (float) $v)->all(), 'color' => '#15803D'],
                    ['label' => __('Outflows'), 'data' => $daily->pluck('o')->map(fn ($v) => (float) $v)->all(), 'color' => '#B91C1C']]],
            'transfers' => TreasuryTransfer::query()->with(['fromAccount', 'toAccount'])->latest('date')->latest('id')->limit($limit)->get(),
            'entries' => TreasuryEntry::query()->with('account')->latest('date')->latest('id')->limit($limit)->get(),
            'accountRows' => $accountRows,
            'daily' => $daily,
            'allAccounts' => TreasuryAccount::query()->get()->keyBy('id'),
        ])->title(__('Treasury'));
    }
}
