<?php
// PIB-aware fake news checker
header('Content-Type: application/json; charset=utf-8');

if (strtolower($_SERVER['REQUEST_METHOD']) !== 'post') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

$raw = file_get_contents('php://input');
$req = json_decode($raw, true);
$claim = trim($req['claim'] ?? '');
$source_url = trim($req['source_url'] ?? '');
$fetch_full = !empty($req['fetch_full']) || !empty($req['use_full']);
$use_nlp = !empty($req['use_nlp']);
if (!$claim && !$source_url) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Missing claim or source_url']);
    exit;
}

// load PIB config
$pib = [];
if (file_exists(__DIR__ . '/config/pib.php')) $pib = include __DIR__ . '/config/pib.php';
$feeds = $pib['feeds'] ?? [];
$ttl = $pib['cache_ttl'] ?? 300;

$cacheDir = __DIR__ . DIRECTORY_SEPARATOR . 'cache';
if (!is_dir($cacheDir)) @mkdir($cacheDir, 0755, true);

function fetch_with_retries($url, $attempts = 2, $timeout = 10)
{
    $last = ['resp' => false, 'http' => 0, 'err' => ''];
    for ($i = 0; $i < $attempts; $i++) {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_USERAGENT, 'SecureSightFakeNews/1.0');
        $resp = curl_exec($ch);
        $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        $last = ['resp' => $resp, 'http' => $http, 'err' => $err];
        if ($resp && $http === 200) return $last;
        sleep(pow(2, $i));
    }
    return $last;
}

function semantic_similarity_remote($a, $b)
{
    $svc = 'http://127.0.0.1:8002/similarity';
    $payload = json_encode(['a' => $a, 'b' => $b]);
    $ch = curl_init($svc);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 6);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    $resp = curl_exec($ch);
    $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    if ($resp && $http === 200) {
        $j = json_decode($resp, true);
        if (isset($j['similarity'])) return floatval($j['similarity']);
    }
    return null;
}

// fetch and parse feed items (simple RSS handler)
$items = [];
foreach ($feeds as $feedUrl) {
    $fn = $cacheDir . DIRECTORY_SEPARATOR . 'pib_' . md5($feedUrl) . '.json';
    $useCache = false;
    if (file_exists($fn) && (time() - filemtime($fn) < $ttl)) $useCache = true;
    if ($useCache) {
        $f = json_decode(file_get_contents($fn), true);
        if (is_array($f)) $items = array_merge($items, $f);
        continue;
    }
    $f = fetch_with_retries($feedUrl, 2, 10);
    if (!$f['resp'] || $f['http'] !== 200) continue;
    $xml = @simplexml_load_string($f['resp']);
    $parsed = [];
    if ($xml) {
        // RSS
        if (isset($xml->channel->item)) {
            foreach ($xml->channel->item as $it) {
                $title = (string)($it->title ?? '');
                $desc = (string)($it->description ?? $it->children());
                $link = (string)($it->link ?? '');
                $parsed[] = ['title' => $title, 'description' => $desc, 'link' => $link, 'source' => $feedUrl];
            }
        } else {
            // try atom entries
            foreach ($xml->entry as $it) {
                $title = (string)($it->title ?? '');
                $desc = (string)($it->summary ?? $it->content ?? '');
                $link = '';
                foreach ($it->link as $l) {
                    $attrs = $l->attributes();
                    if (isset($attrs['href'])) {
                        $link = (string)$attrs['href'];
                        break;
                    }
                }
                $parsed[] = ['title' => $title, 'description' => $desc, 'link' => $link, 'source' => $feedUrl];
            }
        }
    }
    if (!empty($parsed)) {
        file_put_contents($fn, json_encode($parsed, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));
        $items = array_merge($items, $parsed);
    }
}

// normalize text for matching
function normalize($s)
{
    $s = mb_strtolower($s);
    $s = preg_replace('/[^a-z0-9\s]/u', ' ', $s);
    $s = preg_replace('/\s+/', ' ', $s);
    return trim($s);
}
function tokens($s)
{
    return array_values(array_filter(array_unique(explode(' ', normalize($s)))));
}

$claimText = $claim;
// if source_url provided and fetch_full requested, try to fetch article text
if ($source_url && $fetch_full) {
    $f = fetch_with_retries($source_url, 2, 8);
    if ($f && $f['resp'] && $f['http'] === 200) {
        // crude extraction: strip scripts/styles and tags, use meta description if available
        $html = $f['resp'];
        // try meta description
        if (preg_match('/<meta[^>]+name=["\']description["\'][^>]+content=["\']([^"\']+)["\']/i', $html, $m)) {
            $claimText = trim($m[1]);
        } else {
            // remove script/style
            $clean = preg_replace('#<script.*?>.*?</script>#is', ' ', $html);
            $clean = preg_replace('#<style.*?>.*?</style>#is', ' ', $clean);
            $clean = strip_tags($clean);
            $clean = preg_replace('/\s+/', ' ', $clean);
            $claimText = mb_substr(trim($clean), 0, 5000);
        }
    }
}

