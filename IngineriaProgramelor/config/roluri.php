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
        'titlu' => 'Reluarea activității',
        'descriere' => 'Confirmă repornirea echipamentelor după finalizarea intervențiilor de mentenanță.',
        'ruta' => 'reluare-activitate',
    ],
];



$moduleMecanic = [
    [
        'titlu' => 'Inventar',
        'descriere' => 'Vezi piesele și scazi stocul folosit.',
        'ruta' => 'inventar',
        'departament' => 'Mentenanță',
    ],
    [
        'titlu' => 'Echipamente',
        'descriere' => 'Toate echipamentele cu starea lor: preiei sesizări și marchezi reparațiile.',
        'ruta' => 'echipamente',
        'departament' => 'Mentenanță',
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


        // Administratorul general: cele 4 module administrative și de supraveghere.
        'administrator_general' => [
            'eticheta' => 'Administrator general',
            'departamente' => [],
            'pagina_start' => 'panou',
            'module' => array_merge(
                $moduleAdministratorGeneral,
                $moduleAdministratorMentenanta,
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