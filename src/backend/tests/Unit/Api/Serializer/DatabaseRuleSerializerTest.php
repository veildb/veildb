<?php

declare(strict_types=1);

namespace App\Tests\Unit\Api\Serializer;

use App\Api\Serializer\DatabaseRuleSerializer;
use App\Entity\Database\DatabaseRule;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/**
 * The serializer turns the UI rule list into the payload the agent executes,
 * so these tests pin that payload shape.
 */
class DatabaseRuleSerializerTest extends TestCase
{
    private function toAgentPayload(array $rule): array
    {
        $serializer = new DatabaseRuleSerializer();
        $serializer->setNormalizer(new class implements NormalizerInterface {
            public function normalize(mixed $object, ?string $format = null, array $context = []): array
            {
                return $object->getRule();
            }

            public function supportsNormalization(mixed $data, ?string $format = null, array $context = []): bool
            {
                return true;
            }

            public function getSupportedTypes(?string $format): array
            {
                return ['*' => true];
            }
        });

        return $serializer->normalize((new DatabaseRule())->setRule($rule), 'json');
    }

    public function testRulesAreKeyedByTableWithColumnsKeyedByName(): void
    {
        $payload = $this->toAgentPayload([[
            'table' => 'users',
            'method' => 'fake',
            'columns' => [
                ['name' => 'email', 'value' => 'safeEmail'],
            ],
        ]]);

        $this->assertSame([
            'users' => [
                'columns' => [
                    'email' => [
                        'name' => 'email',
                        'value' => 'safeEmail',
                        'options' => [],
                        'method' => 'fake',
                    ],
                ],
                'method' => 'fake',
            ],
        ], $payload);
    }

    public function testTruncateDropsColumns(): void
    {
        $payload = $this->toAgentPayload([[
            'table' => 'logs',
            'method' => 'truncate',
            'columns' => [['name' => 'message', 'value' => 'text']],
        ]]);

        $this->assertSame([], $payload['logs']['columns']);
        $this->assertSame('truncate', $payload['logs']['method']);
    }

    public function testColumnMethodOverridesTableMethod(): void
    {
        $payload = $this->toAgentPayload([[
            'table' => 'users',
            'method' => 'custom',
            'columns' => [
                ['name' => 'password', 'value' => 'secret', 'method' => 'update'],
                ['name' => 'email', 'value' => 'email'],
            ],
        ]]);

        $this->assertSame('update', $payload['users']['columns']['password']['method']);
        $this->assertSame('custom', $payload['users']['columns']['email']['method']);
    }

    public function testFakerOptionsAreSanitisedBeforeReachingTheAgent(): void
    {
        $payload = $this->toAgentPayload([[
            'table' => 'orders',
            'method' => 'fake',
            'columns' => [[
                'name' => 'total',
                'value' => 'numberBetween',
                'options' => ['int1' => 1, 'int2' => 'x', 'evil' => 'DROP TABLE'],
            ]],
        ]]);

        $this->assertSame(['int1' => 1], $payload['orders']['columns']['total']['options']);
    }

    public function testTableConditionsAreJoinedWithAndByDefault(): void
    {
        $payload = $this->toAgentPayload([[
            'table' => 'users',
            'method' => 'truncate',
            'conditions' => [
                ['column' => 'id', 'operator' => 'gt', 'value' => '10'],
                ['column' => 'deleted_at', 'operator' => 'null', 'value' => null],
            ],
        ]]);

        $this->assertSame("id > '10' AND deleted_at IS NULL", $payload['users']['where']);
    }

    public function testOrConditionOperatorJoinsWithOr(): void
    {
        $payload = $this->toAgentPayload([[
            'table' => 'users',
            'method' => 'fake',
            'columns' => [[
                'name' => 'email',
                'value' => 'email',
                'conditionOperator' => 'or',
                'conditions' => [
                    ['column' => 'role', 'operator' => 'eq', 'value' => 'customer'],
                    ['column' => 'id', 'operator' => 'in', 'value' => '1,2'],
                ],
            ]],
        ]]);

        $this->assertSame("role = 'customer' OR id IN (1,2)", $payload['users']['columns']['email']['where']);
        $this->assertArrayNotHasKey('where', $payload['users']);
    }

    public function testGraphqlResponsesAreNotTransformed(): void
    {
        $serializer = new DatabaseRuleSerializer();

        $this->assertFalse($serializer->supportsNormalization(new DatabaseRule(), 'graphql'));
        $this->assertTrue($serializer->supportsNormalization(new DatabaseRule(), 'json'));
    }
}
