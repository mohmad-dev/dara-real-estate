<?php

namespace App\Domains\Properties\Actions;

use App\Domains\Properties\Data\MatchedListingData;
use App\Domains\Properties\Data\MatchListingsData;
use App\Domains\Properties\Enums\OfferType;
use App\Domains\Properties\Models\Listing;

final class MatchListingsAction
{
    /**
     * @return list<MatchedListingData>
     */
    public function execute(MatchListingsData $data): array
    {
        $listings = Listing::query()
            ->publiclyVisible()
            ->with(['property.location', 'property.media', 'activeInstallmentPlans'])
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->get();

        $scored = [];

        foreach ($listings as $listing) {
            $score = 0;
            $reasons = [];
            $property = $listing->property;
            $price = (float) $listing->asking_price;

            if ($data->goal === 'rent') {
                if ($listing->offer_type === OfferType::Rent) {
                    $score += 40;
                    $reasons[] = __('public.matcher.reasons.rent_match');
                }
            } elseif ($data->goal === 'installment') {
                if ($listing->offer_type === OfferType::Sale && $listing->accepts_installments) {
                    $score += 40;
                    $reasons[] = __('public.matcher.reasons.installment_match');
                } elseif ($listing->offer_type === OfferType::Sale) {
                    $score += 18;
                    $reasons[] = __('public.matcher.reasons.sale_match');
                }
            } else {
                if ($listing->offer_type === OfferType::Sale) {
                    $score += 40;
                    $reasons[] = __('public.matcher.reasons.sale_match');
                }
            }

            if ($data->maxBudget !== null && $data->maxBudget > 0) {
                if ($price <= $data->maxBudget) {
                    $score += 35;
                    $reasons[] = __('public.matcher.reasons.within_budget');
                } elseif ($price <= ($data->maxBudget * 1.2)) {
                    $score += 20;
                    $reasons[] = __('public.matcher.reasons.near_budget');
                } elseif ($price <= ($data->maxBudget * 1.4)) {
                    $score += 8;
                }
            } else {
                $score += 25;
            }

            if ($data->locationId !== null) {
                if ((int) $property->location_id === $data->locationId) {
                    $score += 25;
                    $reasons[] = __('public.matcher.reasons.exact_district');
                } else {
                    $score += 8;
                    $reasons[] = __('public.matcher.reasons.nearby_district', [
                        'district' => $property->location->name_ar,
                    ]);
                }
            } else {
                $score += 20;
            }

            if ($property->last_verified_at !== null && count($reasons) < 3) {
                $reasons[] = __('public.matcher.reasons.verified_24h');
            }

            $scored[] = [
                'score' => $score,
                'published_at' => $listing->published_at?->getTimestamp() ?? 0,
                'item' => new MatchedListingData(
                    listing: $listing,
                    matchPercent: min(99, max(58, $score)),
                    isExact: $score >= 85,
                    reasons: array_slice($reasons, 0, 3),
                ),
            ];
        }

        usort($scored, static function (array $a, array $b): int {
            if ($a['score'] !== $b['score']) {
                return $b['score'] <=> $a['score'];
            }

            return $b['published_at'] <=> $a['published_at'];
        });

        $limit = max(1, min(6, $data->limit));

        return array_map(
            static fn (array $row): MatchedListingData => $row['item'],
            array_slice($scored, 0, $limit),
        );
    }

    /**
     * @param  list<MatchedListingData>  $matches
     */
    public static function buildWhatsappUrl(array $matches): string
    {
        $codes = array_map(
            static fn (MatchedListingData $item): string => $item->listing->property->code.' ('.$item->listing->property->title_ar.')',
            $matches,
        );

        $message = __('public.matcher.whatsapp_summary_prefill', [
            'items' => implode('، ', $codes),
        ]);

        $waNumber = preg_replace('/\D+/', '', (string) config('brokerage.whatsapp_number', '201000000000'));

        return 'https://wa.me/'.$waNumber.'?text='.rawurlencode($message);
    }
}
