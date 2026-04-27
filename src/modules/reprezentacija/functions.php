<?php
// src/modules/reprezentacija/functions.php

function getSezone($pdo) {
    return $pdo->query("SELECT * FROM sezone ORDER BY godina DESC")->fetchAll();
}

function getSveSezone($pdo) {
    return getSezone($pdo);
}

function getSezonaById($pdo, $id) {
    $stmt = $pdo->prepare("SELECT id, godina FROM sezone WHERE id = ? LIMIT 1");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function getAktivnaSezona($pdo) {
    $stmt = $pdo->query("SELECT * FROM sezone WHERE aktivna = 1 LIMIT 1");
    $sezona = $stmt->fetch();
    return $sezona ?: $pdo->query("SELECT * FROM sezone ORDER BY godina DESC LIMIT 1")->fetch();
}

/**
 * Dohvaća sve sportaše koji su u reprezentaciji.
 * Ako je $godina proslijeđena, filtrira po godini; inače vraća sve.
 */
function getSviSportasi($pdo, $godina = null, $status_filter = 'aktivan') {
    $statusWhere = '';
    if ($status_filter === 'aktivan') {
        $statusWhere = "AND s.status = 'aktivan'";
    } elseif ($status_filter === 'neaktivan') {
        $statusWhere = "AND s.status = 'neaktivan'";
    }

    if ($godina !== null) {
        $godina = preg_replace('/[^0-9]/', '', $godina);
        if (empty($godina)) {
            return [];
        }

        $sql = "
            SELECT
                s.*,
                GROUP_CONCAT(DISTINCT CONCAT(r.disciplina_id, ':', r.kategorija)
                    ORDER BY r.disciplina_id SEPARATOR '|') as reprezentacija_podaci,
                GROUP_CONCAT(DISTINCT r.id SEPARATOR '|') as reprezentacija_ids
            FROM sportasi s
            LEFT JOIN reprezentacija r ON s.id = r.sportas_id
                AND CAST(r.godina AS CHAR) = :godina1
            WHERE CAST(s.sezona AS CHAR) = :godina2 $statusWhere
            GROUP BY s.id
            ORDER BY s.prezime, s.ime
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':godina1' => (string)$godina,
            ':godina2' => (string)$godina
        ]);
    } else {
        // Bez filtra po godini — svi sportaši (čak i oni bez reprezentacije)
        $sql = "
            SELECT
                s.*,
                GROUP_CONCAT(DISTINCT CONCAT(r.disciplina_id, ':', r.kategorija)
                    ORDER BY r.disciplina_id SEPARATOR '|') as reprezentacija_podaci,
                GROUP_CONCAT(DISTINCT r.id SEPARATOR '|') as reprezentacija_ids
            FROM sportasi s
            LEFT JOIN reprezentacija r ON s.id = r.sportas_id
            WHERE 1=1 $statusWhere
            GROUP BY s.id
            ORDER BY s.prezime, s.ime
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute();
    }

    return $stmt->fetchAll();
}

function getSportasi($pdo, $disciplina_id, $sezona_godina, $samo_u_reprezentaciji = true) {
    $sezona_godina = preg_replace('/[^0-9]/', '', $sezona_godina);

    if ($samo_u_reprezentaciji) {
        $sql = "
            SELECT s.*, r.kategorija, r.id as reprezentacija_id
            FROM sportasi s
            INNER JOIN reprezentacija r ON s.id = r.sportas_id
                AND CAST(r.godina AS CHAR) = ? AND r.disciplina_id = ?
            WHERE CAST(s.sezona AS CHAR) = ? AND s.status = 'aktivan'
            ORDER BY s.prezime, s.ime
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$sezona_godina, $disciplina_id, $sezona_godina]);
    } else {
        $sql = "
            SELECT s.*, r.kategorija, r.id as reprezentacija_id
            FROM sportasi s
            LEFT JOIN reprezentacija r ON s.id = r.sportas_id
                AND CAST(r.godina AS CHAR) = ? AND r.disciplina_id = ?
            WHERE CAST(s.sezona AS CHAR) = ? AND s.status = 'aktivan'
            ORDER BY CASE WHEN r.id IS NOT NULL THEN 0 ELSE 1 END, s.prezime, s.ime
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$sezona_godina, $disciplina_id, $sezona_godina]);
    }

    return $stmt->fetchAll();
}

