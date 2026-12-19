<?php

declare(strict_types=1);

namespace Wexample\PhpRemote\Tests\Unit\Class;

use PHPUnit\Framework\TestCase;
use RuntimeException;
use Wexample\PhpRemote\Class\RemoteStatus;
use Wexample\PhpRemote\Enum\RemoteState;

class RemoteStatusTest extends TestCase
{
    public function testACheckIsTimed(): void
    {
        $status = RemoteStatus::measure(static fn (): RemoteStatus => RemoteStatus::up('12 folders.'));

        $this->assertSame(RemoteState::Up, $status->state);
        $this->assertSame('12 folders.', $status->message);
        $this->assertIsFloat($status->latency);
        $this->assertGreaterThanOrEqual(0.0, $status->latency);
    }

    public function testACheckThatThrowsReadsDownWithItsMessage(): void
    {
        $status = RemoteStatus::measure(static fn (): never => throw new RuntimeException('Connection refused'));

        $this->assertSame(RemoteState::Down, $status->state);
        $this->assertSame('Connection refused', $status->message);
        $this->assertIsFloat($status->latency);
    }

    public function testAnUnconfiguredCheckStaysUnconfigured(): void
    {
        $status = RemoteStatus::measure(static fn (): RemoteStatus => RemoteStatus::unconfigured('No address.'));

        $this->assertSame(RemoteState::Unconfigured, $status->state);
    }
}
