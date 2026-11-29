{{-- Signature + stamp, bank line and the brand footer band. $signatureLabel can override the right block title. --}}
@if ($withSignature ?? true)
    <table style="margin-top: 22px;">
        <tr>
            <td style="width: 55%; vertical-align: top;" class="left">
                <div class="stamp">
                    {{ mb_strtoupper((string) setting('company_name')) }}<br>
                    @if (setting('tax_number'))NINEA : {{ setting('tax_number') }}<br>@endif
                    @if (setting('rc_number'))RC : {{ setting('rc_number') }}<br>@endif
                    @if (setting('company_phone'))Tél : {{ setting('company_phone') }}@endif
                </div>
            </td>
            <td style="width: 45%; vertical-align: top;" class="center">
                <div class="bold" style="text-decoration: underline; font-size: 13px;">{{ $signatureLabel ?? setting('director_title', __('General Manager')) }}</div>
                <div class="bold" style="margin-top: 10px; font-size: 13px;">{{ $signatureName ?? setting('director_name') }}</div>
                <div class="muted" style="margin-top: 34px; border-top: 1px dotted #777; padding-top: 3px; font-size: 9.5px;">{{ __('Authorized signature') }}</div>
            </td>
        </tr>
    </table>
@endif

@if ($footerNote ?? null)
    <div class="muted" style="margin-top: 10px; font-size: 10px;">{{ $footerNote }}</div>
@endif

@if (setting('bank_account'))
    <div class="box bold" style="margin-top: 14px; font-size: 11px;">
        {{ __('Bank account') }} : ( {{ setting('bank_name') }} ) <span class="num">{{ setting('bank_account') }}</span>
        @if (setting('company_phone')) &nbsp;&nbsp; {{ __('Tel') }} : <span class="num">{{ setting('company_phone') }}</span>@endif
    </div>
@endif

<table class="foot" style="margin-top: 8px;">
    <tr>
        <td style="width: 34%;">
            @if (setting('company_phone_2') || setting('company_phone'))☎ {{ setting('company_phone_2') ?: setting('company_phone') }}<br>@endif
            @if (setting('company_website')){{ setting('company_website') }}<br>@endif
            @if (setting('company_email')){{ setting('company_email') }}@endif
        </td>
        <td style="width: 33%;">
            @if (setting('bank_swift'))Swift : {{ setting('bank_swift') }}<br>@endif
            @if (setting('bank_account')){{ __('Account') }} : {{ setting('bank_account') }}<br>@endif
            @if (setting('company_fax'))Fax : {{ setting('company_fax') }}@endif
        </td>
        <td style="width: 33%;">
            {{ setting('company_name') }} — {{ setting('company_activity') }}<br>
            {{ setting('company_address') }}@if (setting('company_address_2'))<br>{{ setting('company_address_2') }}@endif
            @if (setting('rc_number'))<br>RCCM : {{ setting('rc_number') }}@endif
        </td>
    </tr>
</table>
</div>
</body>
</html>
