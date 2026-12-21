<?php

declare(strict_types=1);

namespace Wexample\PhpRemote\Class;

use DateTimeImmutable;
use SensitiveParameter;

/**
 * Something asked of a remote that is no single HTTP request — a session with
 * a mail server, a command run against a host —, from its beginning to its
 * end: how long it took, what went over the wire when whoever runs it counts
 * it, and what stopped it. Told once, as a RemoteCall without a status.
 *
 * RemoteReporter::observe() makes one around a piece of work, which is the
 * ordinary way; what cannot be wrapped in a function makes its own and ends it
 * itself.
 */
final class RemoteOperation
{
    private int $sentBytes = 0;

    private int $receivedBytes = 0;

    private bool $told = false;

    private readonly DateTimeImmutable $startedAt;

    private readonly int $start;

    /**
     * @param string|null       $remoteKey the remote asked; null when no remote claims it
     * @param string            $method    what is done, as the protocol names it: `IMAP`, `SFTP`
     * @param string            $url       where, as an address: `imaps://mail.example.org:993`
     * @param list<string|null> $secrets   what must not be kept wherever it shows
     */
    public function __construct(
        private readonly RemoteReporter $reporter,
        private readonly ?string $remoteKey,
        private readonly string $method,
        private readonly string $url,
        #[SensitiveParameter]
        private readonly array $secrets = [],
    ) {
        $this->startedAt = new DateTimeImmutable();
        $this->start = hrtime(true);
    }

    public function addSent(int $bytes): void
    {
        $this->sentBytes += $bytes;
    }

    public function addReceived(int $bytes): void
    {
        $this->receivedBytes += $bytes;
    }

    /**
     * @param string|null $error what stopped it; none when it went through
     */
    public function end(?string $error = null): void
    {
        if ($this->told) {
            return;
        }

        $this->told = true;

        $this->reporter->call(new RemoteCall(
            $this->remoteKey,
            $this->method,
            $this->url,
            null,
            (hrtime(true) - $this->start) / 1_000_000,
            $error,
            null,
            $this->sentBytes,
            $this->receivedBytes,
            $this->startedAt,
            $this->secrets,
        ));
    }
}
