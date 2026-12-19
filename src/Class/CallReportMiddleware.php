<?php

declare(strict_types=1);

namespace Wexample\PhpRemote\Class;

use DateTimeImmutable;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Promise\Create;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamInterface;
use Throwable;

/**
 * Guzzle middleware reporting each transfer as a RemoteCall under the remote's
 * key. It sits in the handler stack, closest to the handler: a request tried
 * again or redirected is reported once per transfer, an error status with the
 * beginning of what it answered.
 */
final readonly class CallReportMiddleware
{
    /**
     * @param list<string|null> $secrets what the remote asks with, never kept
     */
    public function __construct(
        private RemoteReporter $reporter,
        private string $remoteKey,
        private array $secrets = [],
    ) {
    }

    public function __invoke(callable $handler): callable
    {
        return function (RequestInterface $request, array $options) use ($handler) {
            $startedAt = new DateTimeImmutable();
            $start = hrtime(true);

            return $handler($request, $options)->then(
                function (ResponseInterface $response) use ($request, $startedAt, $start): ResponseInterface {
                    $this->report($request, $response, null, $startedAt, $start);

                    return $response;
                },
                function (mixed $reason) use ($request, $startedAt, $start) {
                    $this->report(
                        $request,
                        // What came before the transfer was cut, when something did.
                        $reason instanceof RequestException ? $reason->getResponse() : null,
                        $reason instanceof Throwable ? $reason->getMessage() : 'The request failed.',
                        $startedAt,
                        $start
                    );

                    return Create::rejectionFor($reason);
                }
            );
        };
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
        // A body streamed to whoever asked is theirs alone to read; one written to a file may not be read at all.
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
