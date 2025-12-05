<?php
// ====== IOF • PARADISE PIX (arquivo único) ======
date_default_timezone_set('America/Fortaleza');

/* ===== CONFIG ===== */
$API_TOKEN              = 'sk_62e793037ed2b81d95f7dad6e9231cae1a7a555e0ff1292067b10342207a5c67';
$PRODUCT_HASH           = 'prod_94c9588196e69af9';
$PRODUCT_TITLE          = 'UP 1';
$AMOUNT_CENTS_DEFAULT   = 2874; // R$ 26,48
$UPSELL_URL             = 'https://pagamentovirtual.shop/tiktok/uppp3/';
/* =================== */

function cents_from_any($v, $fallback){
  if ($v === null || $v === '') return $fallback;
  if (preg_match('/^\d+$/', (string)$v)) return intval($v);
  $v = str_replace(['.', ','], ['.', '.'], $v);
  return max(0, (int)round((float)$v * 100));
}
function out_json($code, $data){ http_response_code($code); header('Content-Type: application/json; charset=utf-8'); echo json_encode($data, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES); exit; }

// ========= ENDPOINT AJAX: cria PIX =========
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $amount = cents_from_any($_POST['total_amount'] ?? null, $AMOUNT_CENTS_DEFAULT);
  $utms   = $_POST['utms'] ?? [];
  $payload = [
    "amount"      => $amount,
    "description" => $PRODUCT_TITLE,
    "reference"   => 'CKO-'.bin2hex(random_bytes(4)).'-'.time(),
    "productHash" => $PRODUCT_HASH,
    "checkoutUrl" => $_POST['checkout_url'] ?? '',
    "orderbump"   => array_values(array_filter($_POST['orderbump'] ?? [])),
    "customer"    => [
      "name"     => $_POST['name']  ?? 'Cliente',
      "email"    => $_POST['email'] ?? ('cliente'.mt_rand(100,999).'@exemplo.com'),
      "document" => preg_replace('/\D/','', $_POST['document'] ?? '00000000000'),
      "phone"    => preg_replace('/\D/','', $_POST['phone_number'] ?? ('8599'.mt_rand(1000000,9999999)))
    ]
  ];
  if (!empty($utms) && is_array($utms)) {
    $tk = [];
    foreach (['utm_source','utm_medium','utm_campaign','utm_content','utm_term','src','sck','fbc','fbp','click_id'] as $k) {
      if (!empty($utms[$k])) $tk[$k] = $utms[$k];
    }
    if ($tk) $payload['tracking'] = $tk;
  }

  $ch = curl_init('https://multi.paradisepags.com/api/v1/transaction.php');
  curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_HTTPHEADER     => [
      'Content-Type: application/json',
      'Accept: application/json',
      'X-API-Key: '.$API_TOKEN
    ],
    CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE),
    CURLOPT_TIMEOUT        => 30
  ]);
  $resp = curl_exec($ch);
  $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
  $err  = curl_error($ch);
  curl_close($ch);

  if ($err) out_json(500, ['error'=>'cURL Error: '.$err]);
  $j = json_decode($resp, true);
  if ($code>=200 && $code<300 && is_array($j)) {
    $tx = $j['transaction'] ?? $j;
    out_json($code, [
      'hash' => $tx['id'] ?? null,
      'pix'  => [
        'pix_qr_code' => $tx['qr_code'] ?? '',
        'expires_at'  => $tx['expires_at'] ?? null
      ],
      'amount' => $amount
    ]);
  }
  out_json($code ?: 400, is_array($j)? $j : ['error'=>$resp ?: 'Erro desconhecido']);
}

