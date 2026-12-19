<?php

declare(strict_types=1);

namespace Wexample\PhpRemote\Interface;

use Wexample\PhpRemote\Class\RemoteStatus;

/**
 * Something the app talks to outside itself — an HTTP API, an SDK, a binary —
 * whatever its transport. RemoteRegistry collects them and checks them.
 */
interface RemoteInterface
{
    /**
     * Seconds a check may wait for its remote. A status page checks every
     * remote in turn: none may hold it.
     */
    public const float CHECK_TIMEOUT = 10.0;

    /**
     * Unique among the app's remotes; what commands and screens name it by.
     */
    public function getKey(): string;

    public function getLabel(): string;

    /**
     * Asks the remote whether it answers: once, without trying again, within
     * CHECK_TIMEOUT. May throw: the registry turns a failure into a Down
     * status, so an implementation need not catch.
     */
    public function checkStatus(): RemoteStatus;
}
