<?php
// listar_produtos.php
header('Content-Type: application/json; charset=utf-8');

// COLE SEU TOKEN AQUI (EM UMA LINHA SÓ)
$CINQPAY_TOKEN = 'qY8Ioi9Wj1HrhR9OnsUEykIN9eDqCJmW6AJyoHO0hXiA4joMpqSwWtkLHj6t';

$BASE_URL = 'https://api.cinqpay.com.br/api/public/v1';
$URL = $BASE_URL . '/products?api_token=' . urlencode($CINQPAY_TOKEN);

$ch = curl_init($URL);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Accept: application/json',
    'Authorization: Bearer ' . $CINQPAY_TOKEN,
]);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 30);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($response === false || $httpCode === 0) {
    echo json_encode(['error' => 'Falha ao comunicar com a API CinqPay.']);
    exit;
}

$data = json_decode($response, true);

// Mostra tudo pra você ver no navegador
echo json_encode([
    'http_code' => $httpCode,
    'data'      => $data,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
