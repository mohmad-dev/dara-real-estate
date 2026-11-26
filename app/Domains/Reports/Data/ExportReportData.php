<?php

namespace App\Domains\Reports\Data;

use Carbon\CarbonInterface;

final readonly class ExportReportData
{
    public function __construct(
        public string $reportType,
        public string $reason,
        public ?CarbonInterface $from = null,
        public ?CarbonInterface $to = null,
    ) {}
}
