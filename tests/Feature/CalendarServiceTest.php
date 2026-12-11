<?php

namespace Tests\Feature;

use Carbon\Carbon;

class CalendarServiceTest extends AlochokTestCase
{
    public function test_availability_map_covers_24_months(): void
    {
        $speaker = $this->publishedSpeaker();
        $map = $speaker->availabilityMap();
        $this->assertGreaterThanOrEqual(700, count($map));
        $this->assertArrayHasKey(today()->toDateString(), $map);
        $this->assertSame('free', $map[today()->toDateString()]);
    }

    public function test_status_on_reflects_slot(): void
    {
        $speaker = $this->publishedSpeaker();
        $date = Carbon::parse(now()->addDays(9)->toDateString());
        $speaker->slots()->create(['date' => $date->toDateString(), 'status' => 'blocked']);
        $this->assertSame('blocked', $speaker->statusOn($date));
        $this->assertFalse($speaker->isFreeOn($date));
        $this->assertTrue($speaker->isFreeOn($date->copy()->addDay()));
    }
}
