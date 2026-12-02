<?php

namespace App\Tests\RestApi;

use App\DataFixtures\UserFixture;
use App\Entity\Workspace\Workspace;
use App\Entity\Database\Database;
use App\Tests\AbstractAppTestCase;

class DatabaseTest extends AbstractAppTestCase
{
    public function testGetCollection(): void
    {
        $userFixture1 = UserFixture::$users[0];
        $userFixture2 = UserFixture::$users[1];

        $token = $this->getToken($userFixture1['email'], $userFixture1['password']);

        $databases = $this->apiClient()->request(
            'GET',
            '/api/databases',
            [
                'headers' => $this->getHeaders($token)
            ]
        )->toArray();

        $this->assertResponseIsSuccessful();
        $this->assertNotEmpty($databases);

        // Verify user1 get only his workspace entities
        foreach ($databases as $database) {
            $this->assertSame(
                $userFixture1['workspace'],
                $this->getWorkspaceNameOf(Database::class, 'uid', $database['uid'])
            );
        }

        // Verify user2 doesn't have access to server of user1
        $wrongUuid = $databases[0]['uid'];
        $token2 = $this->getToken($userFixture2['email'], $userFixture2['password']);

        $this->apiClient()->request(
            'GET',
            sprintf("/api/databases/%s", $wrongUuid),
            [
                'headers' => $this->getHeaders($token2)
            ]
        );

        $this->assertResponseStatusCodeSame(404);
    }

    public function testCreateDatabase(): void
    {
        // Verify server creates successfully
        $userFixture1 = UserFixture::$users[0];
        $token = $this->getToken($userFixture1['email'], $userFixture1['password']);
        $user = $this->apiClient()->request(
            'GET',
            '/api/users',
            [
                'headers' => $this->getHeaders($token),
                'query' => [
                    'email' => $userFixture1['email']
                ]
            ]
        )->toArray()[0];

        $workspaceIri = $this->findIriBy(Workspace::class, ['code' => $user['workspaces'][0]['code']]);
        $created = $this->apiClient()->request(
            'POST',
            '/api/databases',
            [
                'headers' => $this->getHeaders($token),
                'json' => [
                    'name' => "Test",
                    'workspace' => $workspaceIri,
                    'status' => 'enabled'
                ]
            ]
        )->toArray();

        $this->assertJsonContains(['name' => 'Test', 'status' => 'enabled']);
        $this->assertSame(
            $userFixture1['workspace'],
            $this->getWorkspaceNameOf(Database::class, 'uid', $created['uid'])
        );
    }
}
