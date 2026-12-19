<?php

declare(strict_types=1);

namespace Wexample\PhpRemote\Exception;

use Wexample\PhpRemote\Interface\RemoteNotConfiguredExceptionInterface;

/**
 * The remote was asked while a setting it needs — an address, a key — is
 * empty. Nothing failed outside: the app is not set up to reach it.
 */
class RemoteNotConfiguredException extends RemoteException implements RemoteNotConfiguredExceptionInterface
{
}