function getUspjesiSportasa($pdo, $sportas_id) {
    $stmt = $pdo->prepare("SELECT * FROM uspjesi WHERE sportas_id = ? ORDER BY datum DESC");
    $stmt->execute([$sportas_id]);
    return $stmt->fetchAll();
}

function getStatistika($pdo, $sezona_godina = null) {
    $stats = ['ukupno' => 0];

    if ($sezona_godina) {
        $sezona_godina = preg_replace('/[^0-9]/', '', $sezona_godina);
        $stmt = $pdo->prepare("
            SELECT COUNT(DISTINCT s.id)
            FROM sportasi s
            LEFT JOIN reprezentacija r ON s.id = r.sportas_id AND CAST(r.godina AS CHAR) = ?
            WHERE CAST(s.sezona AS CHAR) = ? AND s.status = 'aktivan'
        ");
        $stmt->execute([$sezona_godina, $sezona_godina]);
    } else {
        $stmt = $pdo->query("
            SELECT COUNT(DISTINCT s.id)
            FROM sportasi s
            WHERE s.status = 'aktivan'
        ");
    }

    $stats['ukupno'] = $stmt->fetchColumn();
    return $stats;
}

function getDokumenti($pdo) {
    $aktivna = getAktivnaSezona($pdo);
    $sezona_id = $aktivna['id'] ?? 0;

    $stmt = $pdo->prepare("
        SELECT * FROM dokumenti
        WHERE (datum_isteka >= CURDATE() OR datum_isteka IS NULL)
        AND sezona_id = ?
        ORDER BY CASE WHEN datum_isteka IS NULL THEN 1 ELSE 0 END, datum_isteka ASC
        LIMIT 10
    ");
    $stmt->execute([$sezona_id]);
    return $stmt->fetchAll();
}

function getObavijesti($pdo) {
    $aktivna = getAktivnaSezona($pdo);
    $sezona_id = $aktivna['id'] ?? 0;

    $stmt = $pdo->prepare("
        SELECT * FROM obavijesti
        WHERE sezona_id = ?
        ORDER BY datum_objave DESC
        LIMIT 5
    ");
    $stmt->execute([$sezona_id]);
    return $stmt->fetchAll();
}

function getUspjesi($pdo) {
    return $pdo->query("
        SELECT u.*, s.ime, s.prezime
        FROM uspjesi u
        LEFT JOIN sportasi s ON u.sportas_id = s.id
        ORDER BY u.datum DESC
        LIMIT 10
    ")->fetchAll();
}

function getSportasiPoKategoriji($pdo, $sezona_godina, $kategorija) {
    $svi = getSviSportasi($pdo, $sezona_godina);
    $rezultat = [];

    foreach ($svi as $s) {
        if (!empty($s['reprezentacija_podaci'])) {
            foreach (explode('|', $s['reprezentacija_podaci']) as $p) {
                [$disc_id, $kat] = explode(':', $p);
                if ($kat == $kategorija) {
                    $rezultat[] = $s;
                    break;
                }
            }
        }
    }

    return $rezultat;
}

/**
 * Dohvaća stručni stožer.
 * Ako je $godina proslijeđena, filtrira po godini; inače vraća sve zapise.
 */
function getStrucniStozer($pdo, $godina = null) {
    if ($godina !== null) {
        $godina = preg_replace('/[^0-9]/', '', $godina);

        $stmt = $pdo->prepare("
            SELECT ss.*
            FROM strucni_stozer ss
            INNER JOIN sezone s ON ss.sezona_id = s.id
            WHERE CAST(s.godina AS CHAR) = ?
            ORDER BY ss.prioritet ASC
        ");
        $stmt->execute([$godina]);
    } else {
        // Bez filtra — dohvati stožer aktivne sezone
        $aktivna = getAktivnaSezona($pdo);
        $sezona_id = $aktivna['id'] ?? 0;

        $stmt = $pdo->prepare("
            SELECT ss.*
            FROM strucni_stozer ss
            WHERE ss.sezona_id = ?
            ORDER BY ss.prioritet ASC
        ");
        $stmt->execute([$sezona_id]);
    }

    return $stmt->fetchAll();
}

function getStozerPozicije() {
    return [
        'Glavni izbornik',
        'Izbornik – Recurve Bow',
        'Izbornik – Compound',
        'Izbornik – Barebow',
        'Izbornik – Traditional/Longbow',
        'Trener za FIELD i 3D',
        'Fizioterapeut',
        'Sportski psiholog',
        'Serviser za lukove'
    ];
}

function getSportasiPoDisciplinama($pdo, $sezona_godina, $discipline_ids) {
    $rezultat = [];
    foreach ($discipline_ids as $disc_id) {
        $rezultat[$disc_id] = getSportasi($pdo, $disc_id, $sezona_godina);
    }
    return $rezultat;
}

function aktivirajSezonu($pdo, $sezona_id) {
    $pdo->exec("UPDATE sezone SET aktivna = 0");
    $pdo->prepare("UPDATE sezone SET aktivna = 1 WHERE id = ?")->execute([$sezona_id]);
}

function getMapaDisciplina() {
    return [
        4 => 'WA720',
        1 => 'WA INDOOR',
        7 => 'FIELD',
        6 => '3D'
    ];
}

function getSveKategorije() {
    return [
        'Seniori M', 'Seniori Ž',
        'Juniori U21 M', 'Juniori U21 Ž',
        'Kadeti U18 M', 'Kadeti U18 Ž',
        'Mlađi kadeti U15 M', 'Mlađi kadeti U15 Ž',
        'MIX Team (seniori)', 'MIX Team (U21)', 'MIX Team (U18)', 'MIX Team (U15)'
    ];
}

function getSviStilovi() {
    return ['Recurve Bow', 'Compound', 'Barebow', 'Traditional', 'Longbow'];
}

function debugReprezentacijaGodine($pdo) {
    $sql = "SELECT DISTINCT godina FROM reprezentacija ORDER BY godina";
    $stmt = $pdo->query($sql);
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

function debugSportasiSezone($pdo) {
    $sql = "SELECT DISTINCT sezona FROM sportasi WHERE sezona IS NOT NULL ORDER BY sezona";
    $stmt = $pdo->query($sql);
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

function dodajUReprezentaciju($pdo, $sportas_id, $godina, $disciplina_id, $kategorija) {
    $updateSportas = $pdo->prepare("UPDATE sportasi SET sezona = ? WHERE id = ?");
    $updateSportas->execute([$godina, $sportas_id]);

    $check = $pdo->prepare("
        SELECT id FROM reprezentacija
        WHERE sportas_id = ? AND CAST(godina AS CHAR) = ? AND disciplina_id = ?
    ");
    $check->execute([$sportas_id, $godina, $disciplina_id]);

    if ($check->fetch()) {
        $stmt = $pdo->prepare("
            UPDATE reprezentacija
            SET kategorija = ?
            WHERE sportas_id = ? AND CAST(godina AS CHAR) = ? AND disciplina_id = ?
        ");
        return $stmt->execute([$kategorija, $sportas_id, $godina, $disciplina_id]);
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO reprezentacija (sportas_id, godina, disciplina_id, kategorija)
            VALUES (?, ?, ?, ?)
        ");
        return $stmt->execute([$sportas_id, $godina, $disciplina_id, $kategorija]);
    }
}

function obrisiIzReprezentacije($pdo, $sportas_id, $godina, $disciplina_id = null) {
    $sql = "DELETE FROM reprezentacija WHERE sportas_id = ? AND CAST(godina AS CHAR) = ?";
    $params = [$sportas_id, $godina];

    if ($disciplina_id !== null) {
        $sql .= " AND disciplina_id = ?";
        $params[] = $disciplina_id;
    }

    $stmt = $pdo->prepare($sql);
    return $stmt->execute($params);
}