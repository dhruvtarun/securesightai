<?php
header('Content-Type: application/json; charset=utf-8');


$cacheDir = __DIR__ . DIRECTORY_SEPARATOR . 'cache';
$cacheFile = $cacheDir . DIRECTORY_SEPARATOR . 'new_cves.json';
$ttl = 60; // seconds cache

if(!is_dir($cacheDir)) @mkdir($cacheDir, 0755, true);

$useCache = false;
if(file_exists($cacheFile)){
    $age = time() - filemtime($cacheFile);
    if($age < $ttl) $useCache = true;
}

if($useCache){
    $data = json_decode(file_get_contents($cacheFile), true);
    // validate cached data contains at least one item with a non-empty id
    $valid = false;
    if(is_array($data)){
        foreach($data as $it){
            if(isset($it['id']) && $it['id']){ $valid = true; break; }
        }
    }
    if($valid){
        echo json_encode(['success'=>true,'cached'=>true,'items'=>$data]);
        exit;
    }
    // cached file invalid or empty -> fallthrough to fetch fresh
}

// Fetch from cve.circl.lu with retries and increased timeout
$api = 'https://cve.circl.lu/api/last';
function fetch_with_retries($url, $attempts = 3, $timeout = 30){
    $last = ['resp'=>false,'http'=>0,'err'=>'no-attempt'];
    for($i=0;$i<$attempts;$i++){
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, $timeout); // seconds
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_USERAGENT, 'SecureSightCVEScanner/1.0');
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        $resp = curl_exec($ch);
        $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        $last = ['resp'=>$resp,'http'=>$http,'err'=>$err];
        if($resp && $http === 200){
            return $last;
        }
        // exponential backoff before next attempt
        sleep(pow(2, $i));
    }
    return $last;
}

$fetch = fetch_with_retries($api, 3, 30);
$resp = $fetch['resp'];
$http = $fetch['http'];
$err = $fetch['err'];

if(!$resp || $http !== 200){
    // fallback to cache if available
    if(file_exists($cacheFile)){
        $data = json_decode(file_get_contents($cacheFile), true);
        if($data) {
            echo json_encode(['success'=>true,'cached'=>true,'items'=>$data,'warning'=>'Remote fetch failed, served cached data.','http'=>$http,'err'=>$err]);
            exit;
        }
    }
    echo json_encode(['success'=>false,'error'=>'Unable to fetch CVE feed','http'=>$http,'err'=>$err]);
    exit;
}

$items = json_decode($resp, true);
if(!is_array($items)){
    // include raw response for debugging
    echo json_encode(['success'=>false,'error'=>'Invalid feed format','http'=>$http,'raw'=>substr($resp,0,1000)]);
    exit;
}

// Basic normalization: keep key fields
$normalized = [];
foreach($items as $it){
        // try to detect CVE IDs anywhere inside the item's JSON (handles CSAF/vendor feeds)
        $text = '';
        try{ $text = json_encode($it); } catch(Exception $e){ $text = '';} 
        // look for CVE patterns
        if(preg_match_all('/CVE-\d{4}-\d{4,7}/i', $text, $m)){
                $found = array_unique(array_map('strtoupper', $m[0]));
                // extract some fields for context
                $published = null;
                foreach(['Published','PublishedDate','published','publishedDate','added','date'] as $k){ if(isset($it[$k]) && $it[$k]){ $published = $it[$k]; break; } }
                $summary = '';
                foreach(['summary','Summary','description','details','vuln_description','notes'] as $k){ if(isset($it[$k]) && $it[$k]){ $summary = is_array($it[$k]) ? (is_string($it[$k][0]['text'] ?? null) ? $it[$k][0]['text'] : json_encode($it[$k])) : $it[$k]; break; } }

                // heuristics: search bulk JSON text for a date, CVSS score, or descriptive summary
                $text_dates = [];
                if(preg_match_all('/\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}/', $text, $dtm)) $text_dates = $dtm[0];
                if(!$published && !empty($text_dates)) $published = $text_dates[0];

                // CVSS extraction: look for numeric scores in text
                $cvss_val = null;
                if(preg_match('/"cvss"\s*[:=]\s*([0-9]+\.?[0-9]*)/i', $text, $mc)) $cvss_val = $mc[1];
                if(!$cvss_val && preg_match('/CVSS[^0-9]*([0-9]+\.[0-9]+)/i', $text, $mc2)) $cvss_val = $mc2[1];
                if(!$cvss_val){
                    // try nested structures common in CSAF (vulnerabilities -> co
                    if(isset($it['vulnerabilities']) && is_array($it['vulnerabilities'])){
                        foreach($it['vulnerabilities'] as $v){
                            if(isset($v['cvss'])){ $cvss_val = $v['cvss']; break; }
                            if(isset($v['scores']) && isset($v['scores']['cvss_v3'])){ $cvss_val = $v['scores']['cvss_v3']; break; }
                        }
                    }
                }
                // fallback summary from text if empty
                if(!$summary){
                    $plain = strip_tags($text);
                    $summary = strlen($plain) > 200 ? substr($plain,0,200) . '...' : $plain;
                }

                foreach($found as $cve){
                        $normalized[] = [
                            'id' => $cve,
                            'published' => $published,
                            'modified' => null,
                            'cvss' => $cvss_val !== null ? $cvss_val : null,
                            'summary' => $summary,
                            'href' => 'https://cve.mitre.org/cgi-bin/cvename.cgi?name=' . urlencode($cve)
                        ];
                    }
        } else {
                // try to include items with explicit id-like fields as before
                $id = null;
                foreach(['id','ID','CVE','cve','Name','cve_id'] as $k){ if(isset($it[$k]) && $it[$k]){ $id = $it[$k]; break; } }
                if($id){
                        $published = null;
                        foreach(['Published','PublishedDate','published','publishedDate','Published At','added'] as $k){ if(isset($it[$k]) && $it[$k]){ $published = $it[$k]; break; } }
                        $summary = '';
                        foreach(['summary','Summary','description','details','vuln_description'] as $k){ if(isset($it[$k]) && $it[$k]){ $summary = $it[$k]; break; } }
                        $href = 'https://cve.mitre.org/cgi-bin/cvename.cgi?name=' . urlencode($id);
                        $normalized[] = [ 'id'=>$id,'published'=>$published,'modified'=>null,'cvss'=>null,'summary'=>$summary,'href'=>$href ];
                }
        }
}

