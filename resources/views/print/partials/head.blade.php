{{-- Shared variables ($teal, $rose, $logoSrc, $pdfMode, $thermal) are provided by App\Services\DocumentRenderer. --}}
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
<meta charset="utf-8">
<title>{{ $docTitle ?? setting('company_name') }}</title>
<style>
    @page { size: {{ $thermal ? ($width ?? 80).'mm auto' : 'A4' }}; margin: {{ $thermal ? '2mm' : '10mm 10mm 12mm 10mm' }}; }
    * { box-sizing: border-box; }
    body { font-family: 'DejaVu Sans', 'Segoe UI', Tahoma, Arial, sans-serif; color: #111; font-size: {{ $thermal ? '10px' : '11.5px' }}; margin: 0; }
    .page { {{ $thermal ? 'width: '.(($width ?? 80) - 4).'mm;' : 'max-width: 190mm;' }} margin: 0 auto; }
    table { border-collapse: collapse; width: 100%; }
    .num { font-variant-numeric: tabular-nums; white-space: nowrap; }
    .right { text-align: {{ app()->getLocale() === 'ar' ? 'left' : 'right' }}; }
    .left { text-align: {{ app()->getLocale() === 'ar' ? 'right' : 'left' }}; }
    .center { text-align: center; }
    .bold { font-weight: bold; }
    .muted { color: #555; }
    .box { border: 1px solid #333; padding: 6px 10px; }
    .grid th { background: #D9D9D9; border: 1px solid #555; padding: 6px 6px; font-weight: normal; font-size: 11px; }
    .grid td { border: 1px solid #555; padding: 5px 6px; }
    .grid .tot td { background: #D9D9D9; }
    .band-teal { background: {{ $teal }}; height: 22px; }
    .band-rose { background: {{ $rose }}; height: 22px; }
    .foot { background: {{ $teal }}; color: #fff; font-size: 9.5px; }
    .foot td { padding: 6px 8px; vertical-align: top; }
    .title-ar { color: {{ $teal }}; font-size: 26px; font-weight: bold; }
    .stamp { color: #1F3FA8; border: 2px solid #1F3FA8; border-radius: 6px; padding: 6px 10px; font-weight: bold; font-size: 12px; display: inline-block; }
    .toolbar { position: sticky; top: 0; background: #0F172A; padding: 8px; text-align: center; margin-bottom: 10px; }
    .toolbar button, .toolbar a { background: #2563EB; color: #fff; border: 0; padding: 7px 14px; border-radius: 4px; font-size: 13px; text-decoration: none; margin: 0 3px; cursor: pointer; }
    .toolbar a.secondary { background: #334155; }
    .watermark { color: #B91C1C; border: 2px solid #B91C1C; padding: 4px 10px; font-weight: bold; display: inline-block; }
    @media print { .toolbar { display: none; } body { -webkit-print-color-adjust: exact; print-color-adjust: exact; } }
</style>
</head>
<body>
@if (! $pdfMode && ($printMode ?? true))
    <div class="toolbar">
        <button type="button" onclick="window.print()">{{ __('Print') }}</button>
        @isset($pdfUrl)<a href="{{ $pdfUrl }}">PDF</a>@endisset
        <a href="javascript:window.close()" class="secondary">{{ __('Close') }}</a>
    </div>
@endif
@if (! $pdfMode && ($autoPrint ?? false))
    <script>window.addEventListener('load', () => setTimeout(() => window.print(), 300));</script>
@endif
<div class="page">
