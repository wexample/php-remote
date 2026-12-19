<?php

declare(strict_types=1);

namespace Wexample\PhpRemote\Class;

use DateTimeImmutable;
use Throwable;
use Wexample\PhpRemote\Enum\RemoteState;

final readonly class RemoteStatus
{
    /**
     * @param float|null $latency Milliseconds the check took, as measure() times it.
     */
    public function __construct(
        public RemoteState $state,
        public ?string $message = null,
        public ?float $latency = null,
        public DateTimeImmutable $checkedAt = new DateTimeImmutable(),
    ) {
    }

    public static function up(?string $message = null): self
    {
        return new self(RemoteState::Up, $message);
    }

    public static function down(string $message): self
    {
        return new self(RemoteState::Down, $message);
    }

    public static function unconfigured(string $message): self
    {
        return new self(RemoteState::Unconfigured, $message);
    }

    /**
     * Runs a check and times it. What the check raises is a Down status with
     * its message: a status is read, never caught, and one broken remote must
     * not hide the others. The registry checks each remote this way; so does a
     * check made outside it, on an access built at the call.
     *
     * @param callable(): self $check
     */
    public static function measure(callable $check): self
    {
        $start = hrtime(true);

        try {
            $status = $check();
        } catch (Throwable $exception) {
            $status = self::down($exception->getMessage());
        }

        return $status->withLatency((hrtime(true) - $start) / 1_000_000);
    }

    /**
     * The shape the console and the screens report a status in.
     *
     * @return array{state: string, message: string|null, latency: float|null, checkedAt: string}
     */
    public function toArray(): array
    {
        return [
            'state' => $this->state->value,
            'message' => $this->message,
            'latency' => $this->latency,
            'checkedAt' => $this->checkedAt->format(DATE_ATOM),
        ];
    }

    public function withLatency(float $latency): self
    {
        return new self($this->state, $this->message, $latency, $this->checkedAt);
    }
}
