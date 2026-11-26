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
        );

        $cities = [
            [
                'name_ar' => 'مدينة بني سويف',
                'name_normalized' => 'مدينه بني سويف',
                'slug' => 'beni-suef-city',
                'districts' => [
                    ['name_ar' => 'حي الزهور', 'name_normalized' => 'حي الزهور', 'slug' => 'hay-el-zohour'],
                    ['name_ar' => 'حي الرمد', 'name_normalized' => 'حي الرمد', 'slug' => 'hay-el-ramad'],
                    ['name_ar' => 'حي الغمراوي', 'name_normalized' => 'حي الغمراوي', 'slug' => 'hay-el-ghamrawy'],
                    ['name_ar' => 'الأزهري', 'name_normalized' => 'الازهري', 'slug' => 'el-azhary'],
                    ['name_ar' => 'مقبل', 'name_normalized' => 'مقبل', 'slug' => 'moqbel'],
                    ['name_ar' => 'طريق السادات', 'name_normalized' => 'طريق السادات', 'slug' => 'sadat-road'],
                    ['name_ar' => 'صلاح سالم', 'name_normalized' => 'صلاح سالم', 'slug' => 'salah-salem'],
                    ['name_ar' => 'الكورنيش', 'name_normalized' => 'الكورنيش', 'slug' => 'corniche'],
                ],
            ],
            [
                'name_ar' => 'بني سويف الجديدة',
                'name_normalized' => 'بني سويف الجديده',
                'slug' => 'new-beni-suef',
                'districts' => [
                    ['name_ar' => 'الحي الأول', 'name_normalized' => 'الحي الاول', 'slug' => 'district-1'],
                    ['name_ar' => 'الحي الثاني', 'name_normalized' => 'الحي الثاني', 'slug' => 'district-2'],
                    ['name_ar' => 'الحي الثالث', 'name_normalized' => 'الحي الثالث', 'slug' => 'district-3'],
                    ['name_ar' => 'الحي الرابع', 'name_normalized' => 'الحي الرابع', 'slug' => 'district-4'],
                    ['name_ar' => 'الحي الخامس', 'name_normalized' => 'الحي الخامس', 'slug' => 'district-5'],
                    ['name_ar' => 'ابني بيتك', 'name_normalized' => 'ابني بيتك', 'slug' => 'ebny-beitak'],
                    ['name_ar' => 'المنطقة الصناعية', 'name_normalized' => 'المنطقه الصناعيه', 'slug' => 'industrial-zone'],
                ],
            ],
            [
                'name_ar' => 'الواسطى',
                'name_normalized' => 'الواسطي',
                'slug' => 'al-wasta',
                'districts' => [],
            ],
            [
                'name_ar' => 'ناصر',
                'name_normalized' => 'ناصر',
                'slug' => 'nasser',
                'districts' => [],
            ],
            [
                'name_ar' => 'إهناسيا',
                'name_normalized' => 'اهناسيا',
                'slug' => 'ihnasia',
                'districts' => [],
            ],
            [
                'name_ar' => 'ببا',
                'name_normalized' => 'ببا',
                'slug' => 'biba',
                'districts' => [],
            ],
            [
                'name_ar' => 'سمسطا',
                'name_normalized' => 'سمسطا',
                'slug' => 'somosta',
                'districts' => [],
            ],
            [
                'name_ar' => 'الفشن',
                'name_normalized' => 'الفشن',
                'slug' => 'al-fashn',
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
            );

            foreach ($city['districts'] as $district) {
                $this->upsertLocation(
                    parentId: $cityId,
                    type: 'district',
                    nameAr: $district['name_ar'],
                    nameNormalized: $district['name_normalized'],
                    slug: $district['slug'],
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
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }
}
