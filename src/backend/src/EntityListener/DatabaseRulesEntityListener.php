<?php

declare(strict_types=1);

namespace App\EntityListener;

use App\Entity\Database\DatabaseRule;
use App\Enums\Database\Rule\MethodEnum;
use App\Exception\ValidationException;
use App\Exception\OperationDeniedException;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsEntityListener;
use Doctrine\ORM\Events;
use Doctrine\Persistence\Event\LifecycleEventArgs;
use Symfony\Component\Uid\Factory\UuidFactory;

#[AsEntityListener(event: Events::prePersist, entity: DatabaseRule::class)]
#[AsEntityListener(event: Events::preUpdate, entity: DatabaseRule::class)]
readonly class DatabaseRulesEntityListener
{
    public function __construct(
        private UuidFactory $uuidFactory,
    ) {
    }

    /**
     * @throws OperationDeniedException
     */
    public function prePersist(DatabaseRule $databaseRule, LifecycleEventArgs $event): void
    {
        $this->validateRule($databaseRule);
        $this->assignSyntheticDataOrder($databaseRule);

        if ($databaseRule->getDb()->getDatabaseRule() && $databaseRule->getDb()->getDatabaseRule()->getId()) {
            throw new OperationDeniedException("The Database could have only one assigned Rule.");
        }
        $databaseRule->generateUuid($this->uuidFactory);
    }

    public function preUpdate(DatabaseRule $databaseRule, LifecycleEventArgs $event): void
    {
        $this->validateRule($databaseRule);
        $this->assignSyntheticDataOrder($databaseRule);
        $databaseRule->generateUuid($this->uuidFactory);
    }

    /**
     * Basic rule validation
     *
     * @param DatabaseRule $databaseRule
     * @return void
     */
    private function validateRule(DatabaseRule $databaseRule): void
    {
        $rules = $databaseRule->getRule();
        if (empty($rules)) {
            return;
        }

        $dbSchema = $this->parseDbSchema($databaseRule);

        foreach ($rules as $rule) {
            $method = $rule['method'] ?? '';

            // The UI stores method-less rules only to keep a table status (ready / action required).
            if ($method === '') {
                if (!empty($rule['columns'])) {
                    $this->throwValidationError(sprintf("Method is not specified for table '%s'", $rule['table']));
                }
                continue;
            }

            if (MethodEnum::tryFrom($method) === null) {
                $this->throwValidationError(sprintf("Method %s doesn't exist", $method));
            }

            if ($method === MethodEnum::SYNTHETIC_DATA->value) {
                $this->validateSyntheticDataRule($rule);
            }

            foreach ($rule['columns'] ?? [] as $column) {
                if (empty($column['method'])) {
                    $this->throwValidationError("Method is not specified for column");
                }

                if (MethodEnum::tryFrom($column['method']) === null) {
                    $this->throwValidationError(sprintf("Method %s doesn't exist", $column['method']));
                }

                if ($dbSchema !== null) {
                    $tableName = $rule['table'];
                    $columnName = $column['name'];
                    $columnMeta = $dbSchema[$tableName][$columnName] ?? null;

                    if ($columnMeta !== null) {
                        if (!empty($columnMeta['primary_key'])) {
                            $this->throwValidationError(
                                sprintf("Column '%s' in table '%s' is a primary key and cannot have a rule assigned.", $columnName, $tableName)
                            );
                        }
                        if (!empty($columnMeta['foreign_key'])) {
                            $this->throwValidationError(
                                sprintf("Column '%s' in table '%s' is a foreign key and cannot have a rule assigned.", $columnName, $tableName)
                            );
                        }
                    }
                }
            }
        }
    }

    private function validateSyntheticDataRule(array $rule): void
    {
        $rowCount = $rule['rowCount'] ?? null;
        if (!is_int($rowCount) || $rowCount < 1) {
            $this->throwValidationError(
                sprintf("Row count for table '%s' must be a positive integer.", $rule['table'])
            );
        }

        foreach ($rule['columns'] ?? [] as $column) {
            $value = $column['value'] ?? null;
            if ($value === null || $value === '') {
                $this->throwValidationError(
                    sprintf("Value is not specified for column '%s' in table '%s'.", $column['name'], $rule['table'])
                );
            }
        }
    }

    /**
     * Compute and assign topological order to synthetic_data table rules based on FK dependencies.
     * Tables with no FK dependencies among the synthetic_data set get order=0; each dependent
     * layer increments by one.
     */
    private function assignSyntheticDataOrder(DatabaseRule $databaseRule): void
    {
        $rules = $databaseRule->getRule();
        if (empty($rules)) {
            return;
        }

        $dbSchema = $this->parseDbSchema($databaseRule);

        // Collect only synthetic_data table names
        $syntheticTables = [];
        foreach ($rules as $rule) {
            if (($rule['method'] ?? '') === MethodEnum::SYNTHETIC_DATA->value) {
                $syntheticTables[] = $rule['table'];
            }
        }

        if (empty($syntheticTables)) {
            return;
        }

        $orders = $this->computeTopologicalOrder($syntheticTables, $dbSchema ?? []);

        // Write computed order back into each synthetic_data rule entry
        $updated = array_map(function (array $rule) use ($orders) {
            if (($rule['method'] ?? '') === MethodEnum::SYNTHETIC_DATA->value) {
                $rule['order'] = $orders[$rule['table']] ?? 0;
            }
            return $rule;
        }, $rules);

        $databaseRule->setRule($updated);
    }

    /**
     * Kahn's algorithm: assigns a generation level to each table.
     * Tables with no dependencies among $tables get level 0; each dependent layer increments.
     *
     * @param string[] $tables
     * @param array<string, array<string, mixed>> $dbSchema
     * @return array<string, int>  table => order
     */
    private function computeTopologicalOrder(array $tables, array $dbSchema): array
    {
        $tableSet = array_flip($tables);

        // adjacency: parent -> [dependents]
        $graph = array_fill_keys($tables, []);
        // in-degree: how many synthetic parents each table depends on
        $inDegree = array_fill_keys($tables, 0);

        foreach ($tables as $table) {
            $columns = $dbSchema[$table] ?? [];
            $seenParents = [];
            foreach ($columns as $colMeta) {
                $parent = $colMeta['foreign_key']['foreign_table'] ?? null;
                if ($parent !== null && isset($tableSet[$parent]) && $parent !== $table && !in_array($parent, $seenParents, true)) {
                    $graph[$parent][] = $table;
                    $inDegree[$table]++;
                    $seenParents[] = $parent;
                }
            }
        }

        // Start BFS with all tables that have no synthetic dependencies
        $queue = array_keys(array_filter($inDegree, fn(int $d) => $d === 0));
        $orders = [];
        $level = 0;

        while (!empty($queue)) {
            $nextQueue = [];
            foreach ($queue as $node) {
                $orders[$node] = $level;
                foreach ($graph[$node] as $dependent) {
                    $inDegree[$dependent]--;
                    if ($inDegree[$dependent] === 0) {
                        $nextQueue[] = $dependent;
                    }
                }
            }
            $queue = $nextQueue;
            $level++;
        }

        // Assign remaining order to any tables in a circular dependency
        foreach ($tables as $table) {
            if (!isset($orders[$table])) {
                $orders[$table] = $level++;
            }
        }

        return $orders;
    }

    /**
     * Parse the database schema JSON into an associative array, or return null if unavailable.
     *
     * @param DatabaseRule $databaseRule
     * @return array<string, array<string, mixed>>|null
     */
    private function parseDbSchema(DatabaseRule $databaseRule): ?array
    {
        $db = $databaseRule->getDb();
        if ($db === null) {
            return null;
        }

        $schemaJson = $db->getDbSchema();
        if (empty($schemaJson)) {
            return null;
        }

        $schema = json_decode($schemaJson, true);
        return is_array($schema) ? $schema : null;
    }

    /**
     * @param string $error
     * @return never
     */
    private function throwValidationError(string $error): never
    {
        throw new ValidationException($error);
    }
}
