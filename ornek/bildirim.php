<?php
// Örnek: PayTR Bildirim URL'i (mağaza panelinde tanımlanır)
require __DIR__ . '/../src/PayTR.php';
use Sevimoglu\PayTR\PayTR;

$paytr = new PayTR(getenv('PAYTR_MERCHANT_ID'), getenv('PAYTR_MERCHANT_KEY'), getenv('PAYTR_MERCHANT_SALT'));

if (!$paytr->callbackDogrula($_POST)) {
    http_response_code(400);
    exit('PAYTR notification failed: bad hash');
}

if ($_POST['status'] === 'success') {
    // Siparişi onayla. Aynı merchant_oid için bildirim birden fazla gelebilir:
    // sipariş zaten onaylıysa tekrar işlem yapmayın.
} else {
    // Ödeme başarısız: $_POST['failed_reason_msg']
}

echo 'OK'; // PayTR "OK" yanıtı almazsa bildirimi tekrar gönderir
