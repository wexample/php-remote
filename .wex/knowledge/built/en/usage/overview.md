## A remote

```php
final class RenderServerRemote implements RemoteInterface
{
    public function getKey(): string { return 'render_server'; }

    public function getLabel(): string { return 'Render server'; }

    public function checkStatus(): RemoteStatus
    {
        return $this->renderer->ping() ? RemoteStatus::up() : RemoteStatus::down('No answer.');
    }
}
```

A check may throw instead of returning `down()`: the registry reports the exception message. It also measures the latency, so a remote only says whether it answers.

A check asks once, without trying again, within `RemoteInterface::CHECK_TIMEOUT` (ten seconds): a status page checks every remote in turn, and none may hold it.

What is checked outside the registry — an account built at the call, which is no remote of its own — is timed the same way:

```php
$status = RemoteStatus::measure(fn (): RemoteStatus => $this->signIn($access));   // Down with the message when it throws
```

## The registry

```php
$registry = new RemoteRegistry([$renderServer, $billing]);

$registry->check('billing');   // RemoteStatus
$registry->checkAll();         // array<string, RemoteStatus>, by key
```

Two remotes sharing a key are refused when the registry is built. `RemoteStatus::toArray()` gives the shape to report a status in.

## A php-api client

```php
$definition = new ClientDefinition(
    key: 'billing',
    label: 'Billing API',
    class: BillingClient::class,          // a php-api Client subclass; defaults to Client
    baseUrl: getenv('BILLING_API_URL') ?: null,
    apiKey: getenv('BILLING_API_KEY') ?: null,
    apiKeyRequired: true,
    headers: ['X-Tenant' => 'acme'],
    options: new ClientOptions(timeout: 30.0, retries: 2),
);

$client = (new ApiClientFactory())->create($definition, $rateLimiter);
$remote = new ApiClientRemote($definition, $client);
```

The class must keep the constructor of php-api's `Client`. An empty header is left out. The remote reads `Unconfigured` while the base URL, or a required key, is empty; otherwise its check requests the client's `PING_PATH` — once, whatever retries the options allow.

`$rateLimiter` is optional: any `RateLimiterInterface`, whose `acquire()` returns once a request may go. Backing it with a store shared by every process of the app is the framework's part.

## Signals

A remote tells what happens to it in one shape, `RemoteSignal`: its key, a kind — `Failure`, `Anomaly`, `Recovery` —, a stable code, a message, a context, and a fingerprint when the code alone does not tell two of them apart.

```php
$reporter = new RemoteReporter($dispatcher, $logger);   // a PSR-14 dispatcher, a PSR-3 logger; both optional

// Something in the answer is wrong, and the remote dealt with it.
$reporter->anomaly('senat_debates', 'misdated_report', 'Report dated after today.', ['file' => 'd20261204.xml'], 'd20261204.xml');

// It failed; then it works again, which closes what the failure opened.
$reporter->failure('dila_an_debates', 'call_failed', 'Timeout.');
$reporter->recovery('dila_an_debates', 'call_failed');
```

The signal itself is the dispatched event: an incident tracker, a history, a counter listens to `RemoteSignal`, and the remote knows none of them. It is also logged — a failure as a warning, an anomaly as a notice —; a recovery, which comes with every call that works, is dispatched only.

The registry signals what its checks find: `Down` as a failure, `Up` as its recovery, both under the code `down` (`RemoteRegistry::CODE_DOWN`).

## The requests themselves

Beside what a remote tells of itself, each request it makes is told as it went — a `RemoteCall`: the remote's key, the method, the address, the status (0 when nothing came), the milliseconds the transfer took, the bytes sent and received, the transport's error when nothing usable came, and the beginning of what an error status answered.

```php
$factory = new ApiClientFactory(reporter: $reporter);   // every client it builds tells its requests

// Any other transport tells its own.
$reporter->call(new RemoteCall('render_server', 'POST', $url, 502, 412.0, excerpt: $body, secrets: [$token]));
```

What is asked of a remote is not always an HTTP request: a session with a mail server, a command run against a host. It is told the same way, by the class of ours it goes through — one call for the whole of it, without a status, which went through unless something stopped it:

```php
$folders = $reporter->observe('imap', 'IMAP', 'imaps://mail.example.org:993', function (RemoteOperation $operation) use ($access): int {
    $mailbox = $this->open($access, $operation);   // whatever counts the wire adds to it: addSent(), addReceived()

    return count($mailbox->folders()->get());
}, secrets: [$access->password]);
```

`observe()` times the work, tells it once it returns or throws — with the message of what it threw, which goes on to whoever asked — and returns what it returned. One row is then one thing asked, however many exchanges it took: a transport that offers a way in for each of its requests is told request by request instead, as the two HTTP clients are.

A call is dispatched as a signal is — the `RemoteCall` is the event — and never logged: there is one per request, each attempt of a request tried again and each redirection followed included. What a listener raises is logged and goes no further — a bug of its own, a `LogicException` or an `Error`, excepted —: whoever keeps the calls failing does not fail the request it is told of. `isFailure()` says whether nothing usable came — of what has no status, whether it was stopped —, `getHost()` where it went.

It is made to be kept, so it holds no credential it can recognise:

- the address loses its user and password, whatever they are made of;
- the value of a query parameter named like a credential — `RemoteCall::SECRET_QUERY_PARAMETERS`: `key`, `api_key`, `token`, `access_token`, `secret`, `signature`… — is replaced by `[redacted]`;
- so is every occurrence of a secret given at its making (`secrets`), in the address, the error and the excerpt alike, as it is or as an address writes it — each character escaped or not, a client escaping some and leaving others: an address carrying a token under a name that says nothing, an answer quoting the key it refuses. A php-api client's key is given by the factory. A secret shorter than six characters is too common a text to be told from the address around it, and is left to the name of its parameter.

The headers and what was sent are no part of it. An address, an error and an excerpt are each kept up to `RemoteCall::TEXT_LENGTH` characters.

## A call that may fail

A remote can stop answering, or change its format, at any time. Where the app can do without what it would have given — an import going on with the next item, a page rendered without a block —, run the call through the guard:

```php
$guard = new RemoteGuard($reporter);

$points = $guard->attempt($senat, fn () => $senat->fetchReport($day), []);
```

Any `Exception` the call raises is reported as a failure, code `call_failed` (`RemoteGuard::CODE_CALL_FAILED`), and the fallback is returned; a call that works reports the recovery. A `LogicException` or an `Error` is the app's own bug and goes through. A remote reports an answer it can no longer read with `RemoteException`, which carries its key.

A remote asked while a setting it needs is empty raises `RemoteNotConfiguredException` — or its own exception marked `RemoteNotConfiguredExceptionInterface`, for a family keeping one. Nothing failed outside: the guard returns the fallback and reports nothing, as a check reading `Unconfigured` signals nothing.
