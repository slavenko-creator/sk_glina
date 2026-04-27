<?php
// src/modules/includes/news_functions.php

/**
 * Obrada filtera iz GET-a
 */
function processFilters(array $get): array
{
    return [
        'status'   => $get['status']   ?? '',
        'category' => $get['category'] ?? '',
        'search'   => $get['search']   ?? ''
    ];
}

/**
 * Dohvat vijesti za admin tablicu + statistika + kategorije
 */
function getNewsData(PDO $pdo, array $filters): array
{
    $where  = [];
    $params = [];

    if ($filters['status']) {
        $where[] = "status = :status";
        $params[':status'] = $filters['status'];
    }

    if ($filters['category']) {
        $where[] = "category LIKE :category";
        $params[':category'] = '%' . $filters['category'] . '%';
    }

    if ($filters['search']) {
        $where[] = "(title LIKE :search OR summary LIKE :search OR content LIKE :search)";
        $params[':search'] = '%' . $filters['search'] . '%';
    }

    $whereSQL = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    // GLAVNI UPIT – SVI STUPCI KOJI SE KORISTE U ADMINU
    $stmt = $pdo->prepare("
        SELECT 
            id,
            title,
            summary,
            status,
            category,
            image,
            featured_image,
            created_at
        FROM news
        $whereSQL
        ORDER BY created_at DESC
    ");
    $stmt->execute($params);
    $news_list = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // KATEGORIJE (za filter + select)
    $categories = [];
    $catStmt = $pdo->query("
        SELECT DISTINCT category 
        FROM news 
        WHERE category IS NOT NULL AND category != ''
        ORDER BY category ASC
    ");
    while ($row = $catStmt->fetch(PDO::FETCH_ASSOC)) {
        $categories[] = $row['category'];
    }

    // STATISTIKA
    $stats = [
        'total'     => count($news_list),
        'published' => count(array_filter($news_list, fn($n) => $n['status'] === 'published')),
        'draft'     => count(array_filter($news_list, fn($n) => $n['status'] === 'draft'))
    ];

    return [
        'news_list'   => $news_list,
        'categories'  => $categories,
        'stats'       => $stats,
        'total_news'  => $stats['total'],
        'total_pages' => 1
    ];
}

/**
 * Dohvat jedne vijesti (EDIT MODAL)
 */
function getNewsById(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare("
        SELECT 
            id,
            title,
            summary,
            content,
            status,
            category,
            image,
            featured_image
        FROM news
        WHERE id = :id
        LIMIT 1
    ");
    $stmt->execute([':id' => $id]);

    $news = $stmt->fetch(PDO::FETCH_ASSOC);
    return $news ?: null;
}

/**
 * Ažurira postojeću vijest
 */
function updateNews(PDO $pdo, int $id, array $data): bool
{
    try {
        $stmt = $pdo->prepare("
            UPDATE news SET
                title = :title,
                summary = :summary,
                content = :content,
                status = :status,
                category = :category,
                updated_at = NOW()
            WHERE id = :id
        ");
        
        return $stmt->execute([
            ':id' => $id,
            ':title' => $data['title'],
            ':summary' => $data['summary'] ?? null,
            ':content' => $data['content'],
            ':status' => $data['status'] ?? 'draft',
            ':category' => $data['category'] ?? null
        ]);
        
    } catch (PDOException $e) {
        error_log("updateNews error: " . $e->getMessage());
        return false;
    }
}

/**
 * Briše vijest
 */
function deleteNews(PDO $pdo, int $id): bool
{
    try {
        $stmt = $pdo->prepare("DELETE FROM news WHERE id = :id");
        return $stmt->execute([':id' => $id]);
        
    } catch (PDOException $e) {
        error_log("deleteNews error: " . $e->getMessage());
        return false;
    }
}

/**
 * Kreira novu vijest
 */
function createNews(PDO $pdo, array $data): ?int
{
    try {
        $stmt = $pdo->prepare("
            INSERT INTO news (
                title, 
                summary, 
                content, 
                status, 
                category, 
                created_at, 
                updated_at
            ) VALUES (
                :title, 
                :summary, 
                :content, 
                :status, 
                :category, 
                NOW(), 
                NOW()
            )
        ");
        
        $stmt->execute([
            ':title' => $data['title'],
            ':summary' => $data['summary'] ?? null,
            ':content' => $data['content'],
            ':status' => $data['status'] ?? 'draft',
            ':category' => $data['category'] ?? null
        ]);
        
        return (int)$pdo->lastInsertId();
        
    } catch (PDOException $e) {
        error_log("createNews error: " . $e->getMessage());
        return null;
    }
}