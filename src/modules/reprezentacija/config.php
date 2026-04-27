<?php
// Konfiguracija - mapiranja i konstante
// Osvježeno da koristi funkcije iz functions.php

// Ako funkcije već nisu učitane, učitaj ih
if (!function_exists('getMapaDisciplina')) {
    require_once __DIR__ . '/functions.php';
}

return [
    // Discipline - koristi funkciju za mapiranje
    'discipline' => function_exists('getMapaDisciplina') ? getMapaDisciplina() : [
        4 => 'WA720',
        1 => 'Dvoransko (WA INDOOR)',
        7 => 'FIELD',
        6 => '3D'
    ],
    
    // Kategorije - prošireno s MIX Teamovima
    'kategorije' => function_exists('getSveKategorije') ? getSveKategorije() : [
        'Seniori M',
        'Seniori Ž',
        'Juniori U21 M',
        'Juniori U21 Ž',
        'Kadeti U18 M',
        'Kadeti U18 Ž',
        'Mlađi kadeti U15 M',
        'Mlađi kadeti U15 Ž',
        'MIX Team (seniori)',
        'MIX Team (U21)',
        'MIX Team (U18)',
        'MIX Team (U15)'
    ],
    
    // Stilovi - koristi funkciju
    'stilovi' => function_exists('getSviStilovi') ? getSviStilovi() : [
        'Recurve Bow',
        'Compound',
        'Barebow',
        'Traditional',
        'Longbow'
    ],
    
    // Pozicije u stručnom stožeru - koristi funkciju
    'stozer_pozicije' => function_exists('getStozerPozicije') ? getStozerPozicije() : [
        'Glavni izbornik',
        'Izbornik – Recurve Bow',
        'Izbornik – Compound',
        'Izbornik – Barebow',
        'Izbornik – Traditional/Longbow',
        'Trener za FIELD i 3D',
        'Fizioterapeut',
        'Sportski psiholog',
        'Serviser za lukove'
    ],
    
    // Pomoćni naziv za stariji kod (ako negdje treba)
    'strucni_stozer' => function_exists('getStozerPozicije') ? 
        array_fill_keys(getStozerPozicije(), '') : 
        [
            'Glavni izbornik' => '',
            'Izbornik – Recurve Bow' => '',
            'Izbornik – Compound' => '',
            'Izbornik – Barebow' => '',
            'Izbornik – Traditional/Longbow' => '',
            'Trener za FIELD i 3D' => '',
            'Fizioterapeut' => '',
            'Sportski psiholog' => '',
            'Serviser za lukove' => ''
        ]
];