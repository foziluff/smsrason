<?php

namespace Foziluff\SmsRason\Services;

use Foziluff\SmsRason\Exceptions\SmsAccountBlockedException;
use Foziluff\SmsRason\Exceptions\SmsAlreadySentException;
use Foziluff\SmsRason\Exceptions\SmsBalanceInsufficientException;
use Foziluff\SmsRason\Exceptions\SmsException;
use Foziluff\SmsRason\Exceptions\SmsGatewayUnavailableException;
use Foziluff\SmsRason\Exceptions\SmsKeyRejectedException;
use Foziluff\SmsRason\Exceptions\SmsNotConfiguredException;
use Foziluff\SmsRason\Exceptions\SmsRateLimitedException;
use Foziluff\SmsRason\Exceptions\SmsRejectedException;
use Foziluff\SmsRason\Support\Phone;
use Foziluff\SmsRason\Support\SmsReference;
use Foziluff\SmsRason\Support\SmsSent;
use Foziluff\SmsRason\Support\SmsText;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Sleep;

/**
 * SmsRason (Sendline): `POST /messages`, `POST /messages/bulk` by the integration key. The key names the
 * sender, so there is no sender field. Every message carries a `client_reference`: a repeat with it is answered
 * with the same message and charged once, so a timeout or a 5xx is retried with the same reference.
 * The log never holds the phone, the text or the key.
 */
