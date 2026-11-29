<div class="space-y-4">
    <div class="flex flex-wrap items-center gap-1 border-b border-line">
        @foreach (['company' => __('Company'), 'documents' => __('Documents & printing'), 'tax' => __('VAT & currency'), 'numbering' => __('Numbering'), 'operations' => __('Operations'), 'backup' => __('Backup')] as $k => $l)
            <button type="button" wire:click="$set('tab', '{{ $k }}')" class="tab {{ $tab === $k ? 'active' : '' }}">{{ $l }}</button>
        @endforeach
        <a href="{{ route('settings.lookups') }}" class="tab">{{ __('Master data lists') }}</a>
        <a href="{{ route('audit.index') }}" class="tab">{{ __('Audit log') }}</a>
    </div>

    <form wire:submit="save" class="card">
        <div class="card-body grid grid-cols-1 md:grid-cols-3 gap-4">
            @if ($tab === 'company')
                <div class="md:col-span-3 flex items-center gap-4">
                    <img src="{{ company_logo_url() }}" alt="" class="h-20 object-contain border border-line rounded-card p-2 bg-white">
                    <div class="space-y-2">
                        <input type="file" wire:model="logo" accept="image/*" class="input py-1.5">
                        @error('logo')<p class="error">{{ $message }}</p>@enderror
                        <button type="button" wire:click="resetLogo" class="btn btn-ghost btn-sm">{{ __('Restore default logo') }}</button>
                        @unless ($storageLinked)<p class="text-xs text-warning-text">{{ __('Run "php artisan storage:link" once so uploaded logos and images are visible.') }}</p>@endunless
                    </div>
                </div>
                @foreach (['company_name' => __('Company name'), 'company_name_ar' => __('Arabic name'), 'company_name_en' => __('English name'), 'company_name_fr' => __('French name'),
                           'company_legal_ar' => __('Legal form (Arabic line on documents)'), 'company_activity' => __('Activity'), 'company_address' => __('Address'),
                           'company_address_2' => __('Second address'), 'company_phone' => __('Phone'), 'company_phone_2' => __('Other phones'), 'company_fax' => __('Fax'),
                           'company_email' => __('Email'), 'company_website' => __('Website'), 'tax_number' => __('Tax number (NINEA)'), 'rc_number' => __('Trade register (RC / RCCM)')] as $k => $l)
                    <x-field :label="$l" :error="'s.'.$k"><input type="text" wire:model="s.{{ $k }}" class="input" @if ($k === 'company_name_ar' || $k === 'company_legal_ar') dir="rtl" @endif></x-field>
                @endforeach
            @elseif ($tab === 'documents')
                <x-field :label="__('Invoice title')"><input type="text" wire:model="s.invoice_title" class="input"></x-field>
                <x-field :label="__('Document language')" error="s.document_locale"><select wire:model="s.document_locale" class="input"><option value="fr">Français</option><option value="ar">العربية</option><option value="en">English</option></select></x-field>
                <x-field :label="__('Default print format')" error="s.default_print_format"><select wire:model="s.default_print_format" class="input"><option value="a4">A4</option><option value="thermal80">{{ __('Thermal ticket 80mm') }}</option><option value="thermal58">{{ __('Thermal ticket 58mm') }}</option></select></x-field>
                <x-field :label="__('Signature title')"><input type="text" wire:model="s.director_title" class="input"></x-field>
                <x-field :label="__('Signatory name')"><input type="text" wire:model="s.director_name" class="input"></x-field>
                <x-field :label="__('Show logo on documents')"><select wire:model="s.show_logo_on_documents" class="input"><option value="1">{{ __('Yes') }}</option><option value="0">{{ __('No') }}</option></select></x-field>
                <x-field :label="__('Bank')"><input type="text" wire:model="s.bank_name" class="input"></x-field>
                <x-field :label="__('Bank account')"><input type="text" wire:model="s.bank_account" class="input num"></x-field>
                <x-field :label="__('SWIFT')"><input type="text" wire:model="s.bank_swift" class="input num"></x-field>
                <x-field :label="__('Invoice footer')" class="md:col-span-3"><textarea wire:model="s.invoice_footer" rows="2" class="input"></textarea></x-field>
                <x-field :label="__('Receipt footer')" class="md:col-span-3"><textarea wire:model="s.receipt_footer" rows="2" class="input"></textarea></x-field>
                <x-field :label="__('Public share links valid for (days, 0 = no expiry)')" error="s.public_links_days"><input type="number" min="0" wire:model="s.public_links_days" class="input num"></x-field>
            @elseif ($tab === 'tax')
                <x-field :label="__('VAT enabled')"><select wire:model="s.vat_enabled" class="input"><option value="1">{{ __('Yes') }}</option><option value="0">{{ __('No') }}</option></select></x-field>
                <x-field :label="__('Default VAT rate %')" error="s.vat_rate"><input type="number" step="any" wire:model="s.vat_rate" class="input num"></x-field>
                <x-field :label="__('VAT effective date')" error="s.vat_effective_date"><input type="date" wire:model="s.vat_effective_date" class="input"></x-field>
                <p class="md:col-span-3 text-xs text-muted">{{ __('Posted invoices keep the VAT rate frozen at posting. Changing the rate here only affects new documents. A product-specific rate can be set on each product.') }}</p>
                <x-field :label="__('Currency code')"><input type="text" wire:model="s.currency_code" class="input num"></x-field>
                <x-field :label="__('Currency symbol')" error="s.currency_symbol"><input type="text" wire:model="s.currency_symbol" class="input"></x-field>
                <x-field :label="__('Currency in words (documents)')"><input type="text" wire:model="s.currency_words" class="input"></x-field>
                <x-field :label="__('Decimals for amounts')" error="s.money_decimals" :hint="__('Francs CFA: 0')"><input type="number" min="0" max="3" wire:model="s.money_decimals" class="input num"></x-field>
                <x-field :label="__('Thousands separator')"><input type="text" maxlength="1" wire:model="s.thousands_separator" class="input num"></x-field>
                <x-field :label="__('Decimal separator')" error="s.decimal_separator"><input type="text" maxlength="1" wire:model="s.decimal_separator" class="input num"></x-field>
            @elseif ($tab === 'numbering')
                <div class="md:col-span-3 overflow-x-auto">
                    <table class="table">
                        <thead><tr><th>{{ __('Document') }}</th><th>{{ __('Prefix') }}</th><th>{{ __('Next number') }}</th><th>{{ __('Digits') }}</th><th>{{ __('Preview') }}</th></tr></thead>
                        <tbody>
                        @foreach ($sequences as $type => $seq)
                            <tr>
                                <td>{{ __('labels.sequence.'.$type) }}</td>
                                <td><input type="text" wire:model.live="sequences.{{ $type }}.prefix" class="input num h-8 w-28"></td>
                                <td><input type="number" min="1" wire:model.live="sequences.{{ $type }}.next_number" class="input num h-8 w-32">@error("sequences.$type.next_number")<p class="error">{{ $message }}</p>@enderror</td>
                                <td><input type="number" min="1" max="10" wire:model.live="sequences.{{ $type }}.padding" class="input num h-8 w-20"></td>
                                <td class="num">{{ $seq['prefix'] }}{{ str_pad((string) (int) $seq['next_number'], max(1, (int) $seq['padding']), '0', STR_PAD_LEFT) }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                    <p class="text-xs text-muted mt-2">{{ __('Numbers are reserved inside the posting transaction, so two users never get the same number. Do not set a number lower than one already used.') }}</p>
                </div>
            @elseif ($tab === 'operations')
                <x-field :label="__('Expiry alert (days before expiry)')" error="s.expiry_alert_days"><input type="number" min="1" wire:model="s.expiry_alert_days" class="input num"></x-field>
                <x-field :label="__('Maximum discount without manager (%)')" error="s.max_discount_percent"><input type="number" step="any" min="0" wire:model="s.max_discount_percent" class="input num"></x-field>
                <x-field :label="__('Default POS customer')" error="s.default_customer_id"><select wire:model="s.default_customer_id" class="input"><option value="">—</option>@foreach ($customers as $c)<option value="{{ $c->id }}">{{ $c->code }} — {{ $c->name }}</option>@endforeach</select></x-field>
                <x-field :label="__('Accent colour')" error="s.ui_accent">
                    <select wire:model="s.ui_accent" class="input">
                        <option value="blue">{{ __('Royal blue (default)') }}</option><option value="emerald">{{ __('Emerald (pharmacy)') }}</option>
                        <option value="violet">{{ __('Violet (cosmetics)') }}</option><option value="teal">{{ __('Dark teal') }}</option>
                    </select>
                </x-field>
            @elseif ($tab === 'backup')
                <x-field :label="__('Automatic daily backup')"><select wire:model="s.backup_enabled" class="input"><option value="1">{{ __('Yes') }}</option><option value="0">{{ __('No') }}</option></select></x-field>
                <x-field :label="__('Backup time')" error="s.backup_time"><input type="time" wire:model="s.backup_time" class="input"></x-field>
                <x-field :label="__('Keep the last N backups')" error="s.backup_retention"><input type="number" min="3" wire:model="s.backup_retention" class="input num"></x-field>
                <x-field :label="__('mysqldump.exe path')" class="md:col-span-3"><input type="text" wire:model="s.mysqldump_path" class="input num" dir="ltr"></x-field>
                <x-field :label="__('mysql.exe path (for restore)')" class="md:col-span-3"><input type="text" wire:model="s.mysql_path" class="input num" dir="ltr"></x-field>
                <x-field :label="__('Local backup folder (empty = storage/app/backups)')" class="md:col-span-3"><input type="text" wire:model="s.backup_local_path" class="input num" dir="ltr"></x-field>
                <x-field :label="__('External drive folder (e.g. E:\\DermoviveBackups)')" class="md:col-span-3"><input type="text" wire:model="s.backup_external_path" class="input num" dir="ltr"></x-field>
                <x-field :label="__('Cloud sync folder (optional: Google Drive / OneDrive / Dropbox desktop folder)')" class="md:col-span-3"><input type="text" wire:model="s.backup_cloud_sync_path" class="input num" dir="ltr"></x-field>
                <x-field :label="__('Encryption password for backup archives (optional)')" class="md:col-span-2"><input type="password" wire:model="s.backup_password" class="input" autocomplete="new-password"></x-field>
                <p class="md:col-span-3 text-xs text-muted">{{ __('A backup on the same disk does not protect against disk failure. Always configure an external drive or a cloud sync folder. Keep the encryption password safe: an encrypted backup cannot be restored without it.') }}</p>
            @endif
        </div>
        <div class="flex justify-end px-4 py-3 border-t border-line">
            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled">{{ __('Save') }}</button>
        </div>
    </form>
</div>
