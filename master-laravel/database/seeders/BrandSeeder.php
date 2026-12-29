<?php

namespace Database\Seeders;

use App\Models\Brand;
use Illuminate\Database\Seeder;

/**
 * Initial brands from KNOWLEDGE_BASE.md section 7.3. The department comments
 * are only for reading: a brand reaches a department through its products.
 *
 * Safe to run again: it only adds what is missing and never changes a brand
 * that was edited in the portal.
 */
class BrandSeeder extends Seeder
{
    /** @var array<string, array{0: string, 1: int|null, 2: string|null, 3: string}> slug => [name, year founded, website, short description] */
    public const BRANDS = [
        // Beer
        'heineken' => ['Heineken', 1864, 'https://www.heineken.com', 'Dutch lager brand, founded by Gerard Adriaan Heineken in Amsterdam in 1864.'],
        'budweiser' => ['Budweiser', 1876, 'https://www.budweiser.com', 'American lager introduced by Adolphus Busch in St. Louis, Missouri, in 1876.'],
        'corona' => ['Corona', 1925, null, 'Mexican lager first brewed by Cervecería Modelo in Mexico City in 1925.'],
        'guinness' => ['Guinness', 1759, 'https://www.guinness.com', 'Irish stout brand, founded by Arthur Guinness at St. James\'s Gate, Dublin, in 1759.'],
        'stella-artois' => ['Stella Artois', 1926, 'https://www.stellaartois.com', 'Belgian pilsner from Leuven, first brewed as a Christmas beer in 1926.'],
        // Wine
        'barefoot' => ['Barefoot', null, 'https://www.barefootwine.com', 'California wine brand owned by E. & J. Gallo Winery.'],
        'yellow-tail' => ['[yellow tail]', 2001, 'https://www.yellowtailwine.com', 'Australian wine brand from Casella Family Brands in Yenda, New South Wales, launched in 2001.'],
        'josh-cellars' => ['Josh Cellars', 2007, 'https://www.joshcellars.com', 'California wine brand founded by Joseph Carr in 2007 and named after his father.'],
        'beringer' => ['Beringer', 1876, 'https://www.beringer.com', 'Napa Valley winery founded by Jacob and Frederick Beringer in St. Helena, California, in 1876.'],
        'robert-mondavi' => ['Robert Mondavi', 1966, null, 'Napa Valley winery founded by Robert Mondavi in Oakville, California, in 1966.'],
        // THC
        'cann' => ['Cann', 2019, 'https://www.drinkcann.com', 'Cannabis-infused social tonic brand, launched in 2019.'],
        'wynk' => ['Wynk', null, null, 'Brand of hemp-derived THC beverages.'],
        'cycling-frog' => ['Cycling Frog', null, null, 'Brand of hemp-derived THC beverages.'],
        'brez' => ['Brez', null, null, 'Brand of hemp-derived cannabinoid beverages.'],
        'uncle-arnies' => ['Uncle Arnie\'s', null, null, 'Brand of cannabis-infused beverages.'],
        // Extras
        'fever-tree' => ['Fever-Tree', 2005, 'https://www.fever-tree.com', 'British premium mixer brand founded by Charles Rolls and Tim Warrillow in 2005.'],
        'schweppes' => ['Schweppes', 1783, null, 'Mixer and soft drink brand, founded by Johann Jacob Schweppe in Geneva in 1783.'],
        'coca-cola' => ['Coca-Cola', 1886, 'https://www.coca-cola.com', 'Soft drink created by John Pemberton in Atlanta, Georgia, in 1886.'],
        'red-bull' => ['Red Bull', 1987, 'https://www.redbull.com', 'Austrian energy drink brand, launched in 1987.'],
        'san-pellegrino' => ['S.Pellegrino', 1899, 'https://www.sanpellegrino.com', 'Italian sparkling mineral water from San Pellegrino Terme, bottled since 1899.'],
        // Spirits
        'johnnie-walker' => ['Johnnie Walker', 1820, 'https://www.johnniewalker.com', 'Scotch whisky brand that traces its roots to John Walker\'s grocery in Kilmarnock, Scotland, in 1820.'],
        'jack-daniels' => ['Jack Daniel\'s', 1866, 'https://www.jackdaniels.com', 'Tennessee whiskey distilled in Lynchburg, Tennessee, since 1866.'],
        'absolut' => ['Absolut', 1979, 'https://www.absolut.com', 'Swedish vodka made in Åhus, launched in 1979.'],
        'bacardi' => ['Bacardi', 1862, 'https://www.bacardi.com', 'Rum brand founded by Facundo Bacardí Massó in Santiago de Cuba in 1862.'],
        'bombay-sapphire' => ['Bombay Sapphire', 1987, 'https://www.bombaysapphire.com', 'London dry gin launched in 1987 and distilled at Laverstoke Mill, England.'],
    ];

    public function run(): void
    {
        foreach (self::BRANDS as $slug => [$name, $since, $website, $shortDescription]) {
            Brand::firstOrCreate(['brand_slug' => $slug], [
                'brand_name' => $name,
                'brand_since' => $since,
                'brand_website' => $website,
                'brand_short_description' => $shortDescription,
            ]);
        }
    }
}
