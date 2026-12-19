<?php

declare(strict_types=1);

namespace Wexample\PhpRemote\Interface;

use Throwable;

/**
 * Raised by a remote asked for what its missing settings would give: the
 * app's configuration, not an outage — what RemoteState::Unconfigured is to a
 * check. RemoteGuard returns the fallback and reports nothing.
 *
 * An interface, so that a family keeping an exception of its own — a broker's,
 * a payment provider's — marks the one it raises for a setting left empty.
 */
interface RemoteNotConfiguredExceptionInterface extends Throwable
{
}
