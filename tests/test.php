<?php
declare(strict_types=1);
require __DIR__ . '/../src/PayTR.php';
use Sevimoglu\PayTR\PayTR;

$hata = 0;
$t = function (string $ad, bool $k) use (&$hata) { echo ($k ? 'OK   ' : 'HATA ') . $ad . PHP_EOL; if (!$k) $hata++; };

$p = new PayTR('123456', 'KEY', 'SALT', true);
$sepet = PayTR::sepet([['Ürün A', 18, 1], ['Ürün B', '33.25', 2]]);
$t('sepet json', json_decode(base64_decode($sepet), true) === [['Ürün A', '18.00', 1], ['Ürün B', '33.25', 2]]);

$beklenen = base64_encode(hash_hmac('sha256', '123456' . '1.2.3.4' . 'SIP1' . 'a@b.com' . '8450' . $sepet . '0' . '0' . 'TL' . '1' . 'SALT', 'KEY', true));
$t('token imzasi', $p->tokenImzasi('1.2.3.4', 'SIP1', 'a@b.com', 8450, $sepet) === $beklenen);

$f = $p->tokenAlanlari(['user_ip' => '1.2.3.4', 'merchant_oid' => 'SIP1', 'email' => 'a@b.com', 'payment_amount' => 8450, 'user_basket' => $sepet, 'user_name' => 'Ad Soyad', 'user_address' => 'Adres', 'user_phone' => '05321234567', 'merchant_ok_url' => 'https://ornek.com/ok', 'merchant_fail_url' => 'https://ornek.com/fail']);
$t('alanlar test_mode', $f['test_mode'] === 1 && $f['paytr_token'] === $beklenen && $f['currency'] === 'TL');

$cb = ['merchant_oid' => 'SIP1', 'status' => 'success', 'total_amount' => '8450'];
$cb['hash'] = base64_encode(hash_hmac('sha256', 'SIP1' . 'SALT' . 'success' . '8450', 'KEY', true));
$t('callback gecerli', $p->callbackDogrula($cb));
$cb['total_amount'] = '9999';
$t('callback degistirilmis', !$p->callbackDogrula($cb));
$t('callback eksik alan', !$p->callbackDogrula(['merchant_oid' => 'SIP1']));
$t('iframe url', PayTR::iframeUrl('abc') === 'https://www.paytr.com/odeme/guvenli/abc');
exit($hata ? 1 : 0);
