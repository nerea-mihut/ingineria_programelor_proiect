<?php

namespace App\Services;

// SERVICIU: regula unică pentru adresa de e-mail instituțională.
// Folosit la generarea automată din „Creare cont” și la validarea din „Am uitat parola”.
class EmailInstitutional
{
    private const DIACRITICE = [
        'ă' => 'a', 'Ă' => 'a',
        'â' => 'a', 'Â' => 'a',
        'î' => 'i', 'Î' => 'i',
        'ș' => 's', 'Ș' => 's', 'ş' => 's', 'Ş' => 's',
        'ț' => 't', 'Ț' => 't', 'ţ' => 't', 'Ţ' => 't',
        'á' => 'a', 'Á' => 'a', 'à' => 'a', 'À' => 'a', 'ä' => 'a', 'Ä' => 'a', 'ã' => 'a', 'Ã' => 'a', 'å' => 'a', 'Å' => 'a',
        'é' => 'e', 'É' => 'e', 'è' => 'e', 'È' => 'e', 'ê' => 'e', 'Ê' => 'e', 'ë' => 'e', 'Ë' => 'e',
        'í' => 'i', 'Í' => 'i', 'ì' => 'i', 'Ì' => 'i', 'ï' => 'i', 'Ï' => 'i',
        'ó' => 'o', 'Ó' => 'o', 'ò' => 'o', 'Ò' => 'o', 'ô' => 'o', 'Ô' => 'o', 'ö' => 'o', 'Ö' => 'o', 'õ' => 'o', 'Õ' => 'o',
        'ú' => 'u', 'Ú' => 'u', 'ù' => 'u', 'Ù' => 'u', 'û' => 'u', 'Û' => 'u', 'ü' => 'u', 'Ü' => 'u',
        'ý' => 'y', 'Ý' => 'y', 'ÿ' => 'y', 'Ÿ' => 'y',
        'ñ' => 'n', 'Ñ' => 'n',
        'ç' => 'c', 'Ç' => 'c',
        'ć' => 'c', 'Ć' => 'c', 'č' => 'c', 'Č' => 'c',
        'š' => 's', 'Š' => 's', 'ž' => 'z', 'Ž' => 'z',
        'ł' => 'l', 'Ł' => 'l', 'đ' => 'd', 'Đ' => 'd',
    ];

    public static function domeniu(): string
    {
        return ltrim(strtolower(trim((string) config('email_institutional.domeniu', ''))), '@');
    }

    // Generează adresa instituțională din numele complet:
    // litere mici, fără diacritice, cuvintele și părțile separate de cratimă unite cu punct + @domeniu.
    public static function genereazaDinNume(string $numeComplet, ?string $domeniu = null): ?string
    {
        $dom = $domeniu !== null ? ltrim(strtolower(trim($domeniu)), '@') : self::domeniu();

        if ($dom === '') {
            return null;
        }

        $text = trim($numeComplet);

        if ($text === '') {
            return null;
        }

        $text = strtr($text, self::DIACRITICE);

        if (class_exists(\Normalizer::class)) {
            $descompus = \Normalizer::normalize($text, \Normalizer::FORM_D);
            if (is_string($descompus)) {
                $text = (string) preg_replace('/\p{Mn}+/u', '', $descompus);
            }
        }

        $text = mb_strtolower($text, 'UTF-8');
        $text = (string) preg_replace('/[\s\-–—.]+/u', '.', $text);
        $text = (string) preg_replace('/[^a-z0-9.]/', '', $text);
        $text = (string) preg_replace('/\.+/', '.', $text);
        $local = trim($text, '.');

        if ($local === '') {
            return null;
        }

        return $local . '@' . $dom;
    }

    // Verifică dacă adresa este un e-mail valid care aparține exact domeniului instituțional.
    // Comparație case-insensitive; respinge domenii derivate (ex. @domeniu.alt.com) sau mai multe @.
    public static function esteInstitutional(string $email, ?string $domeniu = null): bool
    {
        $dom = $domeniu !== null ? ltrim(strtolower(trim($domeniu)), '@') : self::domeniu();
        $email = trim($email);

        if ($dom === '' || $email === '' || strlen($email) > 254) {
            return false;
        }

        if (substr_count($email, '@') !== 1) {
            return false;
        }

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return false;
        }

        $pozitieAt = strrpos($email, '@');

        if ($pozitieAt === false) {
            return false;
        }

        $parteDomeniu = strtolower(substr($email, $pozitieAt + 1));

        return $parteDomeniu === $dom;
    }
}
