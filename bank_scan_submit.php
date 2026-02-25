<?php
header('Content-Type: application/json; charset=utf-8');

function json_error($msg)
{
  echo json_encode(['success' => false, 'error' => $msg]);
  exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_error('Invalid method');

$upi = isset($_POST['upi']) ? trim($_POST['upi']) : '';
$mobile = isset($_POST['mobile']) ? preg_replace('/[^0-9+]/', '', $_POST['mobile']) : '';
$account = isset($_POST['account']) ? trim($_POST['account']) : '';
$ifsc = isset($_POST['ifsc']) ? strtoupper(trim($_POST['ifsc'])) : '';

// Basic validations
if (!$ifsc && !$upi && !$account && !$mobile) {
  json_error('Provide at least IFSC or UPI or account number or mobile');
}

// Determine scan type (which input drives the scan)
$scan_type = 'unknown';
if ($upi && !$account && !$ifsc && !$mobile) $scan_type = 'upi';
elseif ($account && $ifsc) $scan_type = 'account_ifsc';
elseif ($ifsc && !$account) $scan_type = 'ifsc_only';
elseif ($account && !$ifsc) $scan_type = 'account_only';
elseif ($mobile && !$upi && !$account && !$ifsc) $scan_type = 'mobile';
else $scan_type = 'mixed';
$result['data']['scan_type'] = $scan_type;

$result = ['success' => true, 'data' => []];
$result['data']['upi'] = $upi;
$result['data']['mobile'] = $mobile;
$result['data']['account_masked'] = $account ? (strlen($account) > 6 ? substr($account, 0, 4) . str_repeat('*', max(0, strlen($account) - 8)) . substr($account, -4) : substr($account, 0, 1) . str_repeat('*', max(0, strlen($account) - 2)) . substr($account, -1)) : null;

// UPI parsing (basic)
if ($upi) {
  if (preg_match('/^([A-Za-z0-9.\-_]{2,256})@([A-Za-z0-9]{2,256})$/', $upi, $m)) {
    $result['data']['upi_username'] = $m[1];
    $result['data']['upi_domain'] = $m[2];
    // best-effort mapping of common UPI domains to banks/PSPs
    $domain = strtolower($m[2]);
    $upi_map = [
      'okaxis' => 'Axis Bank',
      'axis' => 'Axis Bank',
      'hdfcbank' => 'HDFC Bank',
      'hdfc' => 'HDFC Bank',
      'icici' => 'ICICI Bank',
      'ybl' => 'Yes Bank / PhonePe',
      'paytm' => 'Paytm Payments Bank',
      'paytmbank' => 'Paytm Payments Bank',
      'ibl' => 'IDBI Bank',
      'upi' => 'NPCI / UPI',
      'oksbi' => 'State Bank of India',
      'sbi' => 'State Bank of India',
      'kotak' => 'Kotak Mahindra Bank'
    ];
    $guessed = isset($upi_map[$domain]) ? $upi_map[$domain] : null;
    $result['data']['upi_info'] = ['domain' => $domain, 'guessed_bank' => $guessed];
  } else {
    $result['data']['upi_validation_error'] = 'UPI format looks invalid';
  }
}

// If scan was UPI-only, add a friendly note: we cannot verify account-holder from UPI alone
if ($scan_type === 'upi') {
  $result['data']['message'] = 'UPI parsed. UPI alone cannot verify account-holder details; try account+IFSC for verification.';
}

// IFSC lookup via Razorpay public endpoint
if ($ifsc) {
  $ifsc_api = 'https://ifsc.razorpay.com/' . urlencode($ifsc);
  $ch = curl_init($ifsc_api);
  curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
  curl_setopt($ch, CURLOPT_TIMEOUT, 8);
  curl_setopt($ch, CURLOPT_USERAGENT, 'SecureSightIFSC/1.0');
  $resp = curl_exec($ch);
  $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
  curl_close($ch);
  if ($http === 200 && $resp) {
    $info = json_decode($resp, true);
    if (is_array($info) && isset($info['BANK'])) {
      $result['data']['ifsc_info'] = $info;
    } else {
      $result['data']['ifsc_error'] = 'IFSC lookup returned unexpected data';
    }
  } else {
    $result['data']['ifsc_error'] = 'IFSC not found or API error';
  }
}

// Mobile basic validation
if ($mobile) {
  $plain = preg_replace('/\D/', '', $mobile);
  if (strlen($plain) < 10) $result['data']['mobile_error'] = 'Mobile number looks too short';
  $result['data']['mobile'] = $mobile;
}

if ($scan_type === 'mobile' && empty($result['data']['mobile_error'])) {
  $result['data']['message'] = 'Mobile-only scan: validated mobile format. To verify account-holder you must provide account number + IFSC (or use an OTP-based bank flow).';
}

function load_razorpay_keys()
{
  // 1) config PHP
  $cfgPath = __DIR__ . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'razorpay.php';
  if (file_exists($cfgPath)) {
    $cfg = include $cfgPath;
    if (is_array($cfg) && !empty($cfg['key_id']) && !empty($cfg['key_secret'])) {
      return ['key' => $cfg['key_id'], 'secret' => $cfg['key_secret'], 'source' => 'config/razorpay.php'];
    }
  }

  // 2) CSV files in project root like rzp-key.csv or rzp-key (1).csv
  $root = __DIR__ . DIRECTORY_SEPARATOR;
  $matches = glob($root . 'rzp-key*.csv');
  foreach ($matches as $m) {
    $fh = fopen($m, 'r');
    if (!$fh) continue;
    $head = fgetcsv($fh);
    $vals = fgetcsv($fh);
    fclose($fh);
    if (is_array($head) && is_array($vals)) {
      $map = array_combine($head, $vals);
      if (isset($map['key_id']) && isset($map['key_secret'])) {
        return ['key' => trim($map['key_id']), 'secret' => trim($map['key_secret']), 'source' => basename($m)];
      }
    }
  }

  // 3) environment
  $ek = getenv('RAZORPAY_KEY_ID');
  $es = getenv('RAZORPAY_KEY_SECRET');
  if ($ek && $es) return ['key' => $ek, 'secret' => $es, 'source' => 'env'];
  return null;
}

$rzp = load_razorpay_keys();
$rzp_key = $rzp ? $rzp['key'] : null;
$rzp_secret = $rzp ? $rzp['secret'] : null;

// Only attempt Razorpay account verification when we have both account and IFSC
if ($rzp_key && $rzp_secret && $scan_type === 'account_ifsc') {
  $payload = [
    'account_number' => $account,
    'ifsc' => $ifsc,
  ];
  if (!empty($_POST['name'])) $payload['name'] = trim($_POST['name']);
  if ($mobile) $payload['mobile'] = $mobile;

  $ch = curl_init('https://api.razorpay.com/v1/verify/account');
  curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
  curl_setopt($ch, CURLOPT_POST, true);
  curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
  curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
  curl_setopt($ch, CURLOPT_USERPWD, $rzp_key . ':' . $rzp_secret);
  curl_setopt($ch, CURLOPT_TIMEOUT, 30);

  $rzp_resp = curl_exec($ch);
  $rzp_err = curl_error($ch);
  $rzp_http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
  curl_close($ch);

  if ($rzp_err) {
    $result['data']['razorpay_error'] = 'cURL error: ' . $rzp_err;
  } else {
    $decoded = json_decode($rzp_resp, true);
    if (json_last_error() === JSON_ERROR_NONE) {
      $result['data']['razorpay_verification'] = ['http_code' => $rzp_http, 'response' => $decoded];
    } else {
      $result['data']['razorpay_verification'] = ['http_code' => $rzp_http, 'raw' => $rzp_resp];
    }
  }
}

$result['data']['notes'] = 'Account-holder verification requires an authenticated bank/Razorpay flow (not performed). IFSC results are from Razorpay public IFSC lookup.';
// report how keys were loaded (if any)
if ($rzp) {
  $result['data']['razorpay_key_source'] = $rzp['source'];
}
// Update notes depending on whether verification was attempted
if (isset($result['data']['razorpay_verification'])) {
  $result['data']['notes'] = 'Account-holder verification attempted via Razorpay; see `razorpay_verification` for details.';
} elseif ($rzp_key || $rzp_secret) {
  // keys present but verification not attempted because of missing input
  if (!($account && $ifsc)) {
    $result['data']['notes'] = 'Razorpay keys detected but account/IFSC missing — verification skipped. Provide account and IFSC to run verification.';
  } else {
    $result['data']['notes'] = 'Razorpay keys detected but verification failed to run; check server logs or network connectivity.';
  }
} else {
  $result['data']['notes'] = 'Account-holder verification requires Razorpay API keys set in environment variables. IFSC results are from Razorpay public IFSC lookup.';
}

echo json_encode($result, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
