## Architecture

Everything lives under `Wexample\PhpRemote\` (PSR-4 on `src/`): `Interface/` the contracts, `Class/` the values, the registry and the php-api adapters, `Enum/` the states. The package depends on `wexample/php-api` — whose transport it wraps, naming no HTTP client of its own — and on no framework: `symfony-remote` is the Symfony integration, and a Python counterpart would sit at this same level.

### Remotes and the registry

src/Interface/RemoteInterface.php is the whole contract: a key, a label, `checkStatus()` — asked once, within its `CHECK_TIMEOUT`. src/Class/RemoteRegistry.php takes any iterable of remotes, indexes them by key — two remotes sharing a key throw — and checks them. `check()` runs the remote's own check through `RemoteStatus::measure()`, which times it with `hrtime()` and turns any `Throwable` into `RemoteStatus::down($message)`, because a status page must survive the one remote that breaks. That is the only place the package catches everything; it is a static of the status so that a check made outside the registry — an account's, built at the call — is timed alike.

src/Class/RemoteGuard.php is the other place: `attempt()` runs a call to a remote and, when it raises an `Exception`, reports it and returns the caller's fallback. It lets a `LogicException` through, and every `Error`: those are bugs of the app, not failures of the outside. src/Exception/RemoteException.php is what a remote raises for an answer it cannot use — an error status, a format it no longer reads —, its key with it.

src/Exception/RemoteNotConfiguredException.php is the other case: the remote was asked while a setting it needs is empty. The guard tells it by src/Interface/RemoteNotConfiguredExceptionInterface.php — returns the fallback, reports nothing — rather than by the class, so that a family whose exceptions are its own (a broker's, a payment provider's, raised alike by a provider that is no remote) marks the one it raises for a key left empty.

### Signals

src/Class/RemoteSignal.php is the one shape of what a remote tells: a key, a src/Enum/RemoteSignalKind.php, a code, a message, a context, a fingerprint. src/Class/RemoteReporter.php sends it: dispatched as is through a PSR-14 dispatcher — the signal is the event, so listeners subscribe to its class — and logged through PSR-3, a recovery excepted. Both are optional, so a remote reports whatever the app listens to. The guard reports `call_failed` and its recovery; the registry, `down` and its recovery, from each check.

### Calls

src/Class/RemoteCall.php is the one shape of a request that left, whatever it left through. It redacts in its constructor, so that none exists holding a credential it could have recognised: the user and password of the address, the value of the query parameters of `SECRET_QUERY_PARAMETERS`, each secret given, the longest first — as it is and as an address writes it, each character escaped or not, since a client escapes some and leaves others —, then cuts what no column takes (bytes that are no UTF-8, NUL, the characters past `TEXT_LENGTH`). The same pass runs over the error and the excerpt, which quote the address. The secrets are an argument and no property: they are not kept either.

`RemoteReporter::call()` dispatches it and logs nothing but what a listener raises, which stops there: the call is told from inside the transport, where an exception would fail the request itself. A text the patterns cannot be run over is replaced whole rather than kept as it came. src/Class/ReportingTransport.php is how a php-api client tells its own where nothing under it does: the factory wraps the client's transport in it when it is given a reporter, under the limiter, so it sees each request with the status the remote answered, once per attempt of a request php-api tries again — a redirection followed by the HTTP client under it is one call, at the address asked. It times the request around the transport, tells what the transport raised when no answer came, and reads the excerpt of an error from a body it can read and rewind, which it leaves where it was: whoever asked reads it after. Where the HTTP client itself reports what it sends — symfony-remote's, in an app —, the client is not wrapped in this one too.

src/Class/RemoteOperation.php is what is asked that is no HTTP request, while it runs: it holds the clock and the bytes whoever runs it counts, and ends in the same `RemoteCall`, its status null — the one case `isFailure()` reads by the error alone. `RemoteReporter::observe()` makes one around a function and ends it whatever the function does; it tells once, so a caller ending it itself and the reporter ending it after agree. There is one shape and one way out, `call()`, for every transport: an adapter per transport that has a way in for each request (php-api's transport, the framework's client, an SDK's own client), `observe()` for the rest.

src/Class/RemoteStatus.php is a readonly value: a src/Enum/RemoteState.php (`Up`, `Down`, `Unconfigured`), a message, the latency in milliseconds and the check date.

### php-api clients

src/Class/ClientDefinition.php is what a client is built from, its values possibly empty. It answers `getMissingSettings()` (an empty base URL, or a required key resolving empty) and carries php-api's `ClientOptions` as is.

src/Class/ApiClientFactory.php gives each client a transport of its own (php-api's `TransportInterface`): the one it was handed, or what php-api sends through by default, wrapped in what reports the calls, above, then in src/Class/RateLimitedTransport.php when the remote has a quota — and calls the definition's class with php-api `Client`'s constructor. Both wrap the transport rather than sit in a `Client` subclass, so they work for any client class. `createTransport()` is the one method a factory of another world overrides: symfony-remote's returns a transport on the app's HttpClient, signed with the key of the remote.

src/Class/ApiClientRemote.php is the remote of such a client. Its check reports `Unconfigured` for missing settings, and otherwise requests the client's `PING_PATH`: an error raises php-api's `ApiException`, which the registry reports with its message — more useful than `checkConnection()`'s boolean. It asks through a copy of the client taking the options of a single attempt (`withOptions()`, `forSingleAttempt()`): the retries a client is allowed are for its calls, not for its check.

### Rate limiting

src/Interface/RateLimiterInterface.php is one method, `acquire()`, blocking until a request may go. The package ships no implementation: a quota worth having counts across processes, which needs a shared store, and the store is the framework's — `symfony-remote` adapts Symfony's rate limiter. php-api's own `rate_limit_delay` spaces the requests of one client instance only.

### Tests

A php-api client raises php-api's `ApiException`, below this package and no `RemoteException`: the guard, which counts any `Exception` as the remote failing, treats both alike.

Unit tests only, under `tests/Unit/`. The client tests build the factory on php-api's `MockTransport`, so no request leaves the process; `tests/Fixtures/` holds two remotes (one answering, one throwing), a client with a `PING_PATH` and a rate limiter counting its calls.
