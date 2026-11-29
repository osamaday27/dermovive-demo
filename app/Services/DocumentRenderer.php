<?php

namespace App\Services;

use Illuminate\Support\Facades\App;

/**
 * Renders print templates as HTML (browser print / preview) or PDF (mPDF, which supports Arabic shaping and RTL).
 * Documents are rendered in the "document language" from Settings (French by default), independent of the UI language.
 */
class DocumentRenderer
{
    public function html(string $view, array $data)
    {
        return $this->withDocumentLocale(fn () => response(view($view, $this->common($data, false))->render()));
    }

    public function pdfString(string $view, array $data): string
    {
        return $this->withDocumentLocale(function () use ($view, $data) {
            $html = view($view, $this->common(['printMode' => true, 'autoPrint' => false] + $data, true))->render();
            $tmp = storage_path('app/mpdf');
            if (! is_dir($tmp)) {
                mkdir($tmp, 0775, true);
            }
            $thermal = str_contains($view, 'thermal');
            $config = [
                'mode' => 'utf-8',
                'format' => $thermal ? [($data['width'] ?? 80), 297] : 'A4',
                'margin_left' => $thermal ? 3 : 10,
                'margin_right' => $thermal ? 3 : 10,
                'margin_top' => $thermal ? 3 : 8,
                'margin_bottom' => $thermal ? 3 : 8,
                'tempDir' => $tmp,
                'autoScriptToLang' => true,
                'autoLangToFont' => true,
                'default_font' => 'dejavusans',
            ];
            $mpdf = new \Mpdf\Mpdf($config);
            if (App::getLocale() === 'ar') {
                $mpdf->SetDirectionality('rtl');
            }
            $mpdf->SetTitle(strip_tags((string) ($data['title'] ?? setting('company_name'))));
            $mpdf->WriteHTML($html);

            return $mpdf->Output('', 'S');
        });
    }

    public function pdfResponse(string $view, array $data, string $filename, bool $download = false)
    {
        $content = $this->pdfString($view, $data);
        $disposition = ($download ? 'attachment' : 'inline').'; filename="'.preg_replace('/[^A-Za-z0-9_\-]/', '_', $filename).'.pdf"';

        return response($content, 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => $disposition]);
    }

    /** Values shared by every print template (brand colours, logo source for browser or PDF engine). */
    private function common(array $data, bool $pdf): array
    {
        return array_merge([
            'teal' => '#163E3D',
            'rose' => '#EE7782',
            'thermal' => false,
            'printMode' => true,
            'autoPrint' => false,
        ], $data, [
            'pdfMode' => $pdf,
            'logoSrc' => $pdf ? company_logo_path() : company_logo_url(),
        ]);
    }

    private function withDocumentLocale(callable $callback)
    {
        $previous = App::getLocale();
        $docLocale = request()->query('lang', setting('document_locale', 'fr'));
        if (! array_key_exists($docLocale, config('dermovive.locales'))) {
            $docLocale = 'fr';
        }
        App::setLocale($docLocale);
        try {
            return $callback();
        } finally {
            App::setLocale($previous);
        }
    }
}
