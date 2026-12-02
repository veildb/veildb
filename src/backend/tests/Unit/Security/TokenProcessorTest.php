<?php

declare(strict_types=1);

namespace App\Tests\Unit\Security;

use App\Security\TokenProcessor;
use Lexik\Bundle\JWTAuthenticationBundle\Services\KeyLoader\RawKeyLoader;
use PHPUnit\Framework\TestCase;

/**
 * Server (agent) tokens are HMAC-signed with the JWT private key contents.
 */
class TokenProcessorTest extends TestCase
{
    private function processor(string $key = 'signing-key-A-at-least-256-bits-long'): TokenProcessor
    {
        return new TokenProcessor(new RawKeyLoader($key, null, null), 'openssl', 'HS256', 60);
    }

    public function testGeneratedTokenRoundTripsServerIdentity(): void
    {
        $processor = $this->processor();
        $raw = $processor->generate('server-uuid', 'server-secret')->toString();

        $token = $processor->parse($raw);

        $this->assertSame('server-uuid', $token->claims()->get('uid'));
        $this->assertSame('server-secret', $token->headers()->get('secret_key'));
        $this->assertFalse($token->isExpired(new \DateTimeImmutable()));
        $this->assertTrue($token->isExpired(new \DateTimeImmutable('+61 seconds')));
    }

    public function testTokenSignedWithAnotherKeyIsRejected(): void
    {
        $raw = $this->processor('signing-key-B-at-least-256-bits-long')->generate('server-uuid', 'secret')->toString();

        $this->expectExceptionMessage('JWT Token is invalid');
        $this->processor()->parse($raw);
    }

    public function testTamperedPayloadIsRejected(): void
    {
        [$header, , $signature] = explode('.', $this->processor()->generate('server-uuid', 'secret')->toString());
        $forgedPayload = rtrim(strtr(base64_encode('{"uid":"other-server"}'), '+/', '-_'), '=');

        $this->expectExceptionMessage('JWT Token is invalid');
        $this->processor()->parse("$header.$forgedPayload.$signature");
    }

    public function testMalformedTokenIsRejected(): void
    {
        $this->expectExceptionMessage('JWT Token is invalid');
        $this->processor()->parse('not-a-jwt');
    }

    public function testUnsupportedAlgorithmFailsFast(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new TokenProcessor(new RawKeyLoader('k', null, null), 'openssl', 'none', 60);
    }
}
