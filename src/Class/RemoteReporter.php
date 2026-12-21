<?php

declare(strict_types=1);

namespace Wexample\PhpRemote\Class;

use Exception;
use LogicException;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\Log\LoggerInterface;
use SensitiveParameter;
use Throwable;
use Wexample\PhpRemote\Enum\RemoteSignalKind;

/**
 * Where a remote says what happened to it: each RemoteSignal is dispatched as
 * a PSR-14 event — the signal itself is the event — and written to the log,
 * a failure as a warning, an anomaly as a notice. A recovery is dispatched
 * only: it comes with every call that works. So is a RemoteCall, the request
 * itself: there is one per request, for whoever keeps the traffic. A transport
 * tells its own requests; what is no HTTP request is told by observe().
 *
 * Without a dispatcher and a logger, nothing is told: a remote reports in its
 * code whatever the app listens to.
 */
final readonly class RemoteReporter
{
    public function __construct(
        private ?EventDispatcherInterface $dispatcher = null,
        private ?LoggerInterface $logger = null,
    ) {
    }

    public function report(RemoteSignal $signal): void
    {
        if (RemoteSignalKind::Recovery !== $signal->kind) {
            $this->logger?->log(
                RemoteSignalKind::Failure === $signal->kind ? 'warning' : 'notice',
                'Remote "{remote}", {code}: {message}',
                ['remote' => $signal->remoteKey, 'code' => $signal->code, 'message' => $signal->message] + $signal->context
            );
        }

        $this->dispatcher?->dispatch($signal);
    }

    /**
     * A request that left and what came back, told by the transport it left
     * through. Whoever keeps the calls failing does not fail the request it is
     * told of: what it raises is logged and goes no further, a bug of its own
     * — a `LogicException`, an `Error` — excepted.
     */
    public function call(RemoteCall $call): void
    {
        try {
            $this->dispatcher?->dispatch($call);
        } catch (LogicException $exception) {
            throw $exception;
        } catch (Exception $exception) {
            $this->logger?->error('A request to "{host}" could not be told: {message}', [
                'host' => $call->getHost(),
                'message' => $exception->getMessage(),
                'exception' => $exception::class,
            ]);
        }
    }

    /**
     * Runs $work as one thing asked of a remote that is no HTTP request — a
     * session with a mail server, a command run against a host —, and tells it
     * as a call once it returns or throws: how long it took, what it counted
     * over the wire, what stopped it. What it throws goes on to whoever asked.
     *
     * @template T
     *
     * @param string|null                  $remoteKey the remote asked; null when no remote claims it
     * @param string                       $method    what is done, as the protocol names it: `IMAP`, `SFTP`
     * @param string                       $url       where, as an address: `imaps://mail.example.org:993`
     * @param callable(RemoteOperation): T $work
     * @param list<string|null>            $secrets   what must not be kept wherever it shows
     *
     * @return T
     */
    public function observe(
        ?string $remoteKey,
        string $method,
        string $url,
        callable $work,
        #[SensitiveParameter]
        array $secrets = [],
    ): mixed {
        $operation = new RemoteOperation($this, $remoteKey, $method, $url, $secrets);

        try {
            $result = $work($operation);
        } catch (Throwable $exception) {
            $operation->end('' === $exception->getMessage() ? $exception::class : $exception->getMessage());

            throw $exception;
        }

        $operation->end();

        return $result;
    }

    /**
     * @param array<string, scalar|null> $context
     */
    public function failure(
        string $remoteKey,
        string $code,
        string $message,
        array $context = [],
        ?string $fingerprint = null
    ): void {
        $this->report(new RemoteSignal($remoteKey, RemoteSignalKind::Failure, $code, $message, $context, $fingerprint));
    }

    /**
     * @param array<string, scalar|null> $context
     */
    public function anomaly(
        string $remoteKey,
        string $code,
        string $message,
        array $context = [],
        ?string $fingerprint = null
    ): void {
        $this->report(new RemoteSignal($remoteKey, RemoteSignalKind::Anomaly, $code, $message, $context, $fingerprint));
    }

    /**
     * What failed under $code works again.
     */
    public function recovery(
        string $remoteKey,
        string $code,
        ?string $fingerprint = null
    ): void {
        $this->report(new RemoteSignal($remoteKey, RemoteSignalKind::Recovery, $code, fingerprint: $fingerprint));
    }
}
