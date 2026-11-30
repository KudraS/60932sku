<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Ingredient;
use Illuminate\Database\Seeder;

class Lab6DataSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['Салаты', 'Закуски', 'Десерты', 'Напитки'] as $name) {
            Category::firstOrCreate(['name' => $name]);
        }

        foreach ([
            ['name' => 'Лук', 'unit' => 'г'],
            ['name' => 'Помидоры', 'unit' => 'г'],
            ['name' => 'Сыр', 'unit' => 'г'],
            ['name' => 'Яйцо', 'unit' => 'шт.'],
            ['name' => 'Мука', 'unit' => 'г'],
        ] as $ingredient) {
            Ingredient::firstOrCreate(['name' => $ingredient['name']], $ingredient);
        }
    }
}