readonly class SmsRasonService
{
    /** Numbers in one bulk request. */
    public const int BULK_MAX = 500;

    /** Requests per message when the gateway is down (5xx, timeout, dropped connection): the first and 3 retries. */
    private const int ATTEMPTS = 4;

    /** Seconds before each retry. */
    private const array BACKOFF = [1, 2, 4];

    /** Rounds of a bulk without the numbers the gateway refused. */
    private const int REFUSAL_ROUNDS = 3;

    /** Waits for the per-minute limit (600 messages, a bulk of N weighs N) before giving up. */
    private const int LIMIT_WAITS = 5;

    /** The longest wait for the limit, whatever the gateway asks. */
    private const int MAX_RETRY_AFTER = 120;

    private const int HTTP_OK = 200;

    private const int HTTP_CREATED = 201;

    private const int HTTP_BAD_REQUEST = 400;

    private const int HTTP_SERVER_ERROR = 500;

    private const string LOG = '[SMS] SmsRason';

    /**
     * @param  array{url?: string|null, key?: string|null, connect_timeout?: int, timeout?: int}  $config
     */
    public function __construct(private array $config) {}

    /** Whether the gateway key and address are set. */
    public function configured(): bool
    {
        return filled($this->config['key'] ?? null) && filled($this->config['url'] ?? null);
    }

    /** The gateway host, safe to show an administrator (never the key). */
    public function host(): ?string
    {
        return parse_url((string) ($this->config['url'] ?? ''), PHP_URL_HOST) ?: null;
    }

    /**
     * One SMS. The phone in any format (`+992 90 123 45 67`, `901234567`).
     *
     * @param  string|null  $reference  a repeat with the same reference is not charged again; null makes a new one
     * @param  bool  $wait  wait out the per-minute limit (queues, cron); a page had better get the error at once
     *
     * @throws SmsException any failure, by its class
     */
    public function send(string $phone, string $text, ?string $reference = null, bool $wait = false): SmsSent
    {
        $this->assertConfigured();
        $reference ??= SmsReference::generate();
        SmsReference::assertValid($reference);

        $normalized = Phone::normalize($phone);
        if ($normalized === null || ! SmsText::fits($text)) {
            throw new SmsRejectedException;
        }

        $body = $this->post('messages', ['phone' => $normalized, 'text' => $text, 'client_reference' => $reference], $reference, $wait,
            fn (array $body) => is_int($body['id'] ?? null));

        return new SmsSent([$body['id']], $body['cost']);
    }

    /**
     * One text to many numbers. Non-Tajik numbers and duplicates are left out (counted as rejected), the rest
     * goes in requests of 500 (`<reference>.p1`, `.p2`, …). Numbers the gateway refuses are left out and
     * the rest is sent again under a new reference (`.r1`, `.r2`).
     *
     * @param  iterable<string|null>  $phones
     *
     * @throws SmsException any failure, by its class
     */
    public function bulk(iterable $phones, string $text, ?string $reference = null, bool $wait = false): SmsSent
    {
        $this->assertConfigured();
        $reference ??= SmsReference::generate('bulk');
        SmsReference::assertValid($reference, bulk: true);

        if (! SmsText::fits($text)) {
            throw new SmsRejectedException;
        }

        $valid = [];
        $rejected = 0;
        foreach ($phones as $phone) {
            $normalized = Phone::normalize($phone);
            if ($normalized === null || isset($valid[$normalized])) {
                $rejected++;
            } else {
                $valid[$normalized] = $normalized;
            }
        }
        if ($valid === []) {
            return new SmsSent(rejected: $rejected);
        }

        $chunks = array_chunk(array_values($valid), self::BULK_MAX);
        $sent = new SmsSent(rejected: $rejected);
        foreach ($chunks as $index => $chunk) {
            $chunkReference = count($chunks) > 1 ? "$reference.p".($index + 1) : $reference;
            $sent = $sent->plus($this->sendChunk($chunk, $text, $chunkReference, $wait));
        }

        return $sent;
    }

    /** @param  list<string>  $phones */
    private function sendChunk(array $phones, string $text, string $reference, bool $wait): SmsSent
    {
        $rejected = 0;
        $attemptReference = $reference;
        for ($round = 1; ; $round++) {
            try {
                $body = $this->post('messages/bulk', ['phones' => $phones, 'text' => $text, 'client_reference' => $attemptReference], $attemptReference, $wait,
                    fn (array $body) => is_array($body['ids'] ?? null) && array_is_list($body['ids']) && count($body['ids']) === count($phones)
                        && array_filter($body['ids'], fn ($id) => ! is_int($id)) === []);
            } catch (SmsRejectedException $e) {
                // Positions out of the list mean an undocumented answer: give up.
                $refused = array_intersect_key($phones, array_flip($e->positions));
                if ($refused === [] || count($refused) !== count($e->positions) || $round > self::REFUSAL_ROUNDS) {
                    throw $e;
                }
                $rejected += count($refused);
                $phones = array_values(array_diff_key($phones, $refused));
                if ($phones === []) {
                    return new SmsSent(rejected: $rejected);
                }
                $attemptReference = "$reference.r$round";

                continue;
            }

            return new SmsSent($body['ids'], $body['cost'], $rejected);
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  callable(array<string, mixed>): bool  $wellFormed  whether a 2xx body is the documented answer
     * @return array<string, mixed> the answer of a 201 (taken) or a 200 (a repeat: the same message, not charged again)
     */
    private function post(string $path, array $payload, string $reference, bool $wait, callable $wellFormed): array
    {
        $attempt = 0;
        $limitWaits = 0;
        // An attempt that may have reached the gateway (cut off, 5xx): its repeat's 200 is this call's charge.
        $unsure = false;
        while (true) {
            $attempt++;
            try {
                $response = $this->client()->post($path, $payload);
            } catch (ConnectionException) {
                $response = null;
            }
            $status = $response?->status();
            $body = $response?->json();

            if (in_array($status, [self::HTTP_CREATED, self::HTTP_OK], true) && is_array($body) && is_int($body['cost'] ?? null) && $body['cost'] >= 0 && $wellFormed($body)) {
                Log::info(self::LOG.' took the message', ['reference' => $reference, 'status' => $status, 'count' => count($body['ids'] ?? [1]), 'cost' => $body['cost']]);

                // A repeat (200) of an earlier call is the message taken then: nothing is charged now.
                return $status === self::HTTP_OK && ! $unsure ? ['cost' => 0] + $body : $body;
            }

            if ($status === 429) {
                if (! $wait || ++$limitWaits > self::LIMIT_WAITS) {
                    Log::warning(self::LOG.' limit reached', ['reference' => $reference]);
                    throw new SmsRateLimitedException;
                }
                $seconds = $this->retryAfter($response);
                Log::info(self::LOG.' limit reached, waiting', ['reference' => $reference, 'seconds' => $seconds]);
                Sleep::for($seconds)->seconds();
                $attempt--;

                continue;
            }

            // Down, cut off or an undocumented answer: the same reference is never charged twice.
            $retry = $status === null || $status >= self::HTTP_SERVER_ERROR || $status < self::HTTP_BAD_REQUEST;
            if ($retry && $attempt < self::ATTEMPTS) {
                $unsure = true;
                Log::warning(self::LOG.' failed, retrying', ['reference' => $reference, 'status' => $status, 'attempt' => $attempt]);
                Sleep::for(self::BACKOFF[$attempt - 1])->seconds();

                continue;
            }

            Log::warning(self::LOG.' refused the message', ['reference' => $reference, 'status' => $status, 'attempt' => $attempt]);
            throw match ($status) {
                401 => new SmsKeyRejectedException,
                402 => new SmsBalanceInsufficientException,
                403 => new SmsAccountBlockedException,
                409 => new SmsAlreadySentException,
                422 => new SmsRejectedException($this->refusedPositions($body)),
                default => new SmsGatewayUnavailableException,
            };
        }
    }

    private function assertConfigured(): void
    {
        if (! $this->configured()) {
            throw new SmsNotConfiguredException;
        }
    }

    private function client(): PendingRequest
    {
        $locale = App::getLocale();

        return Http::baseUrl(rtrim((string) ($this->config['url'] ?? ''), '/'))
            ->withToken((string) ($this->config['key'] ?? ''))
            ->acceptJson()
            ->asJson()
            ->withHeaders(['Accept-Language' => in_array($locale, ['ru', 'tg', 'en'], true) ? $locale : 'ru'])
            ->connectTimeout((int) ($this->config['connect_timeout'] ?? 5))
            ->timeout((int) ($this->config['timeout'] ?? 15));
    }

    /** Seconds to wait from `retry_after` of the body or the `Retry-After` header; a minute when neither says. */
    private function retryAfter(Response $response): int
    {
        $seconds = $response->json('retry_after');
        if (! is_int($seconds)) {
            $header = $response->header('Retry-After');
            $seconds = ctype_digit($header) ? (int) $header : 60;
        }

        return min(max($seconds, 1), self::MAX_RETRY_AFTER);
    }

    /**
     * The refused numbers of a bulk: `errors` keyed `phones.N`.
     *
     * @return list<int>
     */
    private function refusedPositions(mixed $body): array
    {
        $errors = is_array($body) && is_array($body['errors'] ?? null) ? $body['errors'] : [];
        $positions = [];
        foreach (array_keys($errors) as $key) {
            if (preg_match('/^phones\.(\d{1,3})$/D', (string) $key, $match) === 1) {
                $positions[] = (int) $match[1];
            }
        }

        return $positions;
    }
}
