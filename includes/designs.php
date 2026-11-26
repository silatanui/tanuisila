<?php
declare(strict_types=1);

/**
 * Graphic design showcase helpers and schema bootstrap.
 */
function ensureGraphicDesignsTable(PDO $pdo): void
{
    static $ready = false;
    if ($ready) {
        return;
    }
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS graphic_designs (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            title VARCHAR(255) NOT NULL,
            category VARCHAR(80) NOT NULL DEFAULT 'Graphic Design',
            tools VARCHAR(255) DEFAULT NULL,
            client_or_context VARCHAR(160) DEFAULT NULL,
            description TEXT DEFAULT NULL,
            image VARCHAR(512) NOT NULL,
            external_url VARCHAR(512) DEFAULT NULL,
            sort_order INT NOT NULL DEFAULT 0,
            is_featured TINYINT(1) NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_featured_sort (is_featured, sort_order, id),
            KEY idx_category (category)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    $ready = true;
}

/**
 * @return list<array<string, mixed>>
 */
function fetchGraphicDesigns(PDO $pdo): array
{
    try {
        ensureGraphicDesignsTable($pdo);
        $stmt = $pdo->query('SELECT * FROM graphic_designs ORDER BY is_featured DESC, sort_order DESC, id DESC');
        return $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
    } catch (Throwable $e) {
        return [];
    }
}

/**
 * Number of published designs. Used to decide whether the public gallery is visible.
 */
function graphicDesignsCount(PDO $pdo): int
{
    try {
        ensureGraphicDesignsTable($pdo);
        return (int) $pdo->query('SELECT COUNT(*) FROM graphic_designs')->fetchColumn();
    } catch (Throwable $e) {
        return 0;
    }
}

/**
 * Application base path (without a trailing slash), mirroring appBasePath() in public/header.php.
 * Kept separate so it can be used before the header is rendered.
 */
function designsAppBase(): string
{
    $dir = str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php')));
    $dir = rtrim($dir, '/');
    if (substr($dir, -7) === '/public') {
        $dir = substr($dir, 0, -7);
    }
    return ($dir === '' || $dir === '.') ? '' : $dir;
}

function designResolveImageUrl(string $rawImage, bool $forAdmin = false): string
{
    $raw = trim($rawImage);
    if ($raw === '') {
        return '';
    }
    if (preg_match('#^https?://#i', $raw)) {
        return $raw;
    }
    if (strpos($raw, '/') === 0) {
        return function_exists('portfolioAssetUrl') && !$forAdmin ? portfolioAssetUrl($raw) : $raw;
    }
    if (str_starts_with($raw, 'assets/')) {
        return $forAdmin ? '../' . $raw : (function_exists('appUrl') ? appUrl($raw) : $raw);
    }
    $rel = 'assets/images/designs/' . $raw;
    if ($forAdmin) {
        return '../' . $rel;
    }
    return function_exists('appUrl') ? appUrl($rel) : $rel;
}
