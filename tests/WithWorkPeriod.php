<?php

namespace Tests;

use App\Models\Setting;

trait WithWorkPeriod
{
    protected function setUpWithWorkPeriod(): void
    {
        $settings = Setting::calendar(true);
        $settings->logbook_start_date = '2026-12-01';
        $settings->logbook_end_date = '2026-12-31';
        $settings->save();
    }
}
