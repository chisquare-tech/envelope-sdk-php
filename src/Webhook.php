<?php

declare(strict_types=1);

namespace Envelope;

final class Webhook
{
    public const SIGNATURE_HEADER = 'Envelope-Signature';

    /**
     * Checks a delivery and returns its event. $body is the raw request body exactly as received
     * (file_get_contents('php://input')), $header the Envelope-Signature header, $secret the
     * endpoint's signing secret (whsec_…). A delivery signed more than $tolerance seconds from now
     * is refused as a replay.
     *
     * @return array<string, mixed>
     * @throws WebhookVerificationException
     */
    public static function verify(string $body, string $header, string $secret, int $tolerance = 300): array
    {
        $t = '';
        $sigs = [];
        foreach (explode(',', $header) as $part) {
            [$k, $v] = array_pad(explode('=', trim($part), 2), 2, '');
            if ($k === 't') {
                $t = $v;
            } elseif ($k === 'v1' && $v !== '') {
                $sigs[] = $v;
            }
        }
        if (!ctype_digit($t) || $sigs === []) {
            throw new WebhookVerificationException('the webhook signature does not match');
        }
        if (abs(time() - (int) $t) > $tolerance) {
            throw new WebhookVerificationException('the delivery is too old (a replay?)');
        }
        $want = hash_hmac('sha256', $t . '.' . $body, $secret);
        foreach ($sigs as $s) {
            if (hash_equals($want, $s)) {
                return json_decode($body, true, 512, JSON_THROW_ON_ERROR);
            }
        }
        throw new WebhookVerificationException('the webhook signature does not match');
    }
}
