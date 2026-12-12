<?php
/**
 * One-time product importer. Run from the terminal, never from the browser:
 *   C:\xampp\php\php.exe database\import_products.php
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

set_time_limit(0);
require_once __DIR__ . '/../core/Database.php';

const API_URL      = 'https://dummyjson.com/products/category/';
const USD_TO_PKR   = 280;
const PER_CATEGORY = 5;
const MAX_IMAGES   = 4;

$categories = [
    'mens-shirts'     => "Men's Shirts",
    'womens-dresses'  => "Women's Dresses",
    'mens-shoes'      => "Men's Shoes",
    'womens-bags'     => "Women's Bags",
    'smartphones'     => 'Smartphones',
    'laptops'         => 'Laptops',
    'sunglasses'      => 'Sunglasses',
    'furniture'       => 'Furniture',
];

function slugify(string $text): string
{
    $slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($text)), '-');

    return $slug !== '' ? $slug : 'product';
}

function round_to_ten(float $value): float
{
    return round($value / 10) * 10;
}

function http_get(string $url): ?string
{
    if (function_exists('curl_init')) {
        $ch   = curl_init($url);
        $ca   = dirname(PHP_BINARY, 2) . '/apache/bin/curl-ca-bundle.crt';
        $opts = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_USERAGENT      => 'SmartShop-Importer',
        ];
        if (is_file($ca)) {
            $opts[CURLOPT_CAINFO] = $ca;
        }
        curl_setopt_array($ch, $opts);
        $body = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        return ($body !== false && $code === 200) ? $body : null;
    }

    $context = stream_context_create(['http' => ['timeout' => 30, 'user_agent' => 'SmartShop-Importer']]);
    $body    = @file_get_contents($url, false, $context);

    return $body === false ? null : $body;
}

// Tasveer download karke jaanchna aur random naam se save karna
function save_image(string $url, string $dir): ?string
{
    if (!preg_match('#^https://[a-z0-9.-]+/#i', $url)) {
        return null;
    }

    $data = http_get($url);
    if ($data === null || strlen($data) < 500 || strlen($data) > 2097152) {
        return null;
    }

    $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $mime  = (new finfo(FILEINFO_MIME_TYPE))->buffer($data);
    if (!isset($types[$mime])) {
        return null;
    }

    $name = bin2hex(random_bytes(16)) . '.' . $types[$mime];

    return file_put_contents($dir . '/' . $name, $data) !== false ? $name : null;
}

// ---------- Tayyari ----------
$root       = dirname(__DIR__);
$uploadBase = $root . '/public/uploads';

foreach (['products', 'categories'] as $folder) {
    if (!is_dir("$uploadBase/$folder")) {
        mkdir("$uploadBase/$folder", 0755, true);
    }
}

$guard = $uploadBase . '/.htaccess';
if (!is_file($guard)) {
    file_put_contents($guard, "<FilesMatch \"\\.(php|phtml|phar)$\">\n    Require all denied\n</FilesMatch>\n");
}

$db      = Database::connect();
$added   = 0;
$skipped = 0;
$order   = 0;

// ---------- Import ----------
foreach ($categories as $apiSlug => $catName) {
    echo "\n== {$catName} ==\n";
    $order++;

    $stmt = $db->prepare('SELECT id, image FROM categories WHERE slug = ?');
    $stmt->execute([$apiSlug]);
    $cat = $stmt->fetch();

    if (!$cat) {
        $db->prepare('INSERT INTO categories (name, slug, display_order, status) VALUES (?, ?, ?, 1)')
           ->execute([$catName, $apiSlug, $order]);
        $cat = ['id' => (int) $db->lastInsertId(), 'image' => null];
    }
    $catId = (int) $cat['id'];

    $body = http_get(API_URL . $apiSlug . '?limit=' . PER_CATEGORY);
    $json = $body !== null ? json_decode($body, true) : null;

    if (!is_array($json) || empty($json['products'])) {
        echo "  Could not fetch this category. Skipped.\n";
        continue;
    }

    $firstImage = null;

    foreach (array_values($json['products']) as $i => $p) {
        $title = mb_substr(trim((string) ($p['title'] ?? '')), 0, 200);

        $sku = trim(preg_replace('/[^A-Za-z0-9._-]+/', '-', (string) ($p['sku'] ?? '')), '-');
        if (strlen($sku) < 2) {
            $sku = strtoupper(substr($apiSlug, 0, 3)) . '-' . (int) ($p['id'] ?? $i);
        }
        $sku = substr($sku, 0, 50);

        $usd   = (float) ($p['price'] ?? 0);
        $price = round_to_ten($usd * USD_TO_PKR);

        if ($title === '' || $price <= 0) {
            continue;
        }

        $check = $db->prepare('SELECT COUNT(*) FROM products WHERE sku = ?');
        $check->execute([$sku]);
        if ((int) $check->fetchColumn() > 0) {
            echo "  Already exists, skipped: {$title}\n";
            $skipped++;
            continue;
        }

        $percent  = (float) ($p['discountPercentage'] ?? 0);
        $sale     = round_to_ten($price * (1 - $percent / 100));
        $discount = ($percent >= 1 && $sale > 0 && $sale < $price) ? $sale : null;

        $base = slugify($title);
        $slug = $base;
        $n    = 2;
        $slugCheck = $db->prepare('SELECT COUNT(*) FROM products WHERE slug = ?');
        while (true) {
            $slugCheck->execute([$slug]);
            if ((int) $slugCheck->fetchColumn() === 0) {
                break;
            }
            $slug = $base . '-' . $n++;
        }

        $description = trim((string) ($p['description'] ?? ''));
        $saved       = [];

        try {
            $db->beginTransaction();

            $db->prepare(
                'INSERT INTO products
                   (category_id, name, slug, sku, short_description, description, price, discount_price,
                    stock_quantity, is_featured, is_best_seller, views, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)'
            )->execute([
                $catId,
                $title,
                $slug,
                $sku,
                $description !== '' ? mb_substr($description, 0, 160) : null,
                $description !== '' ? $description : null,
                $price,
                $discount,
                max(0, min(999999, (int) ($p['stock'] ?? 0))),
                $i < 2 ? 1 : 0,
                ($i >= 1 && $i < 3) ? 1 : 0,
                random_int(20, 500),
            ]);
            $productId = (int) $db->lastInsertId();

            $urls = array_values(array_filter((array) ($p['images'] ?? []), 'is_string'));
            $urls = array_slice($urls, 0, MAX_IMAGES);
            if (!$urls && !empty($p['thumbnail']) && is_string($p['thumbnail'])) {
                $urls = [$p['thumbnail']];
            }

            $imgInsert = $db->prepare(
                'INSERT INTO product_images (product_id, image_path, is_primary, display_order) VALUES (?, ?, ?, ?)'
            );
            foreach ($urls as $url) {
                $file = save_image($url, $uploadBase . '/products');
                if ($file === null) {
                    continue;
                }
                $saved[] = $file;
                $imgInsert->execute([$productId, $file, count($saved) === 1 ? 1 : 0, count($saved)]);
            }

            $specRows = [
                'Brand'         => $p['brand'] ?? null,
                'Warranty'      => $p['warrantyInformation'] ?? null,
                'Shipping'      => $p['shippingInformation'] ?? null,
                'Return policy' => $p['returnPolicy'] ?? null,
            ];
            $specInsert = $db->prepare(
                'INSERT INTO product_specs (product_id, spec_name, spec_value, display_order) VALUES (?, ?, ?, ?)'
            );
            $s = 0;
            foreach ($specRows as $name => $value) {
                if (is_string($value) && trim($value) !== '') {
                    $specInsert->execute([$productId, $name, mb_substr(trim($value), 0, 255), $s++]);
                }
            }

            $db->commit();
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            foreach ($saved as $file) {
                @unlink($uploadBase . '/products/' . $file);
            }
            echo "  Failed: {$title} ({$e->getMessage()})\n";
            continue;
        }

        if ($firstImage === null && $saved) {
            $firstImage = $saved[0];
        }

        $added++;
        echo "  Added: {$title} | {$sku} | " . count($saved) . " image(s)\n";
    }

    // Category ki tasveer: pehle product ki pehli tasveer ki copy
    if ($firstImage !== null && empty($cat['image'])) {
        $ext     = pathinfo($firstImage, PATHINFO_EXTENSION);
        $catFile = bin2hex(random_bytes(16)) . '.' . $ext;

        if (copy("$uploadBase/products/$firstImage", "$uploadBase/categories/$catFile")) {
            $db->prepare('UPDATE categories SET image = ? WHERE id = ?')->execute([$catFile, $catId]);
        }
    }
}

echo "\nDone. {$added} product(s) added, {$skipped} skipped.\n";