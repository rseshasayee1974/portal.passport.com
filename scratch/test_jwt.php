<?php

$token = "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9.WyJDdXJkUmljZSJd.WkjqqNrB0eZoSbd8OSTo1YsG_Z6Kn8ytTbl9uJdjHmQ";
$parts = explode('.', $token);
if (count($parts) !== 3) {
    die("Invalid token format");
}
list($encHeader, $encPayload, $encSig) = $parts;

$secret = base64_encode('!!$@Yee@19740neM0d0@2013w1thch1thr@&g0p1!!');

function b64Url($data, $encode = true) {
    if ($encode) {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
    $remainder = strlen($data) % 4;
    if ($remainder) {
        $data .= str_repeat('=', 4 - $remainder);
    }
    return base64_decode(strtr($data, '-_', '+/'));
}

$expected = b64Url(
    hash_hmac('sha256', "$encHeader.$encPayload", $secret, true)
);

echo "Secret: " . $secret . "\n";
echo "Expected signature: " . $expected . "\n";
echo "Actual signature:   " . $encSig . "\n";
echo "Match? " . ($expected === $encSig ? "YES" : "NO") . "\n";

// Let's also check if the secret was NOT base64 encoded
$secretPlain = '!!$@Yee@19740neM0d0@2013w1thch1thr@&g0p1!!';
$expectedPlain = b64Url(
    hash_hmac('sha256', "$encHeader.$encPayload", $secretPlain, true)
);
echo "Expected (Plain secret) signature: " . $expectedPlain . "\n";
echo "Match? " . ($expectedPlain === $encSig ? "YES" : "NO") . "\n";
