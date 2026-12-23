<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::factory()->create([
            'name' => 'Library Owner',
            'phone' => '0911111111',
            'password' => 'OwnerTest123',
            'role' => UserRole::Owner,
        ]);

        foreach (['روايات', 'علوم', 'تاريخ'] as $name) {
            Category::create(['name' => $name]);
        }
    }
}