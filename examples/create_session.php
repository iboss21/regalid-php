<?php
// Server side: create a session and send the person to its URL.
require __DIR__ . '/../vendor/autoload.php';

$rid = new RegalID\RegalID(getenv('REGALID_SECRET_KEY'));
$session = $rid->sessions->create([
    'reference' => 'user_42',
    'return_url' => 'https://example.com/verified',
    'metadata' => ['plan' => 'pro'],
]);
header('Location: ' . $session->url, true, 303);
