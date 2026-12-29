<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Department;
use App\Support\CatalogSlug;
use Illuminate\Database\Seeder;

/**
 * Initial categories from KNOWLEDGE_BASE.md section 7.2. No list was supplied
 * for Wine or THC. Run DepartmentSeeder first.
 *
 * Safe to run again: it only adds what is missing and never changes a
 * category that was edited in the portal.
 */
class CategorySeeder extends Seeder
{
    /** @var array<string, array<string, string>> department key => [name => short description] */
    public const CATEGORIES = [
        'beer' => [
            'IPA' => 'Hop-forward India pale ales, from hazy and juicy to crisp and bitter.',
            'Lager' => 'Clean, crisp, easy-drinking lagers.',
            'Ale' => 'Ales of every colour, from pale and amber to brown.',
            'Pilsner' => 'Light, crisp pilsners with a clean finish.',
            'Stout' => 'Dark, roasty stouts and porters.',
            'Wheat' => 'Wheat beers, witbiers and hefeweizens.',
            'Cider' => 'Hard ciders made from apples and other fruit.',
            'Hard Seltzer' => 'Light, fruit-flavoured hard seltzers.',
            'Kegs' => 'Kegs for parties and events.',
        ],
        'extras' => [
            'Mixers' => 'Tonic, ginger beer, cocktail mixers and more.',
            'Soda & Water' => 'Soft drinks, sparkling water and still water.',
            'Juice' => 'Juices for mixing and drinking.',
            'Bitters & Syrups' => 'Bitters, simple syrups and cocktail syrups.',
            'Ice' => 'Bagged ice to keep everything cold.',
            'Cups & Glassware' => 'Party cups and glassware.',
            'Gift Bags' => 'Bottle bags and gift bags.',
        ],
        'spirits' => [
            'Whiskey' => 'Bourbon, Tennessee whiskey, Scotch, rye and more.',
            'Vodka' => 'Plain and flavoured vodkas.',
            'Tequila' => 'Blanco, reposado and añejo tequilas.',
            'Mezcal' => 'Smoky, agave-based mezcals.',
            'Rum' => 'White, gold, dark and spiced rums.',
            'Gin' => 'London dry and contemporary gins.',
            'Brandy' => 'Brandy and cognac.',
            'Liqueur' => 'Cream, fruit, herbal and coffee liqueurs.',
            'Sake' => 'Japanese rice wine.',
        ],
    ];

    public static function slug(string $name): string
    {
        return CatalogSlug::from($name);
    }

    public function run(): void
    {
        foreach (self::CATEGORIES as $departmentKey => $categories) {
            $department = Department::where('department_key', $departmentKey)->first()
                ?? Department::where('department_slug', $departmentKey)->firstOrFail();

            foreach (array_keys($categories) as $index => $name) {
                $slug = self::slug($name);

                if ($department->categories()->whereAny(['category_key', 'category_path'], $slug)->exists()) {
                    continue;
                }

                $department->categories()->create([
                    'category_key' => $slug,
                    'category_slug' => $slug,
                    'category_path' => $slug,
                    'category_name' => $name,
                    'category_short_description' => $categories[$name],
                    'category_sort_order' => ($index + 1) * 10,
                ]);
            }
        }
    }
}
