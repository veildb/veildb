<?php

declare(strict_types=1);

namespace App\Tests\Unit\Enums;

use App\Enums\Database\Rule\Engine\MysqlTypesEnum;
use App\Enums\Database\Rule\FakersEnum;
use PHPUnit\Framework\TestCase;

class FakersEnumTest extends TestCase
{
    /**
     * A new case missing from a `match` only fails at runtime when the UI loads options.
     */
    public function testEveryFakerHasLabelAndSupportedFieldTypes(): void
    {
        foreach (FakersEnum::getOptionsWithType() as $option) {
            $this->assertNotSame('', $option['label'], $option['value']);
            $this->assertNotEmpty($option['field_types'], $option['value']);
            $this->assertSame(array_values(array_unique($option['field_types'])), $option['field_types']);
        }
    }

    public function testDateFakerIsOfferedOnlyForDateColumns(): void
    {
        $types = FakersEnum::DATE_BETWEEN->getSupportedFieldTypes();

        foreach (MysqlTypesEnum::getDateTypes() as $dateType) {
            $this->assertContains($dateType, $types);
        }
        foreach (MysqlTypesEnum::getStringTypes() as $stringType) {
            $this->assertNotContains($stringType, $types);
        }
    }

    public function testTextFakersAreNotOfferedForNumericColumns(): void
    {
        $types = FakersEnum::EMAIL->getSupportedFieldTypes();

        foreach (MysqlTypesEnum::getNumericTypes() as $numericType) {
            $this->assertNotContains($numericType, $types);
        }
    }
}
