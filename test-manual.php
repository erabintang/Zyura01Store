<?php

/**
 * Manual Blackbox Testing Script
 * Run: php test-manual.php
 */

$baseUrl = 'http://127.0.0.1:8001';
$results = [];

function testEndpoint($name, $url, $expectedStatus = 200, $method = 'GET', $data = null, $headers = []) {
    global $results;
    
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_NOBODY, true); // HEAD request
    
    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        if ($data) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
        }
    }
    
    if (!empty($headers)) {
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    }
    
    curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    
    $status = ($httpCode == $expectedStatus) ? 'PASS' : 'FAIL';
    
    $result = [
        'test' => $name,
        'url' => $url,
        'expected' => $expectedStatus,
        'actual' => $httpCode,
        'status' => $status,
        'error' => $error
    ];
    
    $results[] = $result;
    
    $color = $status === 'PASS' ? "\033[32m" : "\033[31m";
    $reset = "\033[0m";
    echo "{$color}[{$status}]{$reset} {$name}: {$httpCode}\n";
    
    return $result;
}

echo "\n";
echo "=========================================\n";
echo "BLACKBOX TESTING ZYURA01 STORE\n";
echo "=========================================\n\n";

echo "--- TESTING HALAMAN PUBLIK ---\n";
testEndpoint('Homepage', "$baseUrl/");
testEndpoint('Katalog Produk', "$baseUrl/katalog");
testEndpoint('Login Pembeli', "$baseUrl/masuk");
testEndpoint('Register', "$baseUrl/daftar");
testEndpoint('Login Admin', "$baseUrl/admin/masuk");
testEndpoint('Daftar Mitra', "$baseUrl/mitra/daftar");
testEndpoint('Daftar Bakul', "$baseUrl/bakul/daftar");

echo "\n--- TESTING PROTECTED ROUTES (HARUS REDIRECT 302) ---\n";
testEndpoint('Keranjang', "$baseUrl/keranjang", 302);
testEndpoint('Checkout', "$baseUrl/checkout", 302);
testEndpoint('Panel Mitra', "$baseUrl/mitra", 302);
testEndpoint('Panel Bakul', "$baseUrl/bakul", 302);
testEndpoint('Panel Admin', "$baseUrl/admin", 302);
testEndpoint('Panel Buyer', "$baseUrl/akun", 302);

echo "\n--- TESTING STATIC ASSETS ---\n";
testEndpoint('CSS Main', "$baseUrl/assets/css/zyura.css");
testEndpoint('JS Main', "$baseUrl/assets/js/zyura.js");
testEndpoint('Favicon', "$baseUrl/favicon.ico");

echo "\n--- TESTING phpMyAdmin ---\n";
testEndpoint('phpMyAdmin Index', "$baseUrl/phpmyadmin/", 302); // redirect to index.php
testEndpoint('phpMyAdmin Direct', "$baseUrl/phpmyadmin/index.php");

echo "\n=========================================\n";
echo "RINGKASAN HASIL\n";
echo "=========================================\n";

$total = count($results);
$passed = count(array_filter($results, fn($r) => $r['status'] === 'PASS'));
$failed = $total - $passed;

echo "Total Tests: {$total}\n";
echo "\033[32mPassed: {$passed}\033[0m\n";
echo "\033[31mFailed: {$failed}\033[0m\n";

if ($failed > 0) {
    echo "\n--- FAILED TESTS ---\n";
    foreach ($results as $r) {
        if ($r['status'] === 'FAIL') {
            echo "❌ {$r['test']}: Expected {$r['expected']}, Got {$r['actual']}\n";
            if ($r['error']) {
                echo "   Error: {$r['error']}\n";
            }
        }
    }
}

echo "\n";
