<?php
// Simple PIN encryption helpers using OpenSSL AES-256-CBC.
// IMPORTANT: Change `$PIN_ENC_KEY` to a secure, 32-byte value in production.
$PIN_ENC_KEY = getenv('PIN_ENC_KEY') ?: '0123456789abcdef0123456789abcdef';

function encrypt_pin($plain) {
    global $PIN_ENC_KEY;
    if ($plain === null || $plain === '') return null;
    $iv = openssl_random_pseudo_bytes(16);
    $ct = openssl_encrypt($plain, 'AES-256-CBC', $PIN_ENC_KEY, OPENSSL_RAW_DATA, $iv);
    if ($ct === false) return null;
    return base64_encode($iv . $ct);
}

function decrypt_pin($b64) {
    global $PIN_ENC_KEY;
    if (empty($b64)) return null;
    $data = base64_decode($b64, true);
    if ($data === false || strlen($data) < 16) return null;
    $iv = substr($data, 0, 16);
    $ct = substr($data, 16);
    $pt = openssl_decrypt($ct, 'AES-256-CBC', $PIN_ENC_KEY, OPENSSL_RAW_DATA, $iv);
    return $pt === false ? null : $pt;
}

?>
