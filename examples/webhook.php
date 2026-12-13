<?php
// Webhook endpoint: verify the signature on the raw body, then act on the event.
require __DIR__ . '/../vendor/autoload.php';

use RegalID\Exception\SignatureVerificationException;
use RegalID\Webhook;

$payload = file_get_contents('php://input');
$header = $_SERVER['HTTP_X_REGALID_SIGNATURE'] ?? '';
try {
    $event = Webhook::constructEvent($payload, $header, getenv('REGALID_WEBHOOK_SECRET'));
} catch (SignatureVerificationException $e) {
    http_response_code(400);
    exit;
}
if ($event['event'] === 'session.finished' && $event['session']->status === 'approved') {
    // mark the user with reference $event['session']->reference as verified
}
http_response_code(200);
