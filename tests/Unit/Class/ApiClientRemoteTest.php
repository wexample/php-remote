<?php

declare(strict_types=1);

namespace Wexample\PhpRemote\Tests\Unit\Class;

use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Wexample\PhpApi\Class\MockTransport;
use Wexample\PhpApi\Common\ClientOptions;
use Wexample\PhpRemote\Class\ApiClientFactory;
use Wexample\PhpRemote\Class\ApiClientRemote;
use Wexample\PhpRemote\Class\ClientDefinition;
use Wexample\PhpRemote\Class\RemoteRegistry;
use Wexample\PhpRemote\Class\RemoteStatus;
use Wexample\PhpRemote\Enum\RemoteState;
use Wexample\PhpRemote\Tests\Fixtures\Client\DemoApiClient;

class ApiClientRemoteTest extends TestCase
{
    private MockTransport $transport;

    protected function setUp(): void
    {
        $this->transport = new MockTransport();
    }

    public function testAnAnsweringClientIsUp(): void
    {
        $this->transport->append(new Response(200));

        $status = $this->check(new ClientDefinition(
            key: 'demo',
            label: 'Demo API',
            class: DemoApiClient::class,
            baseUrl: 'https://demo.test',
        ));

        $this->assertSame(RemoteState::Up, $status->state);
        $this->assertSame('/health', $this->transport->getLastRequest()->getUri()->getPath());
    }

    public function testAFailingClientIsDownWithTheReason(): void
    {
        $this->transport->append(new Response(503));

        $status = $this->check(new ClientDefinition(key: 'demo', label: 'Demo API', baseUrl: 'https://demo.test'));

        $this->assertSame(RemoteState::Down, $status->state);
        $this->assertStringContainsString('HTTP 503', $status->message);
    }

    public function testTheCheckAsksOnceWhateverRetriesTheClientIsAllowed(): void
    {
        $this->transport->append(new Response(503), new Response(200));

        $status = $this->check(new ClientDefinition(
            key: 'demo',
            label: 'Demo API',
            baseUrl: 'https://demo.test',
            options: new ClientOptions(timeout: 120, retries: 3, retryDelay: 30),
        ));

        $this->assertSame(RemoteState::Down, $status->state);
        // The second answer was never asked for.
        $this->assertSame(1, $this->transport->countAnswers());
        $this->assertSame(ApiClientRemote::CHECK_TIMEOUT, $this->transport->getOptions()[0]->timeout);
    }

    public function testMissingSettingsLeaveTheRemoteUnconfigured(): void
    {
        $status = $this->check(new ClientDefinition(key: 'demo', label: 'Demo API', apiKeyRequired: true));

        $this->assertSame(RemoteState::Unconfigured, $status->state);
        $this->assertSame('Missing: base_url, api_key.', $status->message);
        $this->assertSame([], $this->transport->getRequests());
    }

    private function check(ClientDefinition $definition): RemoteStatus
    {
        $client = (new ApiClientFactory($this->transport))->create($definition);

        return (new RemoteRegistry([new ApiClientRemote($definition, $client)]))->check($definition->key);
    }
}
