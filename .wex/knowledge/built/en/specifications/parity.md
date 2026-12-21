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
| A check asked once, within a timeout | php-remote `RemoteInterface::CHECK_TIMEOUT`, php-api `forSingleAttempt()` | to port | — |
| Signals: failure, anomaly, recovery | php-remote `RemoteSignal`, `RemoteSignalKind`, `RemoteReporter` | to port | — |
| A call that may fail | php-remote `RemoteGuard` | to port | — |
| Each request as it went, no credential in it | php-remote `RemoteCall`, `RemoteReporter::call()`, `CallReportMiddleware`; symfony-remote `ReportingHttpClient` | to port | — |
| What is asked that is no HTTP request, told as one call without a status | php-remote `RemoteOperation`, `RemoteReporter::observe()` | to port | — |
| The outside failed, with the remote's key | php-remote `RemoteException` | to port | — |
| Asked while a setting is missing | php-remote `RemoteNotConfiguredException` | to port | — |
| A quota shared by every process | php-remote `RateLimiterInterface`, symfony-remote `SymfonyRateLimiter` | — (one instance: `rate_limit_delay`) | — (one client: `rateLimitDelay`) |
| A remote asked over the framework's HTTP client | symfony-remote `AbstractHttpRemote` | — | — |

JavaScript has no remote of its own: a page talks to its application, which talks to the remotes. Python's remotes are checked but tell nothing yet — no signal, no guard, no exception of their own —: the rows marked *to port*.
