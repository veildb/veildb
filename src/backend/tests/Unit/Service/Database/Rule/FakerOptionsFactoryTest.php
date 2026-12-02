<?php

declare(strict_types=1);

namespace App\Tests\Unit\Service\Database\Rule;

use App\Enums\Database\Rule\FakersEnum;
use App\Service\Database\Rule\FakerOptionsFactory;
use PHPUnit\Framework\TestCase;

class FakerOptionsFactoryTest extends TestCase
{
    private function process(FakersEnum|string $faker, ?array $options): array
    {
        $type = $faker instanceof FakersEnum ? $faker->value : $faker;

        return (new FakerOptionsFactory())->create($type)->process($options);
    }

    public function testNumberBetweenKeepsOnlyNumericBounds(): void
    {
        $result = $this->process(FakersEnum::RANDOM_NUMBER, [
            'int1' => '10',
            'int2' => 'abc',
            'date1' => '2020-01-01',
        ]);

        $this->assertSame(['int1' => '10'], $result);
    }

    public function testDateTimeBetweenKeepsOnlyParsableDates(): void
    {
        $result = $this->process(FakersEnum::DATE_BETWEEN, [
            'date1' => '2020-01-01',
            'date2' => 'not a date',
            'int1' => 5,
        ]);

        $this->assertSame(['date1' => '2020-01-01'], $result);
    }

    public function testDateTimeBetweenDropsNonStringValuesInsteadOfThrowing(): void
    {
        $result = $this->process(FakersEnum::DATE_BETWEEN, ['date1' => ['2020-01-01'], 'date2' => 20200101]);

        $this->assertSame([], $result);
    }

    /**
     * @dataProvider fakersWithValidatedOptions
     */
    public function testNullOptionsBecomeEmptyArray(FakersEnum $faker): void
    {
        $this->assertSame([], $this->process($faker, null));
    }

    public static function fakersWithValidatedOptions(): iterable
    {
        yield 'numberBetween' => [FakersEnum::RANDOM_NUMBER];
        yield 'dateTimeBetween' => [FakersEnum::DATE_BETWEEN];
        yield 'default' => [FakersEnum::EMAIL];
    }

    public function testFakersWithoutValidatorPassOptionsThrough(): void
    {
        $options = ['anything' => 'goes'];

        $this->assertSame($options, $this->process(FakersEnum::EMAIL, $options));
        $this->assertSame($options, $this->process('someUnknownFaker', $options));
    }
}
