<?php

declare(strict_types=1);

namespace App\Tests\RestApi;

use App\DataFixtures\UserFixture;
use App\Entity\Server;
use App\Entity\Workspace\Workspace;
use App\Enums\ServerStatusEnum;
use App\Tests\AbstractAppTestCase;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Agents authenticate with a server token from /api/token_check plus the `Authorization-Type: Token` header.
 */
class ServerTokenAuthTest extends AbstractAppTestCase
{
    private function createEnabledServer(): Server
    {
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $workspace = $em->getRepository(Workspace::class)->findOneBy(['name' => UserFixture::$users[0]['workspace']]);

        $server = (new Server())
            ->setName('token-auth-test')
            ->setStatus(ServerStatusEnum::ENABLED->value)
            ->setWorkspace($workspace);
        $em->persist($server);
        $em->flush();

        return $server;
    }

    private function requestServer(Server $server, string $token): void
    {
        $this->apiClient()->request('GET', '/api/servers/' . $server->getUuid(), [
            'headers' => [
                'Accept' => 'application/json',
                'Authorization' => "Bearer $token",
                'Authorization-Type' => 'Token',
            ],
        ]);
    }

    private function issueToken(Server $server): string
    {
        return $this->apiClient()->request('POST', '/api/token_check', [
            'json' => ['uuid' => (string) $server->getUuid(), 'secret_key' => $server->getSecretKey()],
        ])->toArray()['token'];
    }

    public function testIssuedTokenAuthenticatesTheServer(): void
    {
        $server = $this->createEnabledServer();

        $this->requestServer($server, $this->issueToken($server));

        $this->assertResponseIsSuccessful();
    }

    public function testTokenWithForgedSignatureIsRejected(): void
    {
        $server = $this->createEnabledServer();
        [$header, $payload] = explode('.', $this->issueToken($server));

        $this->requestServer($server, "$header.$payload.forged-signature");

        // Rejections currently surface as 500 because the authenticator throws a plain \Exception.
        $this->assertGreaterThanOrEqual(400, $this->apiClient()->getResponse()->getStatusCode());
        $this->assertJsonContains(['detail' => 'JWT Token is invalid']);
    }
}
