<?php

declare(strict_types=1);

namespace Wexample\PhpRemote\Class;

use DateTimeImmutable;

/**
 * One request that left and what came back, in the one shape every transport
 * reports. RemoteReporter sends it to whoever keeps the traffic.
 *
 * It is made to be kept, so it holds no credential it can recognise: the
 * address loses its user and password; the value of a query parameter named
 * like a credential and every occurrence of a secret the remote declares are
 * replaced by REDACTED — in the address, in the error and in the excerpt
 * alike. The headers and what was sent are no part of it.
 */
final readonly class RemoteCall
{
    public const string REDACTED = '[redacted]';

    /** The characters kept of an address, of an error, of an excerpt. */
    public const int TEXT_LENGTH = 2000;

    /** A secret shorter than this is too common a text to be told from the address around it. */
    public const int SECRET_MIN_LENGTH = 6;

    /** The query parameters whose value is a credential wherever they are met, whatever their case. */
    public const array SECRET_QUERY_PARAMETERS = [
        'access_key',
        'access_token',
        'api-key',
        'api_key',
        'apikey',
        'auth',
        'auth_token',
        'client_secret',
        'key',
        'password',
        'refresh_token',
        'secret',
        'sig',
        'signature',
        'token',
    ];

    public string $method;

    public string $url;

    public ?string $error;

    public ?string $excerpt;

    /**
     * @param string|null       $remoteKey  the remote asked; null for a request no remote claims
     * @param int               $statusCode 0 when nothing came
     * @param float             $duration   milliseconds, as the transport times the transfer
     * @param string|null       $error      why nothing usable came, as the transport says it
     * @param string|null       $excerpt    the beginning of what an error status answered
     * @param list<string|null> $secrets what must not be kept wherever it shows — each as its setting holds it,
     *                                   one left empty being none —; not kept either
     */
    public function __construct(
        public ?string $remoteKey,
        string $method,
        string $url,
        public int $statusCode = 0,
        public float $duration = 0.0,
        ?string $error = null,
        ?string $excerpt = null,
        public int $sentBytes = 0,
        public int $receivedBytes = 0,
        public DateTimeImmutable $startedAt = new DateTimeImmutable(),
        array $secrets = [],
    ) {
        $this->method = strtoupper($method);
        $this->url = self::redact($url, $secrets);
        $this->error = null === $error ? null : self::redact($error, $secrets);
        $this->excerpt = in_array($excerpt, [null, ''], true) ? null : self::redact($excerpt, $secrets);
    }

    /**
     * Where the request went: the host, with its port when the address names one.
     */
    public function getHost(): string
    {
        $port = parse_url($this->url, PHP_URL_PORT);

        return parse_url($this->url, PHP_URL_HOST).(is_int($port) ? ':'.$port : '');
    }

    /**
     * Whether nothing usable came: no answer, one cut on the way, or an error status.
     */
    public function isFailure(): bool
    {
        return null !== $this->error || 0 === $this->statusCode || $this->statusCode >= 400;
    }

    /**
     * @param list<string|null> $secrets
     */
    private static function redact(
        string $text,
        array $secrets
    ): string {
        // What no column takes: bytes that are no UTF-8, and NUL.
        $text = str_replace("\0", '', mb_scrub($text));

        foreach ($secrets as $secret) {
            if (strlen((string) $secret) >= self::SECRET_MIN_LENGTH) {
                // As it is, and as an address writes it.
                $text = str_replace([$secret, rawurlencode($secret), urlencode($secret)], self::REDACTED, $text);
            }
        }

        $names = implode('|', array_map(static fn (string $name): string => preg_quote($name, '/'), self::SECRET_QUERY_PARAMETERS));

        return mb_substr(
            preg_replace(
                ['#(?<=://)[^/?\#@\s"\']+@#', '/([?&](?:'.$names.')=)[^&\s"\'#]+/i'],
                ['', '$1'.self::REDACTED],
                $text
            // A text the patterns could not be run over is not kept at all.
            ) ?? self::REDACTED,
            0,
            self::TEXT_LENGTH
        );
    }
}
