<?php
$options = getopt('', ['name:', 'account:', 'ifsc:', 'mobile::']);

if (!$options || !isset($options['account']) || !isset($options['ifsc'])) {
    echo "Usage: php rzp_live_verify.php --name=\"Full Name\" --account=ACCOUNT_NUMBER --ifsc=IFSC_CODE [--mobile=PHONE]\n";
    exit(2);
}

$key = getenv('RAZORPAY_KEY_ID');
$secret = getenv('RAZORPAY_KEY_SECRET');
if (!$key || !$secret) {
    echo "RAZORPAY_KEY_ID and RAZORPAY_KEY_SECRET must be set in environment.\n";
    exit(3);
}

$name = isset($options['name']) ? $options['name'] : null;
$account = $options['account'];
$ifsc = strtoupper($options['ifsc']);
$mobile = isset($options['mobile']) ? $options['mobile'] : null;

$payload = [
    'account_number' => $account,
    'ifsc' => $ifsc,
];
if ($name) $payload['name'] = $name;
if ($mobile) $payload['mobile'] = $mobile;

$ch = curl_init('https://api.razorpay.com/v1/verify/account');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
curl_setopt($ch, CURLOPT_USERPWD, $key . ':' . $secret);
curl_setopt($ch, CURLOPT_TIMEOUT, 30);

$resp = curl_exec($ch);
$err = curl_error($ch);
$http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($err) {
    echo "cURL error: $err\n";
    exit(4);
}

echo "HTTP status: $http\n";
// Pretty print JSON if possible
$decoded = json_decode($resp, true);
if (json_last_error() === JSON_ERROR_NONE) {
    echo json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
} else {
    echo $resp . "\n";
}
