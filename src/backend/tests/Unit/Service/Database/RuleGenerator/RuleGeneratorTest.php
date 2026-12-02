<?php

declare(strict_types=1);

namespace App\Tests\Unit\Service\Database\RuleGenerator;

use App\Service\Database\RuleGenerator\RuleGenerator;
use PHPUnit\Framework\TestCase;

/**
 * Uses the real pattern files so a change to them is caught here.
 */
class RuleGeneratorTest extends TestCase
{
    private function generate(array $schema): array
    {
        $configDir = dirname(__DIR__, 5) . '/config/rules';
        $generator = new RuleGenerator(
            $configDir . '/generator_patterns.yaml',
            $configDir . '/generator_service_words.json'
        );

        return $generator->generate($schema);
    }

    /**
     * @return array<string, string> column name => suggested faker value
     */
    private function suggestionsFor(string $table, array $columns): array
    {
        $rule = $this->generate([$table => $columns]);
        if (!$rule) {
            return [];
        }

        return array_column($rule[0]['columns'], 'value', 'name');
    }

    public function testEmptySchemaProducesNoRule(): void
    {
        $this->assertSame([], $this->generate([]));
    }

    public function testSuggestsFakersForSensitiveStringColumns(): void
    {
        $suggestions = $this->suggestionsFor('customers', [
            'id' => ['type' => 'int'],
            'contact_email' => ['type' => 'varchar'],
            'phone' => ['type' => 'varchar'],
            'password_hash' => ['type' => 'varchar'],
        ]);

        $this->assertSame([
            'contact_email' => 'safeEmail',
            'phone' => 'phoneNumber',
            'password_hash' => 'password',
        ], $suggestions);
    }

    public function testNonStringColumnsAreNotMatchedByTerm(): void
    {
        $this->assertSame([], $this->suggestionsFor('customers', [
            'email_verified' => ['type' => 'tinyint'],
        ]));
    }

    public function testFirstAndLastNameColumnsGetSpecificFakers(): void
    {
        $suggestions = $this->suggestionsFor('users', [
            'first_name' => ['type' => 'varchar'],
            'last_name' => ['type' => 'varchar'],
            'name' => ['type' => 'varchar'],
        ]);

        $this->assertSame([
            'first_name' => 'firstName',
            'last_name' => 'lastName',
            'name' => 'name',
        ], $suggestions);
    }

    public function testNameIsOnlySuggestedForPeopleTables(): void
    {
        $this->assertSame([], $this->suggestionsFor('products', ['name' => ['type' => 'varchar']]));
    }

    public function testServiceWordTablesAreIgnoredForTableScopedPatterns(): void
    {
        $this->assertSame([], $this->suggestionsFor('user_role', ['name' => ['type' => 'varchar']]));
    }

    public function testSuggestionShapeExpectedByFrontend(): void
    {
        $rule = $this->generate([
            'products' => ['sku' => ['type' => 'varchar']],
            'users' => [
                'id' => ['type' => 'int'],
                'email' => ['type' => 'varchar'],
                'phone' => ['type' => 'varchar'],
            ],
        ]);

        $this->assertCount(1, $rule, 'tables without suggestions are dropped');
        $table = array_values($rule)[0];
        $this->assertSame('users', $table['table']);
        $this->assertSame('suggested', $table['status']);
        $this->assertSame('custom', $table['method']);
        $this->assertSame(['users_row_0', 'users_row_1'], array_column($table['columns'], 'index'));
    }
}
