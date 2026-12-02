<?php

declare(strict_types=1);

namespace App\Tests\Unit\Service\Database;

use App\Entity\Database\Database;
use App\Entity\Database\DatabaseDump;
use App\Entity\Database\DatabaseRule;
use App\Enums\Database\DumpStatusEnum;
use App\Repository\Database\DatabaseDumpRepository;
use App\Service\Database\ScheduleDump;
use App\Repository\Workspace\NotificationRepository;
use App\Service\Logger;
use PHPUnit\Framework\TestCase;
use Psr\Log\AbstractLogger;
use Psr\Log\LogLevel;

class ScheduleDumpTest extends TestCase
{
    private const EVERY_MINUTE = '* * * * *';
    private const NEVER = '0 0 31 2 *';

    /** @var string[] PSR levels logged during the test */
    private array $loggedLevels = [];

    private function logger(): Logger
    {
        $psrLogger = new class ($this->loggedLevels) extends AbstractLogger {
            public function __construct(private array &$levels)
            {
            }

            public function log($level, \Stringable|string $message, array $context = []): void
            {
                $this->levels[] = $level;
            }
        };

        return new Logger($psrLogger, $this->createStub(NotificationRepository::class));
    }

    private function rule(string $schedule): DatabaseRule
    {
        return (new DatabaseRule())->setSchedule($schedule)->setDb(new Database());
    }

    public function testDueRuleSchedulesADumpWhenNoneIsPending(): void
    {
        $repository = $this->createMock(DatabaseDumpRepository::class);
        $repository->method('count')->willReturn(0);
        $repository->expects($this->once())
            ->method('save')
            ->with($this->callback(
                fn(DatabaseDump $dump) => $dump->getStatus() === DumpStatusEnum::SCHEDULED->value
            ));

        (new ScheduleDump($repository, $this->logger()))->createForRule($this->rule(self::EVERY_MINUTE));
    }

    public function testDueRuleDoesNotStackDumpsWhenOneIsAlreadyPending(): void
    {
        $repository = $this->createMock(DatabaseDumpRepository::class);
        $repository->method('count')->willReturn(1);
        $repository->expects($this->never())->method('save');
        (new ScheduleDump($repository, $this->logger()))->createForRule($this->rule(self::EVERY_MINUTE));

        $this->assertSame([LogLevel::WARNING], $this->loggedLevels);
    }

    public function testRuleThatIsNotDueDoesNothing(): void
    {
        $repository = $this->createMock(DatabaseDumpRepository::class);
        $repository->expects($this->never())->method('save');

        (new ScheduleDump($repository, $this->logger()))->createForRule($this->rule(self::NEVER));
    }

    public function testInvalidCronIsLoggedInsteadOfBreakingTheSchedulerRun(): void
    {
        $repository = $this->createMock(DatabaseDumpRepository::class);
        $repository->expects($this->never())->method('save');
        (new ScheduleDump($repository, $this->logger()))->createForRule($this->rule('not a cron'));

        $this->assertSame([LogLevel::ERROR], $this->loggedLevels);
    }
}
