<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\ItemStatus;

class ItemStatusSeeder extends Seeder
{
    public function run(): void
    {
        $statuses = [
            ['name' => 'Good', 'description' => 'Item in good condition', 'color' => '#28a745'],
            ['name' => 'Poor', 'description' => 'Item in poor condition', 'color' => '#ffc107'],
            ['name' => 'Damaged', 'description' => 'Item is damaged', 'color' => '#dc3545'],
            ['name' => 'Broken', 'description' => 'Item is broken', 'color' => '#dc3545'],
            ['name' => 'Under Repair', 'description' => 'Item is being repaired', 'color' => '#17a2b8'],
            ['name' => 'Quarantine', 'description' => 'Item under quarantine', 'color' => '#6c757d'],
            ['name' => 'Disposed', 'description' => 'Item has been disposed', 'color' => '#343a40'],
        ];

        foreach ($statuses as $status) {
            ItemStatus::updateOrCreate(['name' => $status['name']], $status);
        }
    }
}
