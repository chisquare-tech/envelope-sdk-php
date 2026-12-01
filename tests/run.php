<?php
// Runs the SDK against tests/mock.php: php tests/run.php
declare(strict_types=1);
require __DIR__ . '/autoload.php';

use Envelope\Envelope;
use Envelope\EnvelopeException;
use Envelope\Page;
use Envelope\Webhook;
use Envelope\WebhookVerificationException;

$fail = 0;
function check(bool $ok, string $what): void
{
    global $fail;
    echo ($ok ? 'ok   ' : 'FAIL ') . $what . "\n";
    $fail += $ok ? 0 : 1;
}

$port = 18000 + random_int(0, 999);
$srv = proc_open([PHP_BINARY, '-S', "127.0.0.1:$port", __DIR__ . '/mock.php'], [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']], $pipes);
for ($i = 0; $i < 50 && !@fsockopen('127.0.0.1', $port); $i++) {
    usleep(100000);
}
try {
    $c = new Envelope('env_test_x', "http://127.0.0.1:$port");
    $r = $c->messages->send(['from' => 'a@b.test', 'to' => ['c@d.test'], 'subject' => 'Hi', 'text' => 'x'], ['idempotencyKey' => 'k1']);
    check($r['id'] === 'msg_1' && $r['echo']['subject'] === 'Hi', 'send: key, body and idempotency key go out; data comes back');
    $p = $c->inboxes->list(['cursor' => 'c1', 'limit' => 10]);
    check($p instanceof Page && $p->nextCursor === 'c2' && $p->data[0]['q'] === ['cursor' => 'c1', 'limit' => '10'], 'lists are pages');
    try {
        $c->messages->get('m 1');
        check(false, 'an error is thrown');
    } catch (EnvelopeException $e) {
        check($e->status === 429 && $e->errorCode === 'rate_limited' && $e->getMessage() === 'slow down' && $e->retryAfter === 7, 'errors carry status, code and Retry-After');
    }
} finally {
    proc_terminate($srv);
}

$body = json_encode(['id' => 'ev_1', 'type' => 'message.delivered']);
$t = (string) time();
$sig = fn (string $s, string $ts) => hash_hmac('sha256', "$ts.$body", $s);
check(Webhook::verify($body, "t=$t,v1=" . $sig('whsec_a', $t), 'whsec_a')['type'] === 'message.delivered', 'a good signature passes');
check(Webhook::verify($body, "t=$t,v1=" . $sig('whsec_old', $t) . ',v1=' . $sig('whsec_a', $t), 'whsec_a')['id'] === 'ev_1', 'either signature passes while a secret rotates');
$old = (string) (time() - 600);
foreach (["t=$t,v1=" . $sig('whsec_b', $t), "t=$old,v1=" . $sig('whsec_a', $old), "t=$t", 'junk'] as $h) {
    try {
        Webhook::verify($body, $h, 'whsec_a');
        check(false, "refused: $h");
    } catch (WebhookVerificationException) {
        check(true, 'refused: ' . substr($h, 0, 20));
    }
}
exit($fail ? 1 : 0);
