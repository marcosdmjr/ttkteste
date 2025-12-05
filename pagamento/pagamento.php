<?php
// pagamento.php
header('Content-Type: application/json');

// =====================================
// FUNÇÕES PARA GERAR DADOS ALEATÓRIOS
// =====================================

// Gera um CPF válido (apenas números)
function gerarCPF()
{
    $n = [];
    for ($i = 0; $i < 9; $i++) {
        $n[$i] = rand(0, 9);
    }

    // 1º dígito
    $soma = 0;
    for ($i = 0, $peso = 10; $i < 9; $i++, $peso--) {
        $soma += $n[$i] * $peso;
    }
    $resto = $soma % 11;
    $dv1 = ($resto < 2) ? 0 : 11 - $resto;
    $n[9] = $dv1;

    // 2º dígito
    $soma = 0;
    for ($i = 0, $peso = 11; $i < 10; $i++, $peso--) {
        $soma += $n[$i] * $peso;
    }
    $resto = $soma % 11;
    $dv2 = ($resto < 2) ? 0 : 11 - $resto;
    $n[10] = $dv2;

    return implode('', $n); // só números
}

// Gera um nome completo
function gerarNome()
{
    $nomes = ['João', 'Maria', 'Pedro', 'Ana', 'Carlos', 'Mariana', 'Lucas', 'Juliana', 'Fernando', 'Patrícia'];
    $sobrenomes = ['Silva', 'Santos', 'Oliveira', 'Souza', 'Rodrigues', 'Ferreira', 'Alves', 'Pereira', 'Gomes', 'Martins'];

    $nome = $nomes[array_rand($nomes)];
    $sob1 = $sobrenomes[array_rand($sobrenomes)];
    $sob2 = $sobrenomes[array_rand($sobrenomes)];

    return $nome . ' ' . $sob1 . ' ' . $sob2;
}

// Gera telefone no formato DDD + 9 + número
function gerarTelefone()
{
    $ddds = ['11','21','31','41','51','61','71','81','91'];
    $ddd = $ddds[array_rand($ddds)];

    // 8 dígitos, começando com 9 (celular)
    $num = rand(10000000, 99999999);
    $numStr = '9' . substr((string)$num, 1); // garante 9XXXXXXXX

    return $ddd . $numStr;
}

// Gera e-mail a partir do nome
function gerarEmail($nome)
{
    $provedores = ['gmail.com', 'hotmail.com', 'outlook.com', 'yahoo.com.br', 'icloud.com'];
    $nomeFormatado = strtolower(iconv('UTF-8', 'ASCII//TRANSLIT', $nome));
    $nomeFormatado = preg_replace('/[^a-z0-9]+/i', '.', $nomeFormatado);
    $nomeFormatado = trim($nomeFormatado, '.');

    $dominio = $provedores[array_rand($provedores)];

    return $nomeFormatado . '@' . $dominio;
}

// =====================================
// Lê dados do front
// =====================================
$input = json_decode(file_get_contents('php://input'), true);

// Você pode usar o valor enviado do front ou travar no valor da oferta
$amountFromFront = isset($input['amount']) ? (int)$input['amount'] : 0;

// Valor da oferta na CinqPay: 2167 (R$ 21,67)
$amount = $amountFromFront > 0 ? $amountFromFront : 2167;

$utm = [];
if (!empty($input['utmQuery'])) {
    $utmDecoded = json_decode($input['utmQuery'], true);
    if (is_array($utmDecoded)) {
        $utm = $utmDecoded;
    }
}

// =====================================
// CONFIG CINQPAY
// =====================================

// COLE SEU TOKEN AQUI EM UMA LINHA SÓ
$CINQPAY_TOKEN = 'qY8Ioi9Wj1HrhR9OnsUEykIN9eDqCJmW6AJyoHO0hXiA4joMpqSwWtkLHj6t';

// Hashes que você já tem
$CINQPAY_PRODUCT_HASH = 'ib7hi8xeid';
$CINQPAY_OFFER_HASH   = 'evg6w3tiei';

$BASE_URL = 'https://api.cinqpay.com.br/api/public/v1';
$API_URL  = $BASE_URL . '/transactions?api_token=' . urlencode($CINQPAY_TOKEN);

