<?php


// Rolurile aplicatiei si ce vede fiecare dupa autentificare (RF-002 din SRS).
//
// 'eticheta'     = numele afisat in interfata
// 'departamente' = departamentele permise pentru rol (lista goala = fara departament)
// 'pagina_start' = ruta deschisa imediat dupa autentificare
// 'module'       = modulele rolului; 'ruta' => null inseamna ca pagina nu exista inca
//
// Cand un coleg termina o pagina, pune aici numele rutei ei in loc de null.
$moduleOperator = [
    [
        'titlu' => 'Raportare defecțiune',
        'descriere' => 'Semnalezi o problemă la echipamentul pe care lucrezi.',
        'ruta' => 'raportare-defectiune',
    ],
    [
        'titlu' => 'Opriri și reluări',
        'descriere' => 'Înregistrezi și consulți opririle și reluările producției.',
        'ruta' => 'opriri-reluari',
    ],
];



$moduleMecanic = [
    [
        'titlu' => 'Status echipamente',
        'descriere' => 'Vezi defecțiunile raportate și preiei lucrarea.',
        'ruta' => 'sesizari',
    ],
    [
        'titlu' => 'Eliberare piese',
        'descriere' => 'Scoți din stoc piesele folosite la intervenția ta.',
        'ruta' => 'eliberare',
    ],
    [
        'titlu' => 'Consultare inventar',
        'descriere' => 'Cauți piese după cod sau denumire.',
        'ruta' => null,
    ],
];



$moduleAdministratorMentenanta = [
    [
        'titlu' => 'Inventar',
        'descriere' => 'Vezi piesele, adaugi piese noi și ajustezi stocurile.',
        'ruta' => 'inventar',
        'departament' => 'Mentenanță',
    ],
    [
        'titlu' => 'Echipamente',
        'descriere' => 'Toate echipamentele cu starea lor: preiei sesizări, schimbi responsabilul, vezi istoricul.',
        'ruta' => 'echipamente',
        'departament' => 'Mentenanță',
    ],
];




$moduleAdministratorGeneral = [
    [
        'titlu' => 'Administrare conturi',
        'descriere' => 'Aprobi conturi, stabilești roluri și resetezi parole.',
        'ruta' => 'administrare-conturi',
    ],
    [
        'titlu' => 'Centru de Comandă & Audit',
        'descriere' => 'KPI live, rapoarte inventar, praguri minime, analiză downtime, audit și export configurabil.',
        'ruta' => 'centru-admin',
    ],
];



// Administratorul general vede sesizarile doar in varianta de vizualizare
// (cea cu preluare este a mecanicului), deci scoatem "sesizari" din modulele mecanicului.
$moduleMecanicPentruGeneral = array_values(array_filter(
    $moduleMecanic,
    fn (array $modul) => $modul['ruta'] !== 'sesizari'
));



return [
    'departamente' => ['Mentenanță', 'Producție'],



    'roluri' => [
        'operator_cnc' => [
            'eticheta' => 'Operator CNC',
            'departamente' => ['Producție'],
            'pagina_start' => 'panou',
            'module' => $moduleOperator,
        ],
        'mecanic' => [
            'eticheta' => 'Mecanic',
            'departamente' => ['Mentenanță'],
            'pagina_start' => 'panou',
            'module' => $moduleMecanic,
        ],
        'administrator_departament' => [
            'eticheta' => 'Administrator de departament',
            'departamente' => ['Mentenanță', 'Producție'],
            'pagina_start' => 'panou',
            'module' => $moduleAdministratorMentenanta,
        ],


        // Administratorul general are acces la toate modulele.
        'administrator_general' => [
            'eticheta' => 'Administrator general',
            'departamente' => [],
            'pagina_start' => 'panou',
            'module' => array_merge(
                $moduleAdministratorGeneral,
                $moduleAdministratorMentenanta,
                $moduleMecanicPentruGeneral,
                $moduleOperator
            ),
        ],


        // Contul de pe monitorul din hala: vede doar harta.
        'monitor' => [
            'eticheta' => 'Monitor hală',
            'departamente' => [],
            'pagina_start' => 'harta',
            'module' => [],
        ],
    ],
];