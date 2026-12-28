<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $names = [
            'Phones & Tablets', 'Computers & Electronics', 'Fashion',
            'Home & Garden', 'Vehicles', 'Beauty & Health',
            'Baby & Kids', 'Sports & Fitness', 'Books & Education', 'Other',
        ];

        foreach ($names as $name) {
            Category::updateOrCreate(['slug' => Str::slug($name)], ['name' => $name]);
        }
    }
}