$claimNorm = normalize($claimText);
$claimTokens = tokens($claimText);

$matches = [];
foreach ($items as $it) {
    $title = $it['title'] ?? '';
    $desc = $it['description'] ?? '';
    $text = $title . ' ' . $desc;
    $textNorm = normalize($text);
    // token overlap (Jaccard-like)
    $toks = tokens($text);
    $inter = count(array_intersect($claimTokens, $toks));
    $union = count(array_unique(array_merge($claimTokens, $toks))) ?: 1;
    $overlap = $inter / $union;
    // title similarity via levenshtein on short normalized strings
    $lev = 1.0;
    $tn = normalize($title);
    if ($tn !== '' && $claimNorm !== '') {
        $ld = levenshtein(mb_substr($claimNorm, 0, 200), mb_substr($tn, 0, 200));
        $maxl = max(mb_strlen($claimNorm), mb_strlen($tn), 1);
        $lev = 1 - ($ld / $maxl);
    }
    // direct phrase match
    $phrase = (stripos($text, $claimText) !== false) ? 1.0 : 0.0;
    // lightweight NLP: cosine similarity on term-frequency if requested
    $nlp_sim = 0.0;
    if ($use_nlp) {
        // build TF vectors
        $a = array_count_values(tokens($claimText));
        $b = array_count_values($toks);
        $all = array_unique(array_merge(array_keys($a), array_keys($b)));
        $dot = 0;
        $na = 0;
        $nb = 0;
        foreach ($all as $w) {
            $va = $a[$w] ?? 0;
            $vb = $b[$w] ?? 0;
            $dot += $va * $vb;
            $na += $va * $va;
            $nb += $vb * $vb;
        }
        if ($na > 0 && $nb > 0) $nlp_sim = $dot / (sqrt($na) * sqrt($nb));
        // attempt remote semantic similarity if available to improve matching
        if ($nlp_sim < 0.5) {
            $remote = semantic_similarity_remote(mb_substr($claimText, 0, 1000), mb_substr($text, 0, 1000));
            if (is_numeric($remote)) {
                // blend: prefer remote if it returns, but don't lose TF signal
                $nlp_sim = max($nlp_sim, floatval($remote));
            }
        }
    }
    // final score weighted
    $score = round((0.4 * $overlap + 0.25 * $lev + 0.15 * $phrase + 0.2 * $nlp_sim) * 100, 2);
    if ($score > 15) { // threshold
        $snippet = mb_substr(strip_tags($desc ?: $title), 0, 300) . (mb_strlen($desc ?: $title) > 300 ? '...' : '');
        $matches[] = ['title' => $title, 'snippet' => $snippet, 'link' => $it['link'] ?? '', 'source' => $it['source'] ?? 'pib', 'score' => $score];
    }
}

// sort matches by score desc
usort($matches, function ($a, $b) {
    return ($b['score'] <=> $a['score']);
});

// simple verdict
// determine if source is trusted
$trusted = false;
if ($source_url && file_exists(__DIR__ . '/config/trusted_sources.php')) {
    $ts = include __DIR__ . '/config/trusted_sources.php';
    $domains = $ts['trusted_domains'] ?? [];
    $host = parse_url($source_url, PHP_URL_HOST) ?: '';
    $host = strtolower(preg_replace('/:^\/*/', '', $host));
    foreach ($domains as $d) {
        if ($d && str_ends_with($host, $d)) {
            $trusted = true;
            break;
        }
    }
}

$verdict = 'Unverified';
if (!empty($matches)) {
    $top = $matches[0]['score'];
    if ($trusted) {
        // If source is trusted and there is any decent match, mark Verified
        if ($top >= 30) $verdict = 'Verified';
        else $verdict = 'Unverified';
    } else {
        if ($top >= 70) $verdict = 'Likely True';
        elseif ($top >= 40) $verdict = 'Possibly True';
        else $verdict = 'Likely False';
    }
} else {
    if ($trusted) $verdict = 'Unverified';
}

// persist check in DB (optional)
$cfg = [];
if (file_exists(__DIR__ . '/config/db.php')) $cfg = include __DIR__ . '/config/db.php';
if (!empty($cfg)) {
    try {
        $dsn = "mysql:host={$cfg['host']};dbname={$cfg['db']};charset={$cfg['charset']}";
        $pdo = new PDO($dsn, $cfg['user'], $cfg['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $create = "CREATE TABLE IF NOT EXISTS fake_checks (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            claim TEXT NOT NULL,
            input_url VARCHAR(512) DEFAULT NULL,
            verdict VARCHAR(64) DEFAULT NULL,
            matches JSON DEFAULT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        $pdo->exec($create);
        $stmt = $pdo->prepare('INSERT INTO fake_checks (claim,input_url,verdict,matches) VALUES (:claim,:url,:verdict,:matches)');
        $stmt->execute([':claim' => $claim, ':url' => ($req['url'] ?? null), ':verdict' => $verdict, ':matches' => json_encode($matches, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
    } catch (Exception $e) { /* ignore DB errors */
    }
}

echo json_encode(['success' => true, 'verdict' => $verdict, 'matches' => $matches]);
