<?php

declare(strict_types=1);

namespace Wexample\PhpRemote\Class;

use DateTimeImmutable;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamInterface;
use SensitiveParameter;
use Throwable;
use Wexample\PhpApi\Common\ClientOptions;
use Wexample\PhpApi\Interface\TransportInterface;

/**
 * A transport reporting each request it sends as a RemoteCall under the
 * remote's key: a request tried again is reported once per attempt, an error
 * status with the beginning of what it answered.
 *
 * For a transport nothing else reports. Where the HTTP client under it reports
 * its own requests — symfony-remote's ReportingHttpClient —, a client is not
 * wrapped in this one too.
 */
final readonly class ReportingTransport implements TransportInterface
{
    /**
     * @param list<string|null> $secrets what the remote asks with, never kept
     */
    public function __construct(
        private TransportInterface $transport,
        private RemoteReporter $reporter,
        private string $remoteKey,
        #[SensitiveParameter]
        private array $secrets = [],
    ) {
    }

    public function send(
        RequestInterface $request,
        ClientOptions $options
    ): ResponseInterface {
        $startedAt = new DateTimeImmutable();
        $start = hrtime(true);

        try {
            $response = $this->transport->send($request, $options);
        } catch (Throwable $exception) {
            $this->report($request, null, $exception->getMessage(), $startedAt, $start);

            throw $exception;
        }

        $this->report($request, $response, null, $startedAt, $start);

        return $response;
    }

    private function report(
        RequestInterface $request,
        ?ResponseInterface $response,
        ?string $error,
        DateTimeImmutable $startedAt,
        int $start
    ): void {
        $this->reporter->call(new RemoteCall(
            $this->remoteKey,
            $request->getMethod(),
            (string) $request->getUri(),
            $response?->getStatusCode() ?? 0,
            (hrtime(true) - $start) / 1_000_000,
            $error,
            null !== $response && $response->getStatusCode() >= 400 ? self::readExcerpt($response->getBody()) : null,
            (int) $request->getBody()->getSize(),
            null === $response ? 0 : $response->getBody()->getSize() ?? (int) $response->getHeaderLine('Content-Length'),
            $startedAt,
            $this->secrets,
        ));
    }

    /**
     * The beginning of the body, left where it was: whoever asked reads it after.
     */
    private static function readExcerpt(StreamInterface $body): ?string
    {
        // A body streamed to whoever asked is theirs alone to read.
        if (! $body->isSeekable() || ! $body->isReadable()) {
            return null;
        }

        $position = $body->tell();
        $body->rewind();
        $excerpt = $body->read(RemoteCall::TEXT_LENGTH);
        $body->seek($position);

        return $excerpt;
    }
}
