<?php

namespace App\Domains\Reports\Data;

final readonly class AgentPerformanceRowData
{
    public function __construct(
        public int $agentId,
        public string $agentName,
        public int $assignedCustomers,
        public int $openFollowUps,
        public int $viewingsTotal,
        public int $viewingsCompleted,
        public int $dealsOpen,
        public int $dealsCompleted,
        public string $completedDealsVolume,
        public string $commissionsEarned,
        public string $commissionsPaid,
        public string $commissionsOutstanding,
        public int $targetViewings = 0,
        public int $targetDeals = 0,
        public string $targetSalesVolume = '0.00',
        public ?string $dealsAchievementPercent = null,
        public ?string $volumeAchievementPercent = null,
    ) {}
}
