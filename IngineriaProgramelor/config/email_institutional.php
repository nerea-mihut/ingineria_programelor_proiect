<?php

// Configurare pentru adresa de e-mail instituțională (RF-001 / recuperare parolă).
// Domeniul se setează în .env prin EMAIL_DOMENIU_INSTITUTIONAL.
return [
    'domeniu' => ltrim(strtolower(trim((string) env('EMAIL_DOMENIU_INSTITUTIONAL', ''))), '@'),
];
