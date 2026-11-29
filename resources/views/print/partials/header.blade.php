{{-- Letterhead: logo (left), Arabic company name and legal identifiers (right), brand band. --}}
<table>
    <tr>
        <td style="width: 45%; vertical-align: middle;" class="left">
            @if (setting('show_logo_on_documents', '1') === '1')
                <img src="{{ $logoSrc }}" alt="{{ setting('company_name') }}" style="height: 78px;">
            @else
                <div style="font-size: 22px; font-weight: bold; color: {{ $teal }};">{{ setting('company_name') }}</div>
            @endif
        </td>
        <td style="width: 55%; vertical-align: middle; text-align: right;" dir="rtl">
            <div class="title-ar">{{ setting('company_name_ar') }}</div>
            @if (setting('company_legal_ar'))<div style="font-size: 13px; color: #222;">{{ setting('company_legal_ar') }}</div>@endif
            <div style="font-size: 11px; color: #333; margin-top: 3px;" dir="ltr">
                @if (setting('tax_number'))NINEA : <span class="num">{{ setting('tax_number') }}</span>@endif
                @if (setting('rc_number')) &nbsp;·&nbsp; RC : <span class="num">{{ setting('rc_number') }}</span>@endif
            </div>
        </td>
    </tr>
</table>
<table style="margin-top: 6px;">
    <tr><td class="band-rose" style="width: 30%;"></td><td class="band-teal" style="width: 70%;"></td></tr>
</table>
