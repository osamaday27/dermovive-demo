<?php

namespace App\Livewire\Settings;

use App\Livewire\Concerns\InteractsWithUi;
use App\Models\DocumentSequence;
use App\Models\Setting;
use App\Services\AuditService;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

class Index extends Component
{
    use InteractsWithUi, WithFileUploads;

    #[Url]
    public string $tab = 'company';

    public array $s = [];

    public array $sequences = [];

    public $logo = null;

    public const GROUPS = [
        'company' => ['company_name', 'company_name_ar', 'company_name_en', 'company_name_fr', 'company_legal_ar', 'company_activity',
            'company_address', 'company_address_2', 'company_phone', 'company_phone_2', 'company_fax', 'company_email', 'company_website',
            'tax_number', 'rc_number'],
        'documents' => ['invoice_title', 'document_locale', 'default_print_format', 'show_logo_on_documents', 'director_title', 'director_name',
            'bank_name', 'bank_account', 'bank_swift', 'invoice_footer', 'receipt_footer', 'public_links_days'],
        'tax' => ['vat_enabled', 'vat_rate', 'vat_effective_date', 'currency_code', 'currency_symbol', 'currency_words', 'money_decimals',
            'thousands_separator', 'decimal_separator'],
        'operations' => ['expiry_alert_days', 'max_discount_percent', 'default_customer_id', 'ui_accent'],
        'backup' => ['backup_enabled', 'backup_time', 'backup_retention', 'mysqldump_path', 'mysql_path', 'backup_local_path',
            'backup_external_path', 'backup_cloud_sync_path', 'backup_password'],
    ];

    public function mount(): void
    {
        Gate::authorize('settings.manage');
        foreach (self::GROUPS as $keys) {
            foreach ($keys as $key) {
                $this->s[$key] = (string) setting($key, '');
            }
        }
        $this->s['backup_password'] = setting('backup_password') ? '********' : '';
        foreach (DocumentSequence::query()->orderBy('id')->get() as $seq) {
            $this->sequences[$seq->type] = ['prefix' => $seq->prefix, 'next_number' => (string) $seq->next_number, 'padding' => (string) $seq->padding];
        }
    }

    public function save(): void
    {
        Gate::authorize('settings.manage');
        $rules = match ($this->tab) {
            'company' => ['s.company_name' => 'required|string|max:255', 's.company_email' => 'nullable|email', 'logo' => 'nullable|image|max:2048'],
            'tax' => ['s.vat_rate' => 'required|numeric|min:0|max:100', 's.vat_effective_date' => 'nullable|date', 's.money_decimals' => 'required|integer|min:0|max:3',
                's.currency_symbol' => 'required|string|max:10', 's.thousands_separator' => 'nullable|string|max:1', 's.decimal_separator' => 'required|string|max:1'],
            'documents' => ['s.document_locale' => 'required|in:ar,fr,en', 's.default_print_format' => 'required|in:a4,thermal80,thermal58', 's.public_links_days' => 'required|integer|min:0'],
            'operations' => ['s.expiry_alert_days' => 'required|integer|min:1|max:1000', 's.max_discount_percent' => 'required|numeric|min:0|max:100',
                's.default_customer_id' => 'nullable|exists:customers,id', 's.ui_accent' => 'required|in:blue,emerald,violet,teal'],
            'backup' => ['s.backup_time' => 'required|date_format:H:i', 's.backup_retention' => 'required|integer|min:3|max:365'],
            'numbering' => ['sequences.*.prefix' => 'nullable|string|max:20', 'sequences.*.next_number' => 'required|integer|min:1', 'sequences.*.padding' => 'required|integer|min:1|max:10'],
            default => [],
        };
        $this->validate($rules);

        if ($this->tab === 'numbering') {
            foreach ($this->sequences as $type => $values) {
                $seq = DocumentSequence::query()->where('type', $type)->first();
                if ($seq) {
                    $old = $seq->only(['prefix', 'next_number', 'padding']);
                    $seq->update(['prefix' => (string) $values['prefix'], 'next_number' => (int) $values['next_number'], 'padding' => (int) $values['padding']]);
                    AuditService::log('settings.numbering', $seq, $old, $seq->only(['prefix', 'next_number', 'padding']));
                }
            }
            $this->notify(__('Settings saved.'));

            return;
        }

        $values = [];
        foreach (self::GROUPS[$this->tab] ?? [] as $key) {
            $values[$key] = $this->s[$key] ?? '';
        }
        if ($this->tab === 'backup') {
            if (($values['backup_password'] ?? '') === '********') {
                unset($values['backup_password']);
            } elseif (($values['backup_password'] ?? '') !== '') {
                $values['backup_password'] = encrypt($values['backup_password']);
            }
        }
        if ($this->tab === 'company' && $this->logo) {
            $values['company_logo'] = $this->logo->store('branding', 'public');
            $this->logo = null;
        }
        $old = [];
        foreach (array_keys($values) as $k) {
            $old[$k] = setting($k);
        }
        Setting::put($values);
        AuditService::log('settings.updated', null, collect($old)->except('backup_password')->all(), collect($values)->except('backup_password')->all(), $this->tab);
        $this->notify(__('Settings saved.'));
    }

    public function resetLogo(): void
    {
        Gate::authorize('settings.manage');
        Setting::put(['company_logo' => '']);
        $this->notify(__('Default logo restored.'));
    }

    public function render()
    {
        return view('livewire.settings.index', [
            'customers' => \App\Models\Customer::query()->where('is_active', true)->orderBy('name')->limit(300)->get(['id', 'name', 'code']),
            'storageLinked' => is_link(public_path('storage')) || is_dir(public_path('storage')),
        ])->title(__('Settings'));
    }
}
