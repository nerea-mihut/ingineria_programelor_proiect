<?php

namespace App\Services\AdminGeneral;

use Symfony\Component\HttpFoundation\StreamedResponse;

// SERVICIU: generare CSV UTF-8 cu BOM, protecție împotriva Excel formula injection
// și suport pentru delimitator ';' (implicit pentru Excel RO/EU) sau ','.
class ExportCsvService
{
    /**
     * Protejează celulele de tip text împotriva interpretării ca formule în Excel/Calc.
     */
    public function sanitizeazaCelula(mixed $valoare): string
    {
        if ($valoare === null) {
            return '';
        }

        if (is_bool($valoare)) {
            return $valoare ? 'Da' : 'Nu';
        }

        if (is_int($valoare) || is_float($valoare)) {
            return (string) $valoare;
        }

        $text = (string) $valoare;

        if ($text !== '' && strpbrk($text[0], "=+-@\t\r") !== false) {
            return "'" . $text;
        }

        return $text;
    }

    /**
     * Curăță un rând întreg pentru scrierea în CSV.
     *
     * @param  array<int, mixed>  $rand
     * @return array<int, string>
     */
    public function sanitizeazaRand(array $rand): array
    {
        return array_map(fn ($v) => $this->sanitizeazaCelula($v), $rand);
    }

    /**
     * Returnează un StreamedResponse CSV cu UTF-8 BOM și Cache-Control: no-store.
     *
     * @param  callable(resource, string): void  $scriitor
     */
    public function descarca(string $numeFisier, callable $scriitor, string $delimitator = ';'): StreamedResponse
    {
        $sep = in_array($delimitator, [';', ','], true) ? $delimitator : ';';

        return response()->streamDownload(function () use ($scriitor, $sep) {
            $flux = fopen('php://output', 'w');

            if ($flux === false) {
                return;
            }

            // BOM UTF-8 pentru afișarea corectă a diacriticelor în Microsoft Excel.
            fwrite($flux, "\xEF\xBB\xBF");

            $scriitor($flux, $sep);

            fclose($flux);
        }, $numeFisier, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store',
        ]);
    }
}
