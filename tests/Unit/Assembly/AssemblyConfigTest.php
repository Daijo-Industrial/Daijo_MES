<?php

namespace Tests\Unit\Assembly;

use Tests\TestCase;

class AssemblyConfigTest extends TestCase
{
    public function test_assembly_config_defines_lines_shifts_and_checklists(): void
    {
        $lines = config('assembly.lines');
        $shifts = config('assembly.shifts');
        $downtimes = config('assembly.downtime_categories');
        $stations = config('assembly.manpower_stations');
        $setupItems = config('assembly.setup_check_items');

        $this->assertCount(14, $lines);
        $this->assertArrayHasKey('A', $lines);
        $this->assertArrayHasKey('L', $lines);
        $this->assertArrayHasKey('BUFF', $lines);
        $this->assertArrayHasKey('PCK_BUFF', $lines);

        $this->assertCount(3, $shifts);
        $this->assertSame([1, 2, 3], array_keys($shifts));

        $this->assertCount(5, $downtimes);
        $this->assertCount(4, $stations);
        $this->assertCount(23, $setupItems);
        $this->assertCount(23, array_unique(array_keys($setupItems)));
    }
}
