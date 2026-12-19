<?php

declare(strict_types=1);

namespace Wexample\PhpRemote\Class;

use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\HandlerStack;
use Wexample\PhpApi\Common\Client;
use Wexample\PhpRemote\Interface\RateLimiterInterface;

/**
 * Builds php-api clients from their definition. It builds the Guzzle client
 * itself, so that a rate limiter can join its handler stack, and what reports
 * each request when a reporter is given.
 */
class ApiClientFactory
{
    public const string MIDDLEWARE_RATE_LIMIT = 'wexample_remote_rate_limit';

    public const string MIDDLEWARE_CALL_REPORT = 'wexample_remote_call_report';

    /**
     * @param HandlerStack|null   $handlerStack Guzzle handlers to build on; tests pass a mock.
     * @param RemoteReporter|null $reporter     told each request the clients make, as a RemoteCall
     */
    public function __construct(
        private readonly ?HandlerStack $handlerStack = null,
        private readonly ?RemoteReporter $reporter = null,
    ) {
    }

    public function create(
        ClientDefinition $definition,
        ?RateLimiterInterface $rateLimiter = null,
    ): Client {
        $baseUrl = rtrim((string) $definition->baseUrl, '/').'/';
        $stack = $this->handlerStack ? clone $this->handlerStack : HandlerStack::create();

        if ($rateLimiter) {
            $stack->push(new RateLimitMiddleware($rateLimiter), self::MIDDLEWARE_RATE_LIMIT);
        }

        if ($this->reporter) {
            // Pushed last: what it reports went past the limiter, and is each transfer of a request tried again.
            $stack->push(
                new CallReportMiddleware($this->reporter, $definition->key, [$definition->apiKey]),
                self::MIDDLEWARE_CALL_REPORT
            );
        }

        $class = $definition->class;

        return new $class(
            $baseUrl,
            '' === $definition->apiKey ? null : $definition->apiKey,
            new GuzzleClient(['base_uri' => $baseUrl, 'handler' => $stack]),
            $definition->getHeaders(),
            $definition->options,
        );
    }
}
