<?php
/**
 * Dinamik sitemap.xml - Google için optimize
 * .htaccess ile sitemap.xml isteği bu dosyaya yönlendirilir
 */
header("Content-Type: application/xml; charset=utf-8");

require_once __DIR__ . '/app/database.php';
require_once __DIR__ . '/app/models/CategoryModel.php';
require_once __DIR__ . '/app/models/ProductModel.php';

define('SITE_ID', 3);
$database = new Database();
$db = $database->getConnection();

$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$basePath = str_replace('sitemap.php', '', $_SERVER['SCRIPT_NAME']);
$basePath = rtrim($basePath, '/');
$baseUrl = $protocol . '://' . $host . $basePath;

$today = date('Y-m-d');

$catModel = new CategoryModel($db, 'tr', 'tr', SITE_ID);
$prodModel = new ProductModel($db, 'tr', 'tr', SITE_ID);

// Tüm kategoriler (slug) - getTreeByParentId(0) ile ana + alt kategoriler
$catTree = $catModel->getTreeByParentId(0);
$categorySlugs = [];
$collectSlugs = function ($nodes) use (&$collectSlugs, &$categorySlugs) {
    foreach ($nodes as $n) {
        if (!empty($n['slug'])) {
            $categorySlugs[] = $n['slug'];
        }
        if (!empty($n['children'])) {
            $collectSlugs($n['children']);
        }
    }
};
$collectSlugs($catTree);

// Tüm ürünler
$products = $prodModel->getAll(SITE_ID, 10000);
$productSlugs = array_filter(array_column($products, 'slug'));

echo '<?xml version="1.0" encoding="UTF-8"?>';
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';

// Ana sayfa
echo "<url>";
echo "<loc>" . htmlspecialchars($baseUrl) . "</loc>";
echo "<lastmod>{$today}</lastmod>";
echo "<changefreq>daily</changefreq>";
echo "<priority>1.0</priority>";
echo "</url>";

// Kategoriler
foreach ($categorySlugs as $slug) {
    echo "<url>";
    echo "<loc>" . htmlspecialchars($baseUrl . '/' . $slug) . "</loc>";
    echo "<lastmod>{$today}</lastmod>";
    echo "<changefreq>weekly</changefreq>";
    echo "<priority>0.8</priority>";
    echo "</url>";
}

// Ürünler
foreach ($productSlugs as $slug) {
    echo "<url>";
    echo "<loc>" . htmlspecialchars($baseUrl . '/' . $slug) . "</loc>";
    echo "<lastmod>{$today}</lastmod>";
    echo "<changefreq>weekly</changefreq>";
    echo "<priority>0.6</priority>";
    echo "</url>";
}

echo '</urlset>';
