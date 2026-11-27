<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class BeniSuefLocationsSeeder extends Seeder
{
    public function run(): void
    {
        $governorateId = $this->upsertLocation(
            parentId: null,
            type: 'governorate',
            nameAr: 'بني سويف',
            nameNormalized: 'بني سويف',
            slug: 'beni-suef',
            latitude: 29.0661,
            longitude: 31.0994,
            mapZoom: 11.2,
        );

        $cities = [
            [
                'name_ar' => 'مدينة بني سويف',
                'name_normalized' => 'مدينه بني سويف',
                'slug' => 'beni-suef-city',
                'lat' => 29.0744,
                'lng' => 31.0978,
                'zoom' => 13.6,
                'districts' => [
                    ['name_ar' => 'حي الزهور', 'name_normalized' => 'حي الزهور', 'slug' => 'hay-el-zohour', 'lat' => 29.0798, 'lng' => 31.0842, 'zoom' => 15.2],
                    ['name_ar' => 'حي الرمد', 'name_normalized' => 'حي الرمد', 'slug' => 'hay-el-ramad', 'lat' => 29.0620, 'lng' => 31.0940, 'zoom' => 15.0],
                    ['name_ar' => 'حي الغمراوي', 'name_normalized' => 'حي الغمراوي', 'slug' => 'hay-el-ghamrawy', 'lat' => 29.0668, 'lng' => 31.1035, 'zoom' => 15.0],
                    ['name_ar' => 'الأزهري', 'name_normalized' => 'الازهري', 'slug' => 'el-azhary', 'lat' => 29.0725, 'lng' => 31.0890, 'zoom' => 15.2],
                    ['name_ar' => 'مقبل', 'name_normalized' => 'مقبل', 'slug' => 'moqbel', 'lat' => 29.0762, 'lng' => 31.0968, 'zoom' => 15.4],
                    ['name_ar' => 'طريق السادات', 'name_normalized' => 'طريق السادات', 'slug' => 'sadat-road', 'lat' => 29.0825, 'lng' => 31.0915, 'zoom' => 15.0],
                    ['name_ar' => 'صلاح سالم', 'name_normalized' => 'صلاح سالم', 'slug' => 'salah-salem', 'lat' => 29.0708, 'lng' => 31.0985, 'zoom' => 15.2],
                    ['name_ar' => 'الكورنيش', 'name_normalized' => 'الكورنيش', 'slug' => 'corniche', 'lat' => 29.0785, 'lng' => 31.1065, 'zoom' => 15.4],
                ],
            ],
            [
                'name_ar' => 'بني سويف الجديدة',
                'name_normalized' => 'بني سويف الجديده',
                'slug' => 'new-beni-suef',
                'lat' => 29.0375,
                'lng' => 31.1245,
                'zoom' => 13.8,
                'districts' => [
                    ['name_ar' => 'الحي الأول', 'name_normalized' => 'الحي الاول', 'slug' => 'district-1', 'lat' => 29.0445, 'lng' => 31.1190, 'zoom' => 15.2],
                    ['name_ar' => 'الحي الثاني', 'name_normalized' => 'الحي الثاني', 'slug' => 'district-2', 'lat' => 29.0412, 'lng' => 31.1265, 'zoom' => 15.2],
                    ['name_ar' => 'الحي الثالث', 'name_normalized' => 'الحي الثالث', 'slug' => 'district-3', 'lat' => 29.0365, 'lng' => 31.1210, 'zoom' => 15.2],
                    ['name_ar' => 'الحي الرابع', 'name_normalized' => 'الحي الرابع', 'slug' => 'district-4', 'lat' => 29.0315, 'lng' => 31.1290, 'zoom' => 15.2],
                    ['name_ar' => 'الحي الخامس', 'name_normalized' => 'الحي الخامس', 'slug' => 'district-5', 'lat' => 29.0280, 'lng' => 31.1205, 'zoom' => 15.2],
                    ['name_ar' => 'ابني بيتك', 'name_normalized' => 'ابني بيتك', 'slug' => 'ebny-beitak', 'lat' => 29.0235, 'lng' => 31.1160, 'zoom' => 15.0],
                    ['name_ar' => 'المنطقة الصناعية', 'name_normalized' => 'المنطقه الصناعيه', 'slug' => 'industrial-zone', 'lat' => 29.0185, 'lng' => 31.1410, 'zoom' => 14.5],
                ],
            ],
            [
                'name_ar' => 'الواسطى',
                'name_normalized' => 'الواسطي',
                'slug' => 'al-wasta',
                'lat' => 29.3385,
                'lng' => 31.2055,
                'zoom' => 13.5,
                'districts' => [],
            ],
            [
                'name_ar' => 'ناصر',
                'name_normalized' => 'ناصر',
                'slug' => 'nasser',
                'lat' => 29.1425,
                'lng' => 31.1295,
                'zoom' => 13.8,
                'districts' => [],
            ],
            [
                'name_ar' => 'إهناسيا',
                'name_normalized' => 'اهناسيا',
                'slug' => 'ihnasia',
                'lat' => 29.0865,
                'lng' => 30.9355,
                'zoom' => 13.5,
                'districts' => [],
            ],
            [
                'name_ar' => 'ببا',
                'name_normalized' => 'ببا',
                'slug' => 'biba',
                'lat' => 28.9215,
                'lng' => 30.9850,
                'zoom' => 13.5,
                'districts' => [],
            ],
            [
                'name_ar' => 'سمسطا',
                'name_normalized' => 'سمسطا',
                'slug' => 'somosta',
                'lat' => 28.9185,
                'lng' => 30.8540,
                'zoom' => 13.5,
                'districts' => [],
            ],
            [
                'name_ar' => 'الفشن',
                'name_normalized' => 'الفشن',
                'slug' => 'al-fashn',
                'lat' => 28.8220,
                'lng' => 30.9010,
                'zoom' => 13.5,
                'districts' => [],
            ],
        ];

        foreach ($cities as $city) {
            $cityId = $this->upsertLocation(
                parentId: $governorateId,
                type: 'city',
                nameAr: $city['name_ar'],
                nameNormalized: $city['name_normalized'],
                slug: $city['slug'],
                latitude: $city['lat'],
                longitude: $city['lng'],
                mapZoom: $city['zoom'],
            );

            foreach ($city['districts'] as $district) {
                $this->upsertLocation(
                    parentId: $cityId,
                    type: 'district',
                    nameAr: $district['name_ar'],
                    nameNormalized: $district['name_normalized'],
                    slug: $district['slug'],
                    latitude: $district['lat'],
                    longitude: $district['lng'],
                    mapZoom: $district['zoom'],
                );
            }
        }
    }

    private function upsertLocation(
        ?int $parentId,
        string $type,
        string $nameAr,
        string $nameNormalized,
        string $slug,
        float $latitude,
        float $longitude,
        float $mapZoom,
    ): int {
        $now = now();

        $existingQuery = DB::table('locations')->where('slug', $slug);
        if ($parentId === null) {
            $existingQuery->whereNull('parent_id');
        } else {
            $existingQuery->where('parent_id', $parentId);
        }

        $existingId = $existingQuery->value('id');
        if ($existingId !== null) {
            DB::table('locations')
                ->where('id', $existingId)
                ->update([
                    'type' => $type,
                    'name_ar' => $nameAr,
                    'name_normalized' => $nameNormalized,
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                    'map_zoom' => $mapZoom,
                    'is_active' => true,
                    'updated_at' => $now,
                ]);

            return (int) $existingId;
        }

        return (int) DB::table('locations')->insertGetId([
            'parent_id' => $parentId,
            'type' => $type,
            'name_ar' => $nameAr,
            'name_normalized' => $nameNormalized,
            'slug' => $slug,
            'latitude' => $latitude,
            'longitude' => $longitude,
            'map_zoom' => $mapZoom,
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }
}
