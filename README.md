# paytr-iframe-php — PayTR iFrame API için PHP yardımcı sınıfı

PayTR sanal POS **iFrame API** entegrasyonunu tek sınıfta toplayan, bağımlılıksız PHP 8 kütüphanesi:

- `getToken()` — ödeme formu için token alır (`paytr_token` imzasını kendisi üretir)
- `PayTR::sepet()` — sepeti PayTR'nin beklediği base64(JSON) biçimine çevirir
- `PayTR::iframeUrl()` — iframe adresini üretir
- `callbackDogrula()` — Bildirim URL'ine gelen POST'un hash'ini `hash_equals` ile doğrular

Bu sınıf, canlıda çalışan e-ticaret ve araç kiralama projelerimde kullandığım entegrasyonun sadeleştirilmiş halidir.

## Kurulum

```json
{
  "repositories": [{ "type": "vcs", "url": "https://github.com/sevimoglu35/paytr-iframe-php" }],
  "require": { "sevimoglu35/paytr-iframe": "dev-main" }
}
```

veya `src/PayTR.php` dosyasını projenize kopyalayın.

## Kullanım

```php
use Sevimoglu\PayTR\PayTR;

$paytr = new PayTR($merchantId, $merchantKey, $merchantSalt, testMode: true);

$token = $paytr->getToken([
    'user_ip'           => $_SERVER['REMOTE_ADDR'],
    'merchant_oid'      => 'SIP' . time(),
    'email'             => 'musteri@ornek.com',
    'payment_amount'    => 8450,                      // kuruş: 84,50 TL
    'user_basket'       => PayTR::sepet([['Örnek Ürün', '84.50', 1]]),
    'user_name'         => 'Ad Soyad',
    'user_address'      => 'Adres',
    'user_phone'        => '05321234567',
    'merchant_ok_url'   => 'https://siteniz.com/odeme-basarili',
    'merchant_fail_url' => 'https://siteniz.com/odeme-hatali',
]);

echo '<iframe src="' . PayTR::iframeUrl($token) . '" ...></iframe>';
```

Bildirim URL'i:

```php
if (!$paytr->callbackDogrula($_POST)) { http_response_code(400); exit; }
if ($_POST['status'] === 'success') { /* siparişi onayla (tekrarlı bildirime dikkat) */ }
echo 'OK';
```

Tam örnekler: [`ornek/odeme.php`](ornek/odeme.php), [`ornek/bildirim.php`](ornek/bildirim.php).

## Önemli notlar

- Mağaza bilgilerini (`merchant_key`, `merchant_salt`) koda yazmayın; ortam değişkeni veya sunucu dışı yapılandırma dosyasında tutun.
- Siparişin onayını **yalnızca bildirim (callback)** ile yapın; `merchant_ok_url` sayfası tek başına ödeme kanıtı değildir.
- `merchant_oid` yalnızca harf ve rakam içermelidir, her sipariş için benzersiz olmalıdır.

## Test

```bash
php tests/test.php
```

## English

Dependency-free PHP 8 helper for the PayTR (Turkish payment gateway) iFrame API: token request with signature, basket encoding, iframe URL and callback hash verification.

## Lisans

MIT — Hakan Sevimoğlu · [hakansevimoglu.net](https://hakansevimoglu.net/)