// =====================================
// Validação
// =====================================
if ($amount <= 0) {
    echo json_encode([
        'success' => false,
        'error'   => 'Valor inválido.'
    ]);
    exit;
}

// =====================================
// Gera dados aleatórios do “cliente”
// =====================================
$nomeCliente   = gerarNome();
$cpfCliente    = gerarCPF();          // só números
$telCliente    = gerarTelefone();
$emailCliente  = gerarEmail($nomeCliente);

// =====================================
// Monta payload EXATAMENTE como a API pediu
// =====================================
$payload = [
    "amount"         => $amount,
    "offer_hash"     => $CINQPAY_OFFER_HASH,
    "payment_method" => "pix",
    "installments"   => 1, // 1 parcela (PIX)

    "customer" => [
        "name"         => $nomeCliente,
        "email"        => $emailCliente,
        "phone_number" => $telCliente,
        "document"     => $cpfCliente,     // CPF sem máscara
        "street_name"  => "Rua Exemplo",
        "number"       => "123",
        "complement"   => "Sala 1",
        "neighborhood" => "Centro",
        "city"         => "São Paulo",
        "state"        => "SP",
        "zip_code"     => "01001000"
    ],

    "cart" => [
        [
            "product_hash"   => $CINQPAY_PRODUCT_HASH,
            "title"          => "Taxa TTK",
            "cover"          => null,
            "price"          => $amount,
            "quantity"       => 1,
            "operation_type" => 1,
            "tangible"       => false
        ]
    ],

    "expire_in_days"     => 1,
    "transaction_origin" => "api",

    "tracking" => [
        "utm_source"   => $utm['utm_source']   ?? '',
        "utm_medium"   => $utm['utm_medium']   ?? '',
        "utm_campaign" => $utm['utm_campaign'] ?? '',
        "utm_term"     => $utm['utm_term']     ?? '',
        "utm_content"  => $utm['utm_content']  ?? ''
    ],

    "postback_url" => "https://seusite.com/webhook/cinqpay" // troque depois se quiser
];

// =====================================
// Chamada à API
// =====================================
$ch = curl_init($API_URL);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Accept: application/json',
    'Authorization: Bearer ' . $CINQPAY_TOKEN,
]);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 30);

$response  = curl_exec($ch);
$httpCode  = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$data = json_decode($response, true);

// =====================================
// Erro de comunicação
// =====================================
if ($response === false || $httpCode === 0) {
    echo json_encode([
        'success' => false,
        'error'   => 'Erro ao comunicar com a CinqPay.'
    ]);
    exit;
}

// =====================================
// Trata 422 mostrando motivo exato
// =====================================
if ($httpCode == 422 && is_array($data)) {
    $msg = $data['message'] ?? 'Erro 422 na API CinqPay.';
    if (!empty($data['errors']) && is_array($data['errors'])) {
        foreach ($data['errors'] as $field => $errs) {
            $lista = is_array($errs) ? implode(', ', $errs) : $errs;
            $msg  .= " | {$field}: {$lista}";
        }
    }

    echo json_encode([
        'success' => false,
        'error'   => $msg,
        'raw'     => $data
    ]);
    exit;
}

// =====================================
// Outros erros HTTP
// =====================================
if ($httpCode < 200 || $httpCode >= 300 || !is_array($data)) {
    echo json_encode([
        'success' => false,
        'error'   => "Erro na API CinqPay (HTTP {$httpCode})",
        'raw'     => $data ?? $response
    ]);
    exit;
}

// =====================================
// Pega hash da transação e código PIX
// =====================================
$transactionHash = $data['hash']       // ex: "usgvzez6du"
    ?? $data['transaction']            // ex: "600e04ea544e0aadad91d888e1e14e"
    ?? null;

$pixCode = $data['pix']['pix_qr_code'] // copia-e-cola do PIX
    ?? null;

// Se não tiver código PIX, não tem como gerar QR
if (!$pixCode) {
    echo json_encode([
        'success' => false,
        'error'   => 'CinqPay não retornou pix.pix_qr_code na resposta.',
        'raw'     => $data
    ]);
    exit;
}

// =====================================
// Resposta no formato que seu JS espera
// =====================================
echo json_encode([
    'success' => true,
    'amount'  => $amount,
    'data'    => [
        'transactionId' => $transactionHash,
        'pix' => [
            'pix_qr_code' => $pixCode
        ]
    ]
]);
