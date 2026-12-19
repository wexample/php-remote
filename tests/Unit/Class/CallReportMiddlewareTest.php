<?php

declare(strict_types=1);

namespace Wexample\PhpRemote\Tests\Unit\Class;

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use GuzzleHttp\Psr7\Utils;
use PHPUnit\Framework\TestCase;
use Wexample\PhpApi\Common\Client;
use Wexample\PhpApi\Common\ClientOptions;
use Wexample\PhpApi\Exceptions\ApiException;
use Wexample\PhpRemote\Class\ApiClientFactory;
use Wexample\PhpRemote\Class\ClientDefinition;
use Wexample\PhpRemote\Class\RemoteCall;
use Wexample\PhpRemote\Class\RemoteReporter;
use Wexample\PhpRemote\Tests\Fixtures\Reporter\RecordingDispatcher;
use Wexample\PhpRemote\Tests\Fixtures\Reporter\RecordingLogger;

class CallReportMiddlewareTest extends TestCase
{
    private MockHandler $handler;

    private RecordingDispatcher $dispatcher;

    private RecordingLogger $logger;

    protected function setUp(): void
    {
        $this->handler = new MockHandler();
        $this->dispatcher = new RecordingDispatcher();
        $this->logger = new RecordingLogger();
    }

    public function testEachRequestIsReportedUnderTheKeyOfItsRemote(): void
    {
        $this->handler->append(new Response(200, [], '{"things": []}'));

        $this->client()->post('things?page=2', ['body' => 'name=thing']);

        $call = $this->calls()[0];
        $this->assertCount(1, $this->calls());
        $this->assertSame('demo', $call->remoteKey);
        $this->assertSame('POST', $call->method);
        $this->assertSame('https://demo.test/things?page=2', $call->url);
        $this->assertSame(200, $call->statusCode);
        $this->assertSame(10, $call->sentBytes);
        $this->assertSame(14, $call->receivedBytes);
        $this->assertNull($call->error);
        $this->assertNull($call->excerpt);
        $this->assertFalse($call->isFailure());
        // A call is dispatched only: one a request would drown the log.
        $this->assertSame([], $this->logger->records);
    }

    public function testAnErrorStatusIsReportedWithTheBeginningOfWhatItAnsweredLeftToRead(): void
    {
        $this->handler->append(new Response(422, [], '{"message": "The key s3cr3t-k3y is not allowed here."}'));

        try {
            $this->client()->get('things');
            $this->fail('An error status is raised.');
        } catch (ApiException $exception) {
            $this->assertStringContainsString('not allowed here', (string) $exception->getResponseBody());
        }

        $call = $this->calls()[0];
        $this->assertSame(422, $call->statusCode);
        $this->assertSame('{"message": "The key [redacted] is not allowed here."}', $call->excerpt);
        $this->assertTrue($call->isFailure());
    }

    public function testAnErrorWrittenToAFileThatCannotBeReadIsReportedWithoutWhatItAnswered(): void
    {
        $path = sys_get_temp_dir().'/call-report-'.bin2hex(random_bytes(4));
        $this->handler->append(new Response(503, [], Utils::streamFor(fopen($path, 'w'))));

        try {
            $this->client()->get('file');
            $this->fail('An error status is raised.');
        } catch (ApiException) {
        } finally {
            unlink($path);
        }

        $this->assertSame(503, $this->calls()[0]->statusCode);
        $this->assertNull($this->calls()[0]->excerpt);
    }

    public function testARequestThatNeverGotAnAnswerIsReportedWithWhatTheTransportSays(): void
    {
        $this->handler->append(new ConnectException('Could not resolve host: demo.test', new Request('GET', 'https://demo.test/things')));

        try {
            $this->client()->get('things');
            $this->fail('A transport failure is raised.');
        } catch (ApiException) {
        }

        $call = $this->calls()[0];
        $this->assertSame(0, $call->statusCode);
        $this->assertSame('Could not resolve host: demo.test', $call->error);
        $this->assertTrue($call->isFailure());
    }

    public function testARequestTriedAgainOrRedirectedIsReportedOncePerTransfer(): void
    {
        $this->handler->append(
            new Response(503),
            new Response(302, ['Location' => 'https://elsewhere.test/things']),
            new Response(200),
        );

        $this->client(new ClientOptions(retries: 1, retryDelay: 0.0))->get('things');

        $this->assertSame(
            [[503, 'demo.test'], [302, 'demo.test'], [200, 'elsewhere.test']],
            array_map(static fn (RemoteCall $call): array => [$call->statusCode, $call->getHost()], $this->calls())
        );
    }

    public function testNothingIsReportedWithoutAReporter(): void
    {
        $this->handler->append(new Response(200));

        new ApiClientFactory(HandlerStack::create($this->handler))
            ->create(new ClientDefinition(key: 'demo', label: 'Demo', baseUrl: 'https://demo.test'))
            ->get('things');

        $this->assertSame([], $this->calls());
    }

    private function client(ClientOptions $options = new ClientOptions()): Client
    {
        return new ApiClientFactory(HandlerStack::create($this->handler), new RemoteReporter($this->dispatcher, $this->logger))
            ->create(new ClientDefinition(key: 'demo', label: 'Demo', baseUrl: 'https://demo.test', apiKey: 's3cr3t-k3y', options: $options));
    }

    /**
     * @return list<RemoteCall>
     */
    private function calls(): array
    {
        return array_values(array_filter($this->dispatcher->events, static fn (object $event): bool => $event instanceof RemoteCall));
    }
}
