<?php
// sync_functions.php

/**
 * Dohvaća natjecanja za određenu godinu sa HSS API-ja
 */
function dohvatiNatjecanjaIzHssApi($godina) {
    $url = 'https://test.archery.hr/api/kalendar_public.php';
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode !== 200 || !$response) {
        error_log("HSS API greška: HTTP $httpCode");
        return [];
    }

    $data = json_decode($response, true);
    if (!$data || $data['status'] !== 'success') {
        error_log("HSS API greška: neispravan JSON");
        return [];
    }

    // Vrati samo natjecanja za traženu godinu
    return $data['natjecanja'][(string)$godina] ?? [];
}

/**
 * Sinkronizira natjecanja za određenu godinu (dodaje samo nova)
 */
function sinkronizirajNatjecanja($pdo, $godina) {
    $apiNatjecanja = dohvatiNatjecanjaIzHssApi($godina);
    if (empty($apiNatjecanja)) {
        return ['dodano' => 0, 'greska' => 'Nema podataka za ' . $godina];
    }

    // Dohvati postojeće api_id-eve iz baze za tu godinu
    $stmt = $pdo->prepare("SELECT api_id FROM natjecanja WHERE YEAR(datum_pocetka) = ? AND api_id IS NOT NULL");
    $stmt->execute([$godina]);
    $postojeciIdjevi = $stmt->fetchAll(PDO::FETCH_COLUMN);

    $dodano = 0;
    foreach ($apiNatjecanja as $apiNatjecanje) {
        $apiId = (string)$apiNatjecanje['id'];
        
        // Preskoči ako već postoji
        if (in_array($apiId, $postojeciIdjevi)) {
            continue;
        }

        // Pripremi podatke za insert
        $upit = $pdo->prepare("
            INSERT INTO natjecanja SET
                api_id = :api_id,
                naziv_turnira = :naziv_turnira,
                organizator = :organizator,
                mjesto = :mjesto,
                datum_pocetka = :datum_pocetka,
                datum_zavrsetka = :datum_zavrsetka,
                format_natjecanja = :format_natjecanja,
                status = :status,
                vidljivo = 1
        ");
        
        $upit->execute([
            ':api_id' => $apiId,
            ':naziv_turnira' => $apiNatjecanje['naziv_turnira'],
            ':organizator' => $apiNatjecanje['organizator'],
            ':mjesto' => $apiNatjecanje['mjesto'],
            ':datum_pocetka' => $apiNatjecanje['datum_pocetka'],
            ':datum_zavrsetka' => $apiNatjecanje['datum_zavrsetka'],
            ':format_natjecanja' => $apiNatjecanje['format_natjecanja'],
            ':status' => $apiNatjecanje['status']
        ]);
        
        $dodano++;
    }

    return ['dodano' => $dodano, 'greska' => null];
}
?>