# chisquare/envelope-sdk (PHP)

The Envelope API for PHP 8.1+: send and receive mail, inboxes, domains, webhooks. Needs ext-curl and ext-json.

```sh
composer require chisquare/envelope-sdk
```

```php
$envelope = new Envelope\Envelope(getenv('ENVELOPE_API_KEY'));
$sent = $envelope->messages->send(
    ['from' => 'hello@yourdomain.com', 'to' => ['ada@example.com'], 'subject' => 'Hello', 'text' => 'Sent with Envelope.'],
    ['idempotencyKey' => $orderId],
);

// In your webhook handler:
$event = Envelope\Webhook::verify(file_get_contents('php://input'), $_SERVER['HTTP_ENVELOPE_SIGNATURE'] ?? '', $secret);
```

Example: `php examples/send.php`. Tests: `composer test`.

## Webhooks

Every delivery is signed in the `Envelope-Signature` header: `t=<unix>,v1=<hex HMAC-SHA256 of "<t>.<raw body>">`. While a secret is being rotated there is one `v1` per secret. Verify against the raw body, before parsing it; deliveries more than 5 minutes old are refused as replays. Deliveries are at least once: use the event `id` to drop repeats.

## Errors and lists

A failed request raises an error carrying the HTTP status, the API's stable `code` (`not_found`, `rate_limited`…), the message, and `Retry-After` on 429 and 503. Lists that page return the items with a next cursor; pass it back as `cursor` for the next page.

## Generated

The operations and types are generated from the API's OpenAPI document and event catalog (`openapi/v1.json`, `openapi/events.json` in envelope-gox-apps, `cmd/gensdk`). Do not edit generated files; regenerate them.

Reference: https://onenvelope.com/docs/api
