<?php
declare(strict_types=1);

namespace Sevimoglu\PayTR;

/**
 * PayTR iFrame API için bağımlılıksız yardımcı sınıf.
 * - getToken(): ödeme formu (iframe) token'ı alır
 * - iframeUrl(): token ile iframe adresini üretir
 * - callbackDogrula(): Bildirim URL'ine gelen POST'un hash kontrolü
 */
final class PayTR
{
    public const TOKEN_URL = 'https://www.paytr.com/odeme/api/get-token';
    public const IFRAME_URL = 'https://www.paytr.com/odeme/guvenli/';

    public function __construct(
        private string $merchantId,
        private string $merchantKey,
        private string $merchantSalt,
        private bool $testMode = false,
    ) {}

    /**
     * Sepeti PayTR biçimine çevirir: [[ad, birim fiyat "18.00", adet], ...] → base64(JSON).
     * @param array<int, array{0:string,1:float|string,2:int}> $sepet
     */
    public static function sepet(array $sepet): string
    {
        $satirlar = array_map(
            fn($u) => [(string)$u[0], number_format((float)$u[1], 2, '.', ''), (int)$u[2]],
            $sepet
        );
        return base64_encode(json_encode($satirlar, JSON_UNESCAPED_UNICODE) ?: '[]');
    }

    /** Token isteği için imza (paytr_token). Tutar kuruş cinsinden tamsayıdır (ör. 34,56 TL → 3456). */
    public function tokenImzasi(string $userIp, string $merchantOid, string $email, int $tutarKurus, string $userBasket, int $noInstallment = 0, int $maxInstallment = 0, string $currency = 'TL'): string
    {
        $hashStr = $this->merchantId . $userIp . $merchantOid . $email . $tutarKurus . $userBasket
            . $noInstallment . $maxInstallment . $currency . ($this->testMode ? '1' : '0');
        return base64_encode(hash_hmac('sha256', $hashStr . $this->merchantSalt, $this->merchantKey, true));
    }

    /**
     * Token isteği için gönderilecek POST alanları.
     * @param array{user_ip:string,merchant_oid:string,email:string,payment_amount:int,user_basket:string,user_name:string,user_address:string,user_phone:string,merchant_ok_url:string,merchant_fail_url:string,no_installment?:int,max_installment?:int,currency?:string,timeout_limit?:int,debug_on?:int,lang?:string} $p
     * @return array<string, string|int>
     */
    public function tokenAlanlari(array $p): array
    {
        $no = $p['no_installment'] ?? 0;
        $max = $p['max_installment'] ?? 0;
        $cur = $p['currency'] ?? 'TL';
        return [
            'merchant_id' => $this->merchantId,
            'user_ip' => $p['user_ip'],
            'merchant_oid' => $p['merchant_oid'],
            'email' => $p['email'],
            'payment_amount' => $p['payment_amount'],
            'paytr_token' => $this->tokenImzasi($p['user_ip'], $p['merchant_oid'], $p['email'], $p['payment_amount'], $p['user_basket'], $no, $max, $cur),
            'user_basket' => $p['user_basket'],
            'debug_on' => $p['debug_on'] ?? 0,
            'no_installment' => $no,
            'max_installment' => $max,
            'user_name' => $p['user_name'],
            'user_address' => $p['user_address'],
            'user_phone' => $p['user_phone'],
            'merchant_ok_url' => $p['merchant_ok_url'],
            'merchant_fail_url' => $p['merchant_fail_url'],
            'timeout_limit' => $p['timeout_limit'] ?? 30,
            'currency' => $cur,
            'test_mode' => $this->testMode ? 1 : 0,
            'lang' => $p['lang'] ?? 'tr',
        ];
    }

    /**
     * PayTR'dan iframe token'ı alır. Hata durumunda RuntimeException fırlatır.
     * @param array<string, mixed> $p tokenAlanlari() parametreleri
     */
    public function getToken(array $p): string
    {
        $ch = curl_init(self::TOKEN_URL);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $this->tokenAlanlari($p),
            CURLOPT_FRESH_CONNECT => true,
            CURLOPT_TIMEOUT => 20,
        ]);
        $yanit = curl_exec($ch);
        $hata = curl_error($ch);
        curl_close($ch);
        if ($yanit === false) {
            throw new \RuntimeException('PayTR bağlantı hatası: ' . $hata);
        }
        $j = json_decode((string)$yanit, true);
        if (!is_array($j) || ($j['status'] ?? '') !== 'success') {
            throw new \RuntimeException('PayTR token hatası: ' . ($j['reason'] ?? (string)$yanit));
        }
        return (string)$j['token'];
    }

    public static function iframeUrl(string $token): string
    {
        return self::IFRAME_URL . rawurlencode($token);
    }

    /** Bildirim (callback) POST'unun imzasını doğrular. Doğruysa yanıt olarak "OK" yazdırılmalıdır. */
    public function callbackDogrula(array $post): bool
    {
        foreach (['merchant_oid', 'status', 'total_amount', 'hash'] as $k) {
            if (!isset($post[$k])) {
                return false;
            }
        }
        $beklenen = base64_encode(hash_hmac('sha256', $post['merchant_oid'] . $this->merchantSalt . $post['status'] . $post['total_amount'], $this->merchantKey, true));
        return hash_equals($beklenen, (string)$post['hash']);
    }
}