$AMOUNT_CENTS = cents_from_any($_GET['amount'] ?? null, $AMOUNT_CENTS_DEFAULT);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Pagamento PIX - TikTok Shop</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/gh/davidshimjs/qrcodejs/qrcode.min.js"></script>
  <style>
    * { 
      margin: 0; 
      padding: 0; 
      box-sizing: border-box; 
    }
    
    body { 
      font-family: 'Inter', sans-serif; 
      background: linear-gradient(135deg, #ff0050 0%, #00f2ea 100%);
      min-height: 100vh;
      padding: 20px;
      display: flex;
      align-items: center;
      justify-content: center;
    }
    
    .container {
      background: white;
      border-radius: 20px;
      padding: 30px;
      box-shadow: 0 20px 40px rgba(0,0,0,0.1);
      max-width: 400px;
      width: 100%;
      text-align: center;
    }
    
    .logo {
      height: 28px;
      margin-bottom: 20px;
    }
    
    .icon-main {
      width: 70px;
      height: 70px;
      background: linear-gradient(135deg, #ff0050, #00f2ea);
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      margin: 0 auto 20px;
      color: white;
      font-size: 28px;
    }
    
    h1 {
      color: #000;
      font-size: 22px;
      font-weight: 700;
      margin-bottom: 8px;
    }
    
    .subtitle {
      color: #666;
      font-size: 14px;
      margin-bottom: 25px;
    }
    
    .amount-card {
      background: linear-gradient(135deg, #ff0050, #ff2a6d);
      color: white;
      padding: 20px;
      border-radius: 16px;
      margin-bottom: 25px;
    }
    
    .amount-label {
      font-size: 14px;
      opacity: 0.9;
      margin-bottom: 5px;
    }
    
    .amount-value {
      font-size: 32px;
      font-weight: 800;
    }
    
    .loading-section {
      padding: 30px;
      background: #f8f9fa;
      border-radius: 16px;
      margin-bottom: 20px;
    }
    
    .spinner {
      width: 50px;
      height: 50px;
      border: 4px solid #e2e8f0;
      border-top: 4px solid #ff0050;
      border-radius: 50%;
      margin: 0 auto 15px;
      animation: spin 1s linear infinite;
    }
    
    @keyframes spin {
      0% { transform: rotate(0deg); }
      100% { transform: rotate(360deg); }
    }
    
    .loading-text {
      color: #ff0050;
      font-weight: 600;
      font-size: 16px;
    }
    
    .qr-section {
      display: none;
      margin-bottom: 20px;
    }
    
    #qrcode {
      display: inline-block;
      padding: 15px;
      background: white;
      border-radius: 12px;
      box-shadow: 0 5px 15px rgba(0,0,0,0.1);
    }
    
    #qrcode canvas {
      width: 240px !important;
      height: 240px !important;
      border-radius: 8px;
    }
    
    .copy-section {
      display: none;
      margin-bottom: 20px;
    }
    
    .copy-input {
      width: 100%;
      padding: 15px;
      border: 2px solid #e8e8e8;
      border-radius: 12px;
      font-size: 14px;
      margin-bottom: 12px;
      background: #f8f9fa;
    }
    
    .copy-btn {
      width: 100%;
      padding: 16px;
      background: linear-gradient(135deg, #00c853, #00e676);
      color: white;
      border: none;
      border-radius: 12px;
      font-weight: 700;
      font-size: 16px;
      cursor: pointer;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      transition: transform 0.2s;
    }
    
    .copy-btn:active {
      transform: scale(0.98);
    }
    
    .instructions {
      background: #f8f9fa;
      padding: 20px;
      border-radius: 12px;
      margin-top: 20px;
    }
    
    .instruction-item {
      display: flex;
      align-items: center;
      gap: 12px;
      margin-bottom: 12px;
      font-size: 14px;
      color: #555;
    }
    
    .instruction-item:last-child {
      margin-bottom: 0;
    }
    
    .instruction-icon {
      width: 24px;
      height: 24px;
      background: #ff0050;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      color: white;
      font-size: 12px;
      flex-shrink: 0;
    }
  </style>
</head>
<body>
  <div class="container">
    <img src="/unnamed copy copy.png" alt="TikTok Shop" class="logo">
    
    <div class="icon-main">
      <i class="fas fa-qrcode"></i>
    </div>
    
    <h1>Pagamento PIX</h1>
    <div class="subtitle">Escaneie o QR Code para pagar</div>
    
    <div class="amount-card">
      <div class="amount-label">Valor a pagar</div>
      <div class="amount-value">R$ <?= number_format($AMOUNT_CENTS/100, 2, ',', '.') ?></div>
    </div>
    
    <div class="loading-section" id="loadingSection">
      <div class="spinner"></div>
      <div class="loading-text">Gerando PIX...</div>
    </div>
    
    <div class="qr-section" id="qrSection">
      <div id="qrcode"></div>
    </div>
    
    <div class="copy-section" id="copySection">
      <input id="emv" class="copy-input" type="text" readonly placeholder="Código PIX será gerado aqui">
      <button id="btnCopy" class="copy-btn">
        <i class="fas fa-copy"></i>
        COPIAR CÓDIGO PIX
      </button>
    </div>
    
    <div class="instructions">
      <div class="instruction-item">
        <div class="instruction-icon">
          <i class="fas fa-camera"></i>
        </div>
        <span>Escaneie o QR Code com seu app bancário</span>
      </div>
      <div class="instruction-item">
        <div class="instruction-icon">
          <i class="fas fa-copy"></i>
        </div>
        <span>Ou copie o código PIX</span>
      </div>
      <div class="instruction-item">
        <div class="instruction-icon">
          <i class="fas fa-check"></i>
        </div>
        <span>Pagamento aprovado em instantes</span>
      </div>
    </div>
  </div>

<script>
const AMOUNT = <?= (int)$AMOUNT_CENTS ?>;
const API_TOKEN = <?= json_encode($API_TOKEN) ?>;
const UPSELL = <?= json_encode($UPSELL_URL) ?>;

const utms = Object.fromEntries(new URLSearchParams(location.search));
function getCookie(n){ const m=document.cookie.match(new RegExp('(^| )'+n+'=([^;]+)')); return m?m[2]:null; }
const fbc=getCookie('_fbc'), fbp=getCookie('_fbp'); if(fbc) utms.fbc=fbc; if(fbp) utms.fbp=fbp;

const loadingSection = document.getElementById('loadingSection');
const qrSection = document.getElementById('qrSection');
const copySection = document.getElementById('copySection');
const emvInput = document.getElementById('emv');
const btnCopy = document.getElementById('btnCopy');
let pollTimer = null;

function buildQR(text){
  const box = document.getElementById('qrcode');
  box.innerHTML = '';
  new QRCode(box, { text, width:240, height:240, correctLevel: QRCode.CorrectLevel.M });
}

function startChecker(hash){
  clearInterval(pollTimer);
  pollTimer = setInterval(async ()=>{
    try{
      const r = await fetch('https://multi.paradisepags.com/api/v1/check_status.php?hash='+encodeURIComponent(hash)+'&_='+(Date.now()), {
        headers: { 'X-API-Key': API_TOKEN }
      });
      if(!r.ok) return;
      const d = await r.json();
      if (d && d.payment_status === 'paid'){
        clearInterval(pollTimer);
        loadingSection.innerHTML = '<div style="color:#00c853; font-size:18px; font-weight:600;"><i class="fas fa-check-circle" style="font-size:24px; margin-bottom:10px;"></i><br>Pagamento aprovado!</div>';
        if (UPSELL){
          const p = new URLSearchParams(utms); p.append('fpay', hash);
          setTimeout(() => {
            location.href = UPSELL + (UPSELL.includes('?')?'&':'?') + p.toString();
          }, 2000);
        }
      }
    }catch(e){}
  }, 1500);
}

async function generatePix(){
  try{
    const fd = new FormData();
    fd.append('total_amount', AMOUNT);
    fd.append('checkout_url', location.href);
    for (const k in utms){ if(utms[k]) fd.append('utms['+k+']', utms[k]); }

    const resp = await fetch(location.href, { method:'POST', body:fd });
    const json = await resp.json();

    if (!resp.ok) throw new Error(json?.message || json?.error || 'Erro ao gerar PIX');

    const emv = json?.pix?.pix_qr_code;
    const hash = json?.hash;
    if (!emv || !hash) throw new Error('Resposta inválida');

    // Mostra QR Code e seção de copiar
    loadingSection.style.display = 'none';
    qrSection.style.display = 'block';
    copySection.style.display = 'block';
    
    emvInput.value = emv;
    buildQR(emv);
    startChecker(hash);
  } catch (e){
    loadingSection.innerHTML = '<div style="color:#ff0050; font-size:16px; font-weight:600;">Erro ao gerar PIX<br><span style="font-size:14px; font-weight:400;">' + (e.message || e) + '</span></div>';
  }
}

btnCopy.addEventListener('click', ()=>{
  const t = emvInput.value || '';
  if (!t) return;
  if (navigator.clipboard && window.isSecureContext){
    navigator.clipboard.writeText(t).then(()=>{
      const originalText = btnCopy.innerHTML;
      btnCopy.innerHTML = '<i class="fas fa-check"></i> CÓDIGO COPIADO!';
      btnCopy.style.background = 'linear-gradient(135deg, #00c853, #00e676)';
      setTimeout(()=> {
        btnCopy.innerHTML = originalText;
      }, 2000);
    });
  } else {
    const ta=document.createElement('textarea'); 
    ta.value=t; 
    document.body.appendChild(ta); 
    ta.select(); 
    document.execCommand('copy'); 
    document.body.removeChild(ta);
    const originalText = btnCopy.innerHTML;
    btnCopy.innerHTML = '<i class="fas fa-check"></i> CÓDIGO COPIADO!';
    btnCopy.style.background = 'linear-gradient(135deg, #00c853, #00e676)';
    setTimeout(()=> {
      btnCopy.innerHTML = originalText;
    }, 2000);
  }
});

// Inicia a geração do PIX
setTimeout(generatePix, 1000);
</script>
</body>
</html>