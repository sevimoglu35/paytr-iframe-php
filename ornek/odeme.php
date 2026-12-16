<?php
// Örnek: sipariş için PayTR iframe ödeme sayfası
require __DIR__ . '/../src/PayTR.php';
use Sevimoglu\PayTR\PayTR;

$paytr = new PayTR(getenv('PAYTR_MERCHANT_ID'), getenv('PAYTR_MERCHANT_KEY'), getenv('PAYTR_MERCHANT_SALT'), testMode: true);

$siparisNo = 'SIP' . time();                       // yalnızca harf ve rakam
$token = $paytr->getToken([
    'user_ip'           => $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'],
    'merchant_oid'      => $siparisNo,
    'email'             => 'musteri@ornek.com',
    'payment_amount'    => 8450,                    // 84,50 TL → kuruş
    'user_basket'       => PayTR::sepet([['Örnek Ürün', '84.50', 1]]),
    'user_name'         => 'Ad Soyad',
    'user_address'      => 'Adres',
    'user_phone'        => '05321234567',
    'merchant_ok_url'   => 'https://siteniz.com/odeme-basarili',
    'merchant_fail_url' => 'https://siteniz.com/odeme-hatali',
]);
?>
<script src="https://www.paytr.com/js/iframeResizer.min.js"></script>
<iframe src="<?= htmlspecialchars(PayTR::iframeUrl($token)) ?>" id="paytriframe" frameborder="0" scrolling="no" style="width:100%;"></iframe>
<script>iFrameResize({}, '#paytriframe');</script>
