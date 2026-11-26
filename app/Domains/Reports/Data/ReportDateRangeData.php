<?php

namespace App\Domains\Reports\Data;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final readonly class ReportDateRangeData
{
    public function __construct(
        public ?CarbonInterface $from = null,
        public ?CarbonInterface $to = null,
    ) {}

    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public function applyToQuery(Builder $query, string $column = 'created_at'): Builder
    {
        if ($this->from !== null) {
            $query->where($column, '>=', $this->from->copy()->startOfDay());
        }

        if ($this->to !== null) {
            $query->where($column, '<=', $this->to->copy()->endOfDay());
        }

        return $query;
    }
}
