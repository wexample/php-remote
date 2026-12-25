<?php

declare(strict_types=1);

namespace Wexample\PhpRemote\Tests\Unit\Class;

use PHPUnit\Framework\TestCase;
use Wexample\PhpRemote\Class\RemoteCall;

class RemoteCallTest extends TestCase
{
    public function testTheAddressLosesItsUserAndTheValueOfACredentialParameter(): void
    {
        $call = new RemoteCall('demo', 'get', 'https://bob:hunter2@api.demo.test:8443/v1/things?symbol=BTC&API_KEY=abcdef123456&page=2&token=xyz#top');

        $this->assertSame('GET', $call->method);
        $this->assertSame('https://api.demo.test:8443/v1/things?symbol=BTC&API_KEY=[redacted]&page=2&token=[redacted]#top', $call->url);
        $this->assertSame('api.demo.test:8443', $call->getHost());
    }

    public function testADeclaredSecretIsReplacedWhereverItShows(): void
    {
        $call = new RemoteCall(
            'flex',
            'GET',
            'https://flex.test/statement?t=tok/en+1234&q=42',
            statusCode: 403,
            error: 'HTTP 403 returned for "https://flex.test/statement?t=tok%2Fen%2B1234&q=42".',
            excerpt: '{"error": "token tok/en+1234 is revoked"}',
            secrets: ['tok/en+1234'],
        );

        $this->assertSame('https://flex.test/statement?t=[redacted]&q=42', $call->url);
        $this->assertSame('HTTP 403 returned for "https://flex.test/statement?t=[redacted]&q=42".', $call->error);
        $this->assertSame('{"error": "token [redacted] is revoked"}', $call->excerpt);
    }

    public function testWhatIsSaidOfACallOutsideItIsRedactedTheSameWay(): void
    {
        // A failure raised, a status shown: the transport's wording quotes the address.
        $this->assertSame(
            'Idle timeout reached for "https://flex.test/statement?t=[redacted]&q=42".',
            RemoteCall::redact('Idle timeout reached for "https://flex.test/statement?t=tok%2Fen%2B1234&q=42".', ['tok/en+1234'])
        );
    }

    public function testASecretIsFoundHoweverTheAddressEscapesIt(): void
    {
        $secret = 'ab/cd+ef g==';

        foreach ([
            'as it is' => 'ab/cd+ef g==',
            'escaped whole' => 'ab%2Fcd%2Bef%20g%3D%3D',
            'escaped as a form' => 'ab%2Fcd%2Bef+g%3D%3D',
            // Symfony's `query` leaves the slash, escapes the rest.
            'escaped in part' => 'ab/cd%2Bef%20g%3D%3D',
            'escaped in lower case' => 'ab%2fcd%2bef%20g%3d%3d',
        ] as $form => $written) {
            $this->assertSame(
                'https://flex.test/statement?t=[redacted]&q=42',
                new RemoteCall('flex', 'GET', 'https://flex.test/statement?t='.$written.'&q=42', secrets: [$secret])->url,
                $form
            );
        }
    }

    public function testASecretBeginningAnotherLeavesNothingOfTheLongerOne(): void
    {
        $call = new RemoteCall('demo', 'GET', 'https://demo.test/a/abcdefghij/b/abcdef', secrets: ['abcdef', 'abcdefghij']);

        $this->assertSame('https://demo.test/a/[redacted]/b/[redacted]', $call->url);
    }

    public function testAPasswordIsRemovedWhateverItIsMadeOf(): void
    {
        $this->assertSame('http://host.test/path', new RemoteCall('demo', 'GET', "http://bob:it's@host.test/path")->url);
        $this->assertSame('http://host.test/path', new RemoteCall('demo', 'GET', 'http://bob:pa@ss@host.test/path')->url);
        // What comes after where the address goes is no user: a mail in a path, in a query.
        $this->assertSame('http://host.test/users/bob@host.test?mail=bob@host.test', new RemoteCall('demo', 'GET', 'http://host.test/users/bob@host.test?mail=bob@host.test')->url);
        $this->assertSame('Refused "http://host.test/path" for bob@host.test', new RemoteCall('demo', 'GET', 'http://host.test/', error: 'Refused "http://bob:secret@host.test/path" for bob@host.test')->error);
    }

    public function testASecretTooShortToBeToldApartIsLeftToTheNameOfItsParameter(): void
    {
        $call = new RemoteCall('demo', 'GET', 'https://key.demo.test/keys?key=key', secrets: ['key', '', null]);

        $this->assertSame('https://key.demo.test/keys?key=[redacted]', $call->url);
        $this->assertSame('key.demo.test', $call->getHost());
    }

    public function testWhatIsKeptFitsAColumn(): void
    {
        $call = new RemoteCall(
            'demo',
            'GET',
            'https://demo.test/'.str_repeat('a', 3000),
            statusCode: 500,
            excerpt: "caf\xC3\xA9 \xFF\0 ".str_repeat('é', 3000),
        );

        $this->assertSame(RemoteCall::TEXT_LENGTH, mb_strlen($call->url));
        $this->assertSame(RemoteCall::TEXT_LENGTH, mb_strlen($call->excerpt));
        $this->assertStringStartsWith('café ? é', $call->excerpt);
        $this->assertTrue(mb_check_encoding($call->excerpt, 'UTF-8'));
    }

    public function testAnEmptyExcerptIsNone(): void
    {
        $this->assertNull(new RemoteCall('demo', 'GET', 'https://demo.test/', 404, excerpt: '')->excerpt);
    }

    public function testACallFailsWithoutAnAnswerWithAnErrorStatusOrWhenCutOnTheWay(): void
    {
        $this->assertFalse(new RemoteCall('demo', 'GET', 'https://demo.test/', 200)->isFailure());
        $this->assertFalse(new RemoteCall('demo', 'GET', 'https://demo.test/', 304)->isFailure());
        $this->assertTrue(new RemoteCall('demo', 'GET', 'https://demo.test/')->isFailure());
        $this->assertTrue(new RemoteCall('demo', 'GET', 'https://demo.test/', 429)->isFailure());
        $this->assertTrue(new RemoteCall('demo', 'GET', 'https://demo.test/', 200, error: 'Transfer closed with 12 bytes remaining.')->isFailure());
    }

    public function testWhatHasNoStatusFailsOnlyWhenItIsStopped(): void
    {
        // A session with a mail server: nothing in it answers a status.
        $this->assertFalse((new RemoteCall('imap', 'IMAP', 'imaps://mail.example.org:993', null))->isFailure());
        $this->assertTrue((new RemoteCall('imap', 'IMAP', 'imaps://mail.example.org:993', null, error: 'Connection refused.'))->isFailure());
        $this->assertSame('mail.example.org:993', (new RemoteCall('imap', 'IMAP', 'imaps://mail.example.org:993', null))->getHost());
    }

    public function testARequestNoRemoteClaimsHasNoKey(): void
    {
        $call = new RemoteCall(null, 'POST', 'http://localhost/hook');

        $this->assertNull($call->remoteKey);
        $this->assertSame('localhost', $call->getHost());
    }
}
