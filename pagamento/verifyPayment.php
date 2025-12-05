<?php
// verifyPayment.php
header('Content-Type: application/json');

// Lê o JSON do front
$input = json_decode(file_get_contents('php://input'), true);
$transactionHash = $input['id'] ?? null;

if (!$transactionHash) {
    echo json_encode([
        'status'  => 'error',
        'message' => 'ID da transação não informado'
    ]);
    exit;
}

// ================================
// CONFIG CINQPAY
// ================================
$CINQPAY_API_TOKEN = 'qY8Ioi9Wj1HrhR9OnsUEykIN9eDqCJmW6AJyoHO0hXiA4joMpqSwWtkLHj6t'; // troque

// endpoint correto:
$URL = "https://api.cinqpay.com.br/api/public/v1/transactions?hash=" . urlencode($transactionHash) .
       "&api_token=" . urlencode($CINQPAY_API_TOKEN);

// requisição
$ch = curl_init($URL);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 15);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Accept: application/json',
    'Authorization: Bearer ' . $CINQPAY_API_TOKEN
]);
$response = curl_exec($ch);
$http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

// valida resposta
$data = json_decode($response, true);

if (!is_array($data) || $http !== 200) {
    echo json_encode([
        'status' => 'error',
        'raw'    => $response
    ]);
    exit;
}

// pega o pagamento
$status = strtolower($data['payment_status'] ?? '');

// devolve no formato esperado pelo JS
echo json_encode([
    'status' => $status, // waiting_payment, paid, canceled, refunded
    'raw' => $data
]);
