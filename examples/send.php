<?php
// Sends one message and prints its id. With a test key (env_test_…) it is captured, not delivered.
//   ENVELOPE_API_KEY=env_test_… ENVELOPE_FROM=hello@yourdomain.com ENVELOPE_TO=you@example.com php examples/send.php
declare(strict_types=1);
require __DIR__ . '/../tests/autoload.php';

$envelope = new Envelope\Envelope(getenv('ENVELOPE_API_KEY') ?: '', getenv('ENVELOPE_BASE_URL') ?: Envelope\Envelope::DEFAULT_BASE_URL);
$sent = $envelope->messages->send(
    ['from' => getenv('ENVELOPE_FROM'), 'to' => [getenv('ENVELOPE_TO')], 'subject' => 'Hello from the PHP SDK', 'text' => 'Sent with chisquare/envelope-sdk.'],
    ['idempotencyKey' => getenv('ENVELOPE_IDEMPOTENCY_KEY') ?: null],
);
echo $sent['id'], "\n";