// deduplicate by CVE id while preserving order
$seen = [];
$unique = [];
foreach($normalized as $it){
    $id = isset($it['id']) ? strtoupper($it['id']) : null;
    if(!$id) continue;
    if(isset($seen[$id])) continue;
    $seen[$id] = true;
    $unique[] = $it;
}
$normalized = $unique;

// Enrich missing fields (published, modified, cvss, summary) by fetching per-CVE details
// Limit enrichment to avoid many outbound calls
$enrichLimit = 60;
$enriched = 0;
foreach($normalized as &$it){
    if($enriched >= $enrichLimit) break;
    $need = empty($it['published']) || empty($it['summary']) || $it['cvss'] === null || $it['cvss'] === '';
    if(!$need) continue;
    $cveId = $it['id'];
    if(!$cveId) continue;
    $cveApi = 'https://cve.circl.lu/api/cve/' . urlencode($cveId);
    $f = fetch_with_retries($cveApi, 2, 10);
    if($f && isset($f['resp']) && $f['resp'] && isset($f['http']) && $f['http'] === 200){
        $d = json_decode($f['resp'], true);
        if(is_array($d)){
            if((empty($it['published']) || !$it['published']) && !empty($d['Published'])) $it['published'] = $d['Published'];
            if((empty($it['modified']) || !$it['modified']) && !empty($d['Modified'])) $it['modified'] = $d['Modified'];
            if((empty($it['cvss']) || $it['cvss'] === null || $it['cvss'] === '') && isset($d['cvss']) && $d['cvss'] !== null) $it['cvss'] = $d['cvss'];
            if((empty($it['summary']) || trim($it['summary']) === '') && !empty($d['summary'])) $it['summary'] = $d['summary'];
            // fallback summary extraction
            if(empty($it['summary']) || trim($it['summary']) === ''){
                if(!empty($d['description'])){
                    $plain = is_array($d['description']) ? json_encode($d['description']) : $d['description'];
                    $it['summary'] = strlen($plain) > 300 ? substr($plain,0,300) . '...' : $plain;
                } elseif(!empty($d['references']) && is_array($d['references'])){
                    $plain = implode(' ', $d['references']);
                    $it['summary'] = strlen($plain) > 300 ? substr($plain,0,300) . '...' : $plain;
                }
            }
        }
    }
    $enriched++;
}
unset($it);

// limit to a reasonable number (most recent first)
$normalized = array_slice($normalized, 0, 200);

// Save cache (best-effort)
@file_put_contents($cacheFile, json_encode($normalized, JSON_UNESCAPED_SLASHES|JSON_PRETTY_PRINT));

if(empty($normalized)){
    echo json_encode(['success'=>false,'error'=>'No items in feed','http'=>$http,'raw'=>substr($resp,0,1000)]);
    exit;
}

echo json_encode(['success'=>true,'cached'=>false,'items'=>$normalized]);
