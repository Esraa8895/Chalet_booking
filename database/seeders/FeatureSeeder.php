<?php

namespace Database\Seeders;

use App\Models\Feature;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class FeatureSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
       $features = ['مسبح', 'Wi-Fi', 'إمكانية اصطحاب الحيوانات الأليفة', 'منطقة للشواء ','تلفزيون مع قنوات فضائية','
شرفة / تراس','مطبخ مجهز','حديقة خاصة','مدفأة ','مكيف هواء', ];

            foreach ($features as $feature) {
                Feature::create(['name' => $feature,'is_approved' => true]);

        }
    }
}
