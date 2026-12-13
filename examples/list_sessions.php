<?php
// Reconcile: walk every session in review, across pages.
require __DIR__ . '/../vendor/autoload.php';

$rid = new RegalID\RegalID(getenv('REGALID_SECRET_KEY'));
foreach ($rid->sessions->all(['status' => 'review', 'limit' => 100]) as $s) {
    echo $s->id, ' ', $s->reference, ' ', $s->created, PHP_EOL;
}
