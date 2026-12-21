## The same concept, the same name

A remote is described alike in the three languages of the suite. This table says where each concept lives and what is still missing: a concept is ported under the name it has here, never under a new one.

| Concept | PHP | Python | JavaScript |
|---|---|---|---|
| Transport options (`timeout`, `retries`, `retryDelay`, `rateLimitDelay`) | php-api `ClientOptions` | `wexample-api` `AbstractGateway` fields | js-api `ApiClientOptions` |
| Whether a failure may not last (5xx, 408, 425, 429, no answer) | php-api `ApiException::isTransient()`, `isTransientStatus()` | — | js-api `ApiHttpError.isTransient()`, `apiErrorIsTransient()` |
| A remote: key, label, check | php-remote `RemoteInterface` | `wexample-remote` `AbstractRemote` | — |
| Status and state (up, down, unconfigured), latency | php-remote `RemoteStatus`, `RemoteState` | `wexample-remote` `RemoteStatus`, `RemoteState` | — |
| Registry: by key, checks, turns what a check raises into Down | php-remote `RemoteRegistry` | `wexample-remote` `RemoteRegistry` | — |
| Two remotes under one key, an unknown key | php-remote: a `LogicException` | `wexample-remote` `DuplicateRemoteKeyException`, `RemoteNotFoundException` | — |
| The remote of an api client | php-remote `ApiClientRemote` | `wexample-remote` `GatewayRemote` | — |
| A check asked once, within a timeout | php-remote `RemoteInterface::CHECK_TIMEOUT`, php-api `forSingleAttempt()` | `wexample-remote` `AbstractRemote.CHECK_TIMEOUT`, `GatewayRemote` | — |
| Signals: failure, anomaly, recovery | php-remote `RemoteSignal`, `RemoteSignalKind`, `RemoteReporter` | `wexample-remote` `RemoteSignal`, `RemoteSignalKind`, `RemoteReporter` (listeners: callables) | — |
| A call that may fail | php-remote `RemoteGuard` | `wexample-remote` `RemoteGuard` | — |
| Each request as it went, no credential in it | php-remote `RemoteCall`, `RemoteReporter::call()`, `ReportingTransport`; symfony-remote `ReportingHttpClient` | `wexample-remote` `RemoteCall`, `RemoteReporter.call()`, `ReportingTransport` (a gateway's `transport`, wexample-api) | — |
| What is asked that is no HTTP request, told as one call without a status | php-remote `RemoteOperation`, `RemoteReporter::observe()` | `wexample-remote` `RemoteOperation`, `RemoteReporter.observe()` | — |
| The outside failed, with the remote's key | php-remote `RemoteException` | `wexample-remote` `RemoteException` | — |
| Asked while a setting is missing | php-remote `RemoteNotConfiguredException` | `wexample-remote` `RemoteNotConfiguredException` | — |
| A quota shared by every process | php-remote `RateLimiterInterface`, symfony-remote `SymfonyRateLimiter` | — (one instance: `rate_limit_delay`) | — (one client: `rateLimitDelay`) |
| A remote asked over the framework's HTTP client | symfony-remote `AbstractHttpRemote` | — | — |

JavaScript has no remote of its own: a page talks to its application, which talks to the remotes. Python's remotes tell what PHP's do, under the same names; what neither keeps is the traffic itself — symfony-remote-traffic keeps PHP's; wexample-remote-orm is to keep Python's, in the same table.
