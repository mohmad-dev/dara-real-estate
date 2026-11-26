<?php

namespace App\Domains\Properties\Queries;

use App\Domains\Properties\Data\DuplicatePropertyCandidateData;
use App\Domains\Properties\Models\Property;

final class DuplicatePropertyDetector
{
    /**
     * @return list<DuplicatePropertyCandidateData>
     */
    public function execute(Property $property, int $limit = 5): array
    {
        if (! $property->exists) {
            return [];
        }

        /** @var numeric-string $area */
        $area = is_numeric($property->area_sqm) ? (string) $property->area_sqm : '0.00';
        if (bccomp($area, '0.00', 2) <= 0) {
            return [];
        }

        $minArea = bcmul($area, '0.90', 2);
        $maxArea = bcmul($area, '1.10', 2);

        $query = Property::query()
            ->whereKeyNot($property->getKey())
            ->where('location_id', $property->location_id)
            ->where('category', $property->category->value)
            ->whereBetween('area_sqm', [$minArea, $maxArea]);

        $normalizedAddress = trim((string) ($property->address_normalized ?? ''));
        if ($normalizedAddress !== '') {
            $query->selectRaw(
                "properties.*, similarity(COALESCE(address_normalized, ''), ?) as address_similarity",
                [$normalizedAddress],
            );
        }

        $candidates = $query->limit(25)->get();
        $results = [];

        foreach ($candidates as $candidate) {
            $similarityAttr = $candidate->getAttribute('address_similarity');
            $similarity = is_numeric($similarityAttr) ? round((float) $similarityAttr, 2) : 0.0;

            $score = 50;
            $reasons = ['location_category_area'];

            if ($similarity >= 0.35) {
                $score += 25;
                $reasons[] = 'address_similarity';
            }

            if ($property->owner_id !== null && $candidate->owner_id === $property->owner_id) {
                $score += 15;
                $reasons[] = 'same_owner';
            }

            if (
                ($property->rooms_count !== null && $candidate->rooms_count === $property->rooms_count)
                || ($property->floor_number !== null && $candidate->floor_number === $property->floor_number)
            ) {
                $score += 10;
                $reasons[] = 'specs_match';
            }

            $results[] = new DuplicatePropertyCandidateData(
                propertyId: (int) $candidate->getKey(),
                code: $candidate->code,
                titleAr: $candidate->title_ar,
                areaSqm: (string) $candidate->area_sqm,
                categoryLabel: $candidate->category->label(),
                reviewStatusLabel: $candidate->review_status->label(),
                availabilityStatusLabel: $candidate->availability_status->label(),
                addressSimilarity: $similarity,
                confidenceScore: min(100, $score),
                reasons: $reasons,
            );
        }

        usort(
            $results,
            static fn (DuplicatePropertyCandidateData $a, DuplicatePropertyCandidateData $b): int => $b->confidenceScore <=> $a->confidenceScore,
        );

        return array_slice($results, 0, max(1, $limit));
    }
}
