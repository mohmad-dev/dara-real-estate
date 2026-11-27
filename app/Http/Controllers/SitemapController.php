<?php

namespace App\Http\Controllers;

use App\Domains\Properties\Models\Listing;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $buildXml = static function (): string {
            $urls = [];

            $staticRoutes = [
                ['route' => 'public.home', 'priority' => '1.0', 'changefreq' => 'daily'],
                ['route' => 'public.sale', 'priority' => '0.9', 'changefreq' => 'daily'],
                ['route' => 'public.installment', 'priority' => '0.9', 'changefreq' => 'daily'],
                ['route' => 'public.rent', 'priority' => '0.9', 'changefreq' => 'daily'],
                ['route' => 'public.map', 'priority' => '0.9', 'changefreq' => 'daily'],
                ['route' => 'owners.submit', 'priority' => '0.7', 'changefreq' => 'monthly'],
                ['route' => 'public.contact', 'priority' => '0.7', 'changefreq' => 'monthly'],
                ['route' => 'public.privacy', 'priority' => '0.3', 'changefreq' => 'yearly'],
                ['route' => 'public.terms', 'priority' => '0.3', 'changefreq' => 'yearly'],
            ];

            foreach ($staticRoutes as $item) {
                $urls[] = [
                    'loc' => route($item['route']),
                    'lastmod' => now()->toAtomString(),
                    'changefreq' => $item['changefreq'],
                    'priority' => $item['priority'],
                ];
            }

            $listings = Listing::query()
                ->publiclyVisible()
                ->with('property:id,code,slug')
                ->latest('published_at')
                ->get(['id', 'property_id', 'offer_type', 'published_at', 'updated_at']);

            foreach ($listings as $listing) {
                if ($listing->property === null) {
                    continue;
                }

                $lastmod = $listing->updated_at ?? $listing->published_at ?? now();

                $urls[] = [
                    'loc' => route('public.listing.show', [
                        'offerType' => $listing->offer_type->value,
                        'code' => $listing->property->code,
                        'slug' => $listing->property->slug,
                    ]),
                    'lastmod' => $lastmod->toAtomString(),
                    'changefreq' => 'daily',
                    'priority' => '0.8',
                ];
            }

            $lines = [
                '<?xml version="1.0" encoding="UTF-8"?>',
                '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">',
            ];

            foreach ($urls as $url) {
                $loc = htmlspecialchars($url['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
                $lastmod = htmlspecialchars($url['lastmod'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
                $lines[] = '  <url>';
                $lines[] = "    <loc>{$loc}</loc>";
                $lines[] = "    <lastmod>{$lastmod}</lastmod>";
                $lines[] = "    <changefreq>{$url['changefreq']}</changefreq>";
                $lines[] = "    <priority>{$url['priority']}</priority>";
                $lines[] = '  </url>';
            }

            $lines[] = '</urlset>';

            return implode("\n", $lines);
        };

        $xml = app()->runningUnitTests()
            ? $buildXml()
            : Cache::remember('public:sitemap:xml:v1', 900, $buildXml);

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }
}
