<?php

namespace App\Tests;
use ApiPlatform\Symfony\Bundle\Test\ApiTestCase;
use ApiPlatform\Symfony\Bundle\Test\Client;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Uid\Uuid;

abstract class AbstractAppTestCase extends ApiTestCase
{
    protected array $tokens = [];
    protected ?Client $client = null;

    public function getToken(string $email, string $password): string
    {
        if (empty($this->tokens[$email])) {
            $client = $this->apiClient();

            // Authenticate and obtain a JWT token
            $client->request('POST', '/api/login_check', [
                'headers' => ['Content-Type' => 'application/json'],
                'json' => [
                    'username' => $email, // Replace with a valid username
                    'password' => $password, // Replace with a valid password
                ],
            ]);

            $responseData = json_decode($client->getResponse()->getContent(), true);
            $this->tokens[$email] = $responseData['token'];
        }

        return $this->tokens[$email];
    }

    protected function getHeaders(string $token): array
    {
        return [
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
            'Authorization' => "Bearer $token"
        ];
    }

    protected function apiClient(): Client
    {
        if ($this->client === null) {
            $this->client = static::createClient([], ['base_uri' => 'http://nginx/']);
        }
        return $this->client;
    }


    /**
     * The API no longer exposes `workspace` on read, so ownership is checked in the DB.
     */
    protected function getWorkspaceNameOf(string $entityClass, string $uuidField, string $uuid): ?string
    {
        $entity = static::getContainer()->get(EntityManagerInterface::class)
            ->getRepository($entityClass)
            ->findOneBy([$uuidField => Uuid::fromString($uuid)]);

        return $entity?->getWorkspace()?->getName();
    }
}
