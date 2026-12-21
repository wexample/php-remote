<?php

declare(strict_types=1);

namespace Wexample\PhpRemote\Class;

use Wexample\PhpApi\Common\Client;
use Wexample\PhpApi\Helper\TransportHelper;
use Wexample\PhpApi\Interface\TransportInterface;
use Wexample\PhpRemote\Interface\RateLimiterInterface;

/**
 * Builds php-api clients from their definition, each on a transport of its
 * own: the one given — what php-api sends through by default otherwise —,
 * held by the rate limiter of the remote, and reporting each request when a
 * reporter is given.
 */
class ApiClientFactory
{
    /**
     * @param TransportInterface|null $transport what the clients send through; tests pass php-api's MockTransport
     * @param RemoteReporter|null     $reporter  told each request the clients make, as a RemoteCall
     */
    public function __construct(
        private readonly ?TransportInterface $transport = null,
        private readonly ?RemoteReporter $reporter = null,
    ) {
    }

    public function create(
        ClientDefinition $definition,
        ?RateLimiterInterface $rateLimiter = null,
    ): Client {
        $transport = $this->createTransport($definition);

        if ($rateLimiter) {
            // Outermost: what the transport reports went past the limiter.
            $transport = new RateLimitedTransport($transport, $rateLimiter);
        }

        $class = $definition->class;

        return new $class(
            rtrim((string) $definition->baseUrl, '/').'/',
            '' === $definition->apiKey ? null : $definition->apiKey,
            $transport,
            $definition->getHeaders(),
            $definition->options,
        );
    }

    /**
     * What the client of a definition sends through, each request told under
     * its key. A factory sending through an HTTP client that reports its own
     * requests returns it here, signed with the key instead.
     */
    protected function createTransport(ClientDefinition $definition): TransportInterface
    {
        $transport = $this->transport ?? TransportHelper::create();

        return $this->reporter
            ? new ReportingTransport($transport, $this->reporter, $definition->key, [$definition->apiKey])
            : $transport;
    }
}
