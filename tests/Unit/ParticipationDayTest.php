<?php

namespace Tests\Unit;

use App\Enums\ParticipationDay;
use PHPUnit\Framework\TestCase;

class ParticipationDayTest extends TestCase
{
    public function test_default_is_both(): void
    {
        $this->assertSame(ParticipationDay::Both, ParticipationDay::default());
        $this->assertSame('both', ParticipationDay::default()->value);
        $this->assertSame('両日', ParticipationDay::Both->label());
        $this->assertSame('1日目', ParticipationDay::Day1->label());
        $this->assertSame('2日目', ParticipationDay::Day2->label());
    }

    public function test_values_and_day_number_filtering(): void
    {
        $this->assertSame(['both', 'day1', 'day2'], ParticipationDay::values());
        $this->assertSame(['both', 'day1'], ParticipationDay::valuesForDayNumber(1));
        $this->assertSame(['both', 'day2'], ParticipationDay::valuesForDayNumber(2));

        $this->assertTrue(ParticipationDay::Both->appliesToDayNumber(1));
        $this->assertTrue(ParticipationDay::Both->appliesToDayNumber(2));
        $this->assertTrue(ParticipationDay::Day1->appliesToDayNumber(1));
        $this->assertFalse(ParticipationDay::Day1->appliesToDayNumber(2));
        $this->assertFalse(ParticipationDay::Day2->appliesToDayNumber(1));
        $this->assertTrue(ParticipationDay::Day2->appliesToDayNumber(2));
    }
}
