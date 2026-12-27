<?php
declare(strict_types=1);

/** FlashFood local-only Pixabay photo review/import utility. Do not deploy. */
session_start();
require_once __DIR__ . '/src/bootstrap.php';

if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    http_response_code(403);
    exit('Local access only.');
}

const IMAGE_DIR = __DIR__ . '/Style/Images/products';
const PIXABAY_API = 'https://pixabay.com/api/';

function esc(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function apiKey(): string {
    $path = __DIR__ . '/.env.local';
    if (!is_file($path)) throw new RuntimeException('Missing .env.local');
    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        if (preg_match('/^\s*PIXABAY_API_KEY\s*=\s*(.*?)\s*$/', $line, $m)) {
            $key = trim($m[1], " \t\"'");
            if ($key !== '') return $key;
        }
    }
    throw new RuntimeException('PIXABAY_API_KEY missing from .env.local');
}
function productsWithoutImages(mysqli $db): array {
    $rows = $db->query("SELECT id, title FROM proudkt WHERE image IS NULL OR TRIM(image) = '' ORDER BY id");
    if (!$rows) throw new RuntimeException('Cannot read products.');
    $out = [];
    foreach ($rows->fetch_all(MYSQLI_ASSOC) as $r) $out[(int)$r['id']] = $r['title'];
    return $out;
}

/** Product-specific searches prevent ambiguous results (e.g. salmon -> bear). */
function searchQueries(string $title): array {
    $rules = [
        'Vegetable Box' => ['mixed fresh vegetables basket', 'assorted vegetables'],
        'Sushi' => ['sushi platter', 'sushi rolls'],
        'Salmon Poke' => ['salmon poke bowl', 'poke bowl salmon'],
        'Tofu Poke' => ['tofu poke bowl', 'tofu rice bowl'],
        'Beef Ramen' => ['beef ramen noodles', 'ramen soup beef'],
        'Veggie Ramen' => ['vegetarian ramen noodles', 'vegetable ramen'],
        'Chicken Gyoza' => ['gyoza dumplings', 'japanese dumplings'],
        'Ebi Tempura' => ['shrimp tempura', 'fried shrimp tempura'],
        'Tuna Sashimi' => ['tuna sashimi', 'raw tuna slices'],
        'Teriyaki Chicken' => ['teriyaki chicken rice bowl', 'chicken teriyaki'],
        'Veggie Udon' => ['udon noodles vegetables', 'udon soup'],
        'Banana' => ['yellow bananas fruit', 'ripe bananas'],
        'Eggs' => ['raw eggs carton', 'chicken eggs'],
        'Chicken Thighs' => ['raw chicken thighs meat', 'raw chicken thighs'],
        'Ground Beef' => ['raw ground beef meat', 'minced beef raw'],
        'Salmon Fillet' => ['raw salmon fillet fish', 'fresh salmon fillet'],
        'Rye Bread' => ['rye bread loaf', 'sliced rye bread'],
        'Yoghurt' => ['plain yogurt bowl', 'natural yogurt'],
        'Chicken Meat & Skin' => ['raw chicken skin meat', 'raw chicken pieces'],
        'Chicken Meat' => ['raw chicken breast meat', 'raw chicken fillet'],
        'Turkey Meat' => ['raw turkey breast meat', 'raw turkey fillet'],
    ];
    foreach ($rules as $name => $queries) {
        if (stripos($title, $name) !== false) return $queries;
    }
    $clean = preg_replace('/\b\d+(?:[.,]\d+)?\s*(?:kg|g|pcs|stk)\b/i', '', $title);
    $clean = preg_replace('/\b(?:organic|free-range|wholegrain|øko)\b/i', '', $clean);
    return [trim(preg_replace('/\s+/', ' ', $clean))];
}
function pixabay(string $query): array {
    $url = PIXABAY_API . '?' . http_build_query([
        'key' => apiKey(), 'q' => $query, 'image_type' => 'photo',
        'safesearch' => 'true', 'per_page' => 30,
    ]);
    $ch = curl_init($url);
    if (!$ch) throw new RuntimeException('Cannot initialize cURL');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_TIMEOUT => 20, CURLOPT_USERAGENT => 'FlashFoodStudentProject/1.0',
    ]);
    $raw = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if (!is_string($raw) || $status !== 200) {
        throw new RuntimeException("Pixabay API error (HTTP $status). Check API limits/key.");
    }
    $json = json_decode($raw, true);
    if (!is_array($json) || !isset($json['hits']) || !is_array($json['hits'])) {
        throw new RuntimeException('Unexpected Pixabay response.');
    }
    return $json['hits'];
}
function suggestions(array $queries): array {
    $found = [];
    foreach (array_unique(array_filter(array_map('trim', $queries))) as $q) {
        foreach (pixabay($q) as $hit) {
            $id = (int)($hit['id'] ?? 0);
            $url = (string)($hit['webformatURL'] ?? '');
            if ($id < 1 || !$url || empty($hit['pageURL'])) continue;
            $found[$id] = [
                'id' => $id, 'url' => $url,
                'source' => (string)$hit['pageURL'],
                'author' => (string)($hit['user'] ?? 'Unknown'),
                'tags' => (string)($hit['tags'] ?? ''),
            ];
            if (count($found) >= 6) break 2;
        }
    }
    return array_values($found);
}
/** Download only HTTPS Pixabay images, with explicit validated redirects. */
function download(string $url): string {
    for ($redirect = 0; $redirect <= 3; $redirect++) {
        $parts = parse_url($url);
        $host = strtolower((string)($parts['host'] ?? ''));
        $scheme = strtolower((string)($parts['scheme'] ?? ''));
        $allowed = in_array($host, ['cdn.pixabay.com', 'pixabay.com', 'www.pixabay.com'], true);
        if ($scheme !== 'https' || !$allowed || isset($parts['user']) || isset($parts['pass'])) {
            throw new RuntimeException('Unexpected image URL host: ' . $host);
        }
        $ch = curl_init($url);
        if ($ch === false) throw new RuntimeException('Cannot initialize image download.');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_MAXFILESIZE => 5000000,
            CURLOPT_USERAGENT => 'FlashFoodStudentProject/1.0',
            CURLOPT_HTTPHEADER => ['Accept: image/jpeg,image/png,image/webp,image/*;q=0.8'],
        ]);
        $bytes = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        $location = (string)curl_getinfo($ch, CURLINFO_REDIRECT_URL);
        curl_close($ch);
        if (in_array($status, [301, 302, 303, 307, 308], true)) {
            if ($location === '') throw new RuntimeException("HTTP $status redirect without location.");
            $url = $location;
            continue;
        }
        if (!is_string($bytes) || $status !== 200) {
            throw new RuntimeException("HTTP $status" . ($error !== '' ? ': ' . $error : ''));
        }
        if ($bytes === '' || strlen($bytes) > 5000000) {
            throw new RuntimeException('Empty image or image exceeds 5 MB.');
        }
        return $bytes;
    }
    throw new RuntimeException('Too many image redirects.');
}

