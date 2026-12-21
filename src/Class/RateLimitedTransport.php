<?php

declare(strict_types=1);

namespace Wexample\PhpRemote\Class;

use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Wexample\PhpApi\Common\ClientOptions;
use Wexample\PhpApi\Interface\TransportInterface;
use Wexample\PhpRemote\Interface\RateLimiterInterface;

/**
 * A transport holding each request until the limiter grants it. It wraps the
 * transport rather than sitting in a Client subclass, so it fits any client —
 * and a request tried again waits again.
 */
final readonly class RateLimitedTransport implements TransportInterface
{
    public function __construct(
        private TransportInterface $transport,
        private RateLimiterInterface $limiter,
    ) {
    }

    public function send(
        RequestInterface $request,
        ClientOptions $options
    ): ResponseInterface {
        $this->limiter->acquire();

        return $this->transport->send($request, $options);
    }
}
