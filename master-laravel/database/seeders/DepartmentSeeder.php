<?php

namespace Database\Seeders;

use App\Models\Department;
use Illuminate\Database\Seeder;

/**
 * Initial departments from KNOWLEDGE_BASE.md section 7.1.
 *
 * Safe to run again: it only adds what is missing and never changes a
 * department that was edited in the portal.
 */
class DepartmentSeeder extends Seeder
{
    /** @var array<string, array{0: string, 1: string}> key => [name, short description] */
    public const DEPARTMENTS = [
        'wine' => ['Wine', 'Red, white, rosé and sparkling wines for everyday drinking and special occasions.'],
        'spirits' => ['Spirits', 'Whiskey, vodka, tequila, rum, gin, brandy, liqueurs and more.'],
        'beer' => ['Beer', 'Domestic, imported and craft beer, from lagers and IPAs to ciders, hard seltzers and kegs.'],
        'thc' => ['THC', 'Hemp-derived THC beverages and seltzers.'],
        'extras' => ['Extras', 'Mixers, soda, juice, ice, cups and gift bags to round out your order.'],
    ];

    public function run(): void
    {
        foreach (array_keys(self::DEPARTMENTS) as $index => $key) {
            if (Department::where('department_key', $key)->orWhere('department_slug', $key)->exists()) {
                continue;
            }

            [$name, $shortDescription] = self::DEPARTMENTS[$key];

            Department::create([
                'department_key' => $key,
                'department_slug' => $key,
                'department_name' => $name,
                'department_short_description' => $shortDescription,
                'department_sort_order' => ($index + 1) * 10,
            ]);
        }
    }
}