$db = DatabaseConnection::open();
$missing = productsWithoutImages($db);
$_SESSION['pixabay_csrf'] ??= bin2hex(random_bytes(24));
$_SESSION['pixabay_suggestions'] ??= [];
$csrf = $_SESSION['pixabay_csrf'];
$notice = [];
$errors = [];
$action = (string)($_POST['action'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST' &&
    !hash_equals($csrf, (string)($_POST['csrf'] ?? ''))) {
    http_response_code(403);
    exit('Invalid form token.');
}

if ($action === 'search_all') {
    $_SESSION['pixabay_suggestions'] = [];
    foreach ($missing as $id => $title) {
        try {
            $_SESSION['pixabay_suggestions'][$id] = [
                'title' => $title,
                'images' => suggestions(searchQueries($title)),
            ];
        } catch (RuntimeException $e) {
            $errors[] = "$title: " . $e->getMessage();
            // Stop after an API error rather than hammering the endpoint.
            break;
        }
    }
    $notice[] = 'Search completed. Review images before saving.';
}

if ($action === 'search_one') {
    $id = (int)($_POST['product_id'] ?? 0);
    $query = trim((string)($_POST['query'] ?? ''));
    if (isset($missing[$id]) && $query !== '' && mb_strlen($query) <= 100) {
        try {
            $_SESSION['pixabay_suggestions'][$id] = [
                'title' => $missing[$id],
                'images' => suggestions([$query]),
            ];
            $notice[] = 'Updated suggestions for ' . $missing[$id];
        } catch (RuntimeException $e) {
            $errors[] = $e->getMessage();
        }
    }
}

if ($action === 'save') {
    $selected = $_POST['selected'] ?? [];
    if (!is_array($selected)) $selected = [];
    $saved = 0;
    foreach ($selected as $id => $photoId) {
        $id = (int)$id;
        $photoId = (int)$photoId;
        if (!isset($missing[$id], $_SESSION['pixabay_suggestions'][$id])) continue;
        $images = $_SESSION['pixabay_suggestions'][$id]['images'];
        $photo = null;
        foreach ($images as $candidate) {
            if ($candidate['id'] === $photoId) { $photo = $candidate; break; }
        }
        if (!$photo) continue;
        try {
            $bytes = download($photo['url']);
        } catch (RuntimeException $e) {
            $errors[] = "Product $id: download failed (" . $e->getMessage() . ")";
            continue;
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->buffer($bytes);
        $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        if (!isset($extensions[$mime])) { $errors[] = "Product $id: invalid image"; continue; }
        if (!is_dir(IMAGE_DIR) && !mkdir(IMAGE_DIR, 0755, true) && !is_dir(IMAGE_DIR)) {
            $errors[] = 'Could not create image directory'; break;
        }
        $filename = "product_$id." . $extensions[$mime];
        $path = IMAGE_DIR . '/' . $filename;
        $meta = IMAGE_DIR . "/product_$id.json";
        if (file_exists($path) || file_exists($meta)) {
            $errors[] = "Product $id: filename already exists"; continue;
        }
        if (file_put_contents($path, $bytes, LOCK_EX) === false) {
            $errors[] = "Product $id: could not save image"; continue;
        }
        $credit = [
            'product_id' => $id, 'provider' => 'Pixabay',
            'author' => $photo['author'], 'source' => $photo['source'],
            'license_note' => 'Review Pixabay Content License and API terms before deployment',
        ];
        if (file_put_contents($meta, json_encode($credit, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX) === false) {
            unlink($path);
            $errors[] = "Product $id: could not save attribution"; continue;
        }
        $stmt = $db->prepare("UPDATE proudkt SET image = ? WHERE id = ? AND (image IS NULL OR TRIM(image) = '')");
        $stmt->bind_param('si', $filename, $id);
        $ok = $stmt->execute() && $stmt->affected_rows === 1;
        $stmt->close();
        if (!$ok) {
            unlink($path); unlink($meta);
            $errors[] = "Product $id: database update failed"; continue;
        }
        unset($_SESSION['pixabay_suggestions'][$id]);
        $saved++;
    }
    $notice[] = "$saved images saved successfully.";
    $missing = productsWithoutImages($db);
}
$results = $_SESSION['pixabay_suggestions'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>FlashFood - Pixabay image manager</title>
<style>
*{box-sizing:border-box}body{font-family:Arial,sans-serif;background:#f8f7f2;color:#153e30;margin:0;padding:24px}
main{max-width:1180px;margin:auto}h1{font-size:28px}.panel{background:white;border-radius:16px;padding:22px;margin:20px 0}
button{border:0;border-radius:9px;background:#245b43;color:white;padding:12px 18px;cursor:pointer;font:inherit}
input[type=search]{padding:11px;border:1px solid #cbd5cc;border-radius:8px;max-width:100%;width:260px}
.product{padding:24px 0;border-bottom:1px solid #e4e8e2}.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(170px,1fr));gap:14px}
.option{border:1px solid #e0e7df;border-radius:12px;padding:10px;display:block}.option:has(input:checked){border-color:#245b43;background:#edf5ee}
.option img{width:100%;height:165px;object-fit:cover;border-radius:9px}.option small{display:block;margin-top:7px;color:#64746a;overflow-wrap:anywhere}
.option a{color:#245b43}.search-row{display:flex;gap:8px;flex-wrap:wrap;margin:12px 0 18px}.success{color:#236f4b}.error{color:#a04432}
.save{position:sticky;bottom:8px;background:white;padding:15px;border-radius:12px;box-shadow:0 3px 20px #0002}
</style>
</head>
<body><main>
<h1>FlashFood - Product Image Manager</h1>
<p>Pixabay photo suggestions. Review carefully; never approve an unrelated image.</p>
<div class="panel">
<h2><?= count($missing) ?> products missing images</h2>
<form method="post">
<input type="hidden" name="csrf" value="<?= esc($csrf) ?>">
<input type="hidden" name="action" value="search_all">
<button type="submit">Find images automatically</button>
</form>
</div>
<?php foreach ($notice as $m): ?><p class="success"><?= esc($m) ?></p><?php endforeach; ?>
<?php foreach ($errors as $m): ?><p class="error"><?= esc($m) ?></p><?php endforeach; ?>
<?php if ($results): ?>
<div class="panel">
<h2>Review suggestions</h2>
<p>Choose at most one photo per product. Leave products unselected if none fit.</p>
<?php foreach ($results as $id => $item): ?>
<?php if (!isset($missing[(int)$id])) continue; ?>
<section class="product">
<h3><?= esc($item['title']) ?></h3>
<form method="post" class="search-row">
<input type="hidden" name="csrf" value="<?= esc($csrf) ?>">
<input type="hidden" name="action" value="search_one">
<input type="hidden" name="product_id" value="<?= (int)$id ?>">
<input type="search" name="query" placeholder="Try a different search" required maxlength="100">
<button type="submit">Search again</button>
</form>
<?php if (empty($item['images'])): ?><p class="error">No matching photos found. Try a different search.</p><?php endif; ?>
<div class="grid">
<?php foreach ($item['images'] as $photo): ?>
<label class="option">
<img src="<?= esc($photo['url']) ?>" alt="Photo suggestion for <?= esc($item['title']) ?>" loading="lazy">
<div><input type="radio" name="selected[<?= (int)$id ?>]" value="<?= (int)$photo['id'] ?>" form="save-images"> Select this image</div>
<small>Photo by <?= esc($photo['author']) ?></small>
<small><?= esc($photo['tags']) ?></small>
<small><a href="<?= esc($photo['source']) ?>" target="_blank" rel="noopener noreferrer" onclick="event.stopPropagation()">View on Pixabay</a></small>
</label>
<?php endforeach; ?>
</div>
</section>
<?php endforeach; ?>
</div>
<form method="post" id="save-images" class="save">
<input type="hidden" name="csrf" value="<?= esc($csrf) ?>">
<input type="hidden" name="action" value="save">
<button type="submit">Download approved images</button>
</form>
<?php endif; ?>
<p>Images from <a href="https://pixabay.com/" target="_blank" rel="noopener noreferrer">Pixabay</a>. Check usage and storage terms before publishing.</p>
</main></body></html>
