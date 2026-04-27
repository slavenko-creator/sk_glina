<?php
// /var/www/html/hss-web/news.php

// Učitaj PDO konekciju iz config mape
require_once __DIR__ . '/config/database.php';

/**
 * Dohvat objavljenih vijesti za naslovnicu
 * - zadnje 3 vijesti
 * - sortirano po datumu
 */
function getPublishedNews(PDO $pdo, int $limit = 3): array
{
    $sql = "
        SELECT
            id,
            title,
            summary,
            content,
            created_at
        FROM news
        WHERE
            (
                (status = 'published')
                OR
                (published = 1)
            )
        ORDER BY created_at DESC
        LIMIT :limit
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll();
}

// Ovdje možeš dodati i druge funkcije za vijesti