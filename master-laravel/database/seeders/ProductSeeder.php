<?php

namespace Database\Seeders;

use App\Enums\BarcodeKind;
use App\Enums\ProductStatus;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Department;
use App\Models\ProductBarcode;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use App\Services\Catalog\GtinNormalizer;
use App\Support\CatalogSlug;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Sample catalog: 6 products in each category, and 6 each in Wine and THC, which
 * have no categories. The third and sixth product of a group have a second size.
 *
 * Based on the ProductSeeder.php supplied by the owner, fitted to the tables in
 * KNOWLEDGE_BASE.md. Not used from it: store prices and stock, SEO fields and image
 * paths, which have no place in this schema.
 *
 * Everything is marked as test data:
 *  - slugs start with "test-" and descriptions with "[Test data]";
 *  - barcodes start with "20", a GS1 range that is never given to a real product.
 *
 * Real product names are only used for the seeded brands, and nothing such as the
 * ABV of a real product is guessed. The other products are named "Sample ...".
 *
 * Run it with "php artisan db:seed --class=ProductSeeder". It is not part of
 * DatabaseSeeder, because sample products are published and so reach client websites.
 *
 * Safe to run again: it only adds products that are missing and never changes one
 * that was edited in the portal.
 */
class ProductSeeder extends Seeder
{
    public const NOTE = '[Test data]';

    /** Value of product_barcode_source, to recognize sample barcodes. */
    public const SOURCE = 'seeder';

    /** Positions in each group, from 1, that get a second size. */
    public const VARIANT_POSITIONS = [3, 6];

    /**
     * Real products of the seeded brands. They come first in their group.
     * The product names of the THC brands are not verified, so these are test names.
     *
     * @var array<string, array<string, array{brand: string, subtype?: string, varietal?: string}>> group => [product name => details]
     */
    public const BRANDED = [
        'lager' => [
            'Heineken Lager' => ['brand' => 'heineken'],
            'Budweiser' => ['brand' => 'budweiser'],
            'Corona Extra' => ['brand' => 'corona'],
        ],
        'pilsner' => ['Stella Artois' => ['brand' => 'stella-artois']],
        'stout' => ['Guinness Draught' => ['brand' => 'guinness']],
        'mixers' => [
            'Fever-Tree Premium Indian Tonic Water' => ['brand' => 'fever-tree'],
            'Schweppes Tonic Water' => ['brand' => 'schweppes'],
        ],
        'soda-and-water' => [
            'Coca-Cola' => ['brand' => 'coca-cola'],
            'Red Bull Energy Drink' => ['brand' => 'red-bull'],
            'S.Pellegrino Sparkling Natural Mineral Water' => ['brand' => 'san-pellegrino'],
        ],
        'whiskey' => [
            'Johnnie Walker Black Label' => ['brand' => 'johnnie-walker'],
            'Jack Daniel\'s Old No. 7' => ['brand' => 'jack-daniels'],
        ],
        'vodka' => ['Absolut Vodka' => ['brand' => 'absolut']],
        'rum' => ['Bacardi Superior' => ['brand' => 'bacardi']],
        'gin' => ['Bombay Sapphire' => ['brand' => 'bombay-sapphire']],
        'wine' => [
            'Barefoot Cabernet Sauvignon' => ['brand' => 'barefoot', 'subtype' => 'Red', 'varietal' => 'Cabernet Sauvignon'],
            '[yellow tail] Shiraz' => ['brand' => 'yellow-tail', 'subtype' => 'Red', 'varietal' => 'Shiraz'],
            'Josh Cellars Cabernet Sauvignon' => ['brand' => 'josh-cellars', 'subtype' => 'Red', 'varietal' => 'Cabernet Sauvignon'],
            'Beringer White Zinfandel' => ['brand' => 'beringer', 'subtype' => 'Rosé', 'varietal' => 'Zinfandel'],
            'Robert Mondavi Private Selection Cabernet Sauvignon' => ['brand' => 'robert-mondavi', 'subtype' => 'Red', 'varietal' => 'Cabernet Sauvignon'],
        ],
        'thc' => [
            'Cann THC Beverage (Test Listing)' => ['brand' => 'cann'],
            'Wynk THC Beverage (Test Listing)' => ['brand' => 'wynk'],
            'Cycling Frog THC Beverage (Test Listing)' => ['brand' => 'cycling-frog'],
            'Brez THC Beverage (Test Listing)' => ['brand' => 'brez'],
            'Uncle Arnie\'s THC Beverage (Test Listing)' => ['brand' => 'uncle-arnies'],
        ],
    ];

    /**
     * Made-up products that fill each group up to 6. "Sample" is put before the name.
     * Keys are product_item columns without their prefix; "flavor" becomes extra details.
     *
     * @var array<string, array<string, array<string, mixed>>> group => [product name => details]
     */
    public const SAMPLES = [
        'ipa' => [
            'West Coast IPA' => ['abv' => 6.8, 'ibu' => 65, 'flavor' => ['Pine', 'Grapefruit']],
            'Hazy IPA' => ['abv' => 6.5, 'ibu' => 40, 'flavor' => ['Mango', 'Orange']],
            'Session IPA' => ['abv' => 4.5, 'ibu' => 40, 'flavor' => ['Citrus']],
            'Double IPA' => ['abv' => 8.2, 'ibu' => 80, 'flavor' => ['Pine', 'Caramel']],
            'Black IPA' => ['abv' => 6.7, 'ibu' => 65, 'flavor' => ['Roasted malt', 'Pine']],
            'Tropical IPA' => ['abv' => 6.2, 'ibu' => 45, 'flavor' => ['Pineapple', 'Passion fruit']],
        ],
        'lager' => [
            'Amber Lager' => ['abv' => 5.2, 'ibu' => 24, 'flavor' => ['Toasted malt', 'Caramel']],
            'Dark Lager' => ['abv' => 5.0, 'ibu' => 22, 'flavor' => ['Dark bread', 'Cocoa']],
            'Light Lager' => ['abv' => 4.2, 'ibu' => 10, 'flavor' => ['Grain']],
        ],
        'ale' => [
            'American Pale Ale' => ['abv' => 5.4, 'ibu' => 38, 'flavor' => ['Citrus', 'Pine']],
            'Amber Ale' => ['abv' => 5.6, 'ibu' => 30, 'flavor' => ['Caramel', 'Toast']],
            'Brown Ale' => ['abv' => 5.2, 'ibu' => 25, 'flavor' => ['Hazelnut', 'Cocoa']],
            'Blonde Ale' => ['abv' => 4.8, 'ibu' => 18, 'flavor' => ['Honey']],
            'Red Ale' => ['abv' => 5.0, 'ibu' => 24, 'flavor' => ['Toffee', 'Biscuit']],
            'Cream Ale' => ['abv' => 4.9, 'ibu' => 15, 'flavor' => ['Sweet corn']],
        ],
        'pilsner' => [
            'German Pilsner' => ['abv' => 4.9, 'ibu' => 32, 'flavor' => ['Floral', 'Cracker']],
            'Czech Pilsner' => ['abv' => 4.6, 'ibu' => 38, 'flavor' => ['Bread', 'Herbal']],
            'Italian Pilsner' => ['abv' => 5.0, 'ibu' => 30, 'flavor' => ['Floral', 'Lemon']],
            'Dry-Hopped Pilsner' => ['abv' => 5.2, 'ibu' => 35, 'flavor' => ['Citrus', 'Grass']],
            'American Pilsner' => ['abv' => 4.7, 'ibu' => 20, 'flavor' => ['Grain', 'Honey']],
        ],
        'stout' => [
            'Oatmeal Stout' => ['abv' => 5.6, 'ibu' => 30, 'flavor' => ['Coffee', 'Oats']],
            'Milk Stout' => ['abv' => 5.8, 'ibu' => 25, 'flavor' => ['Milk chocolate', 'Cream']],
            'Imperial Stout' => ['abv' => 9.5, 'ibu' => 60, 'flavor' => ['Dark chocolate', 'Molasses']],
            'Coffee Stout' => ['abv' => 6.0, 'ibu' => 35, 'flavor' => ['Espresso']],
            'Robust Porter' => ['abv' => 6.2, 'ibu' => 35, 'flavor' => ['Cocoa', 'Toffee']],
        ],
        'wheat' => [
            'Hefeweizen' => ['abv' => 5.2, 'ibu' => 12, 'flavor' => ['Banana', 'Clove']],
            'Belgian-Style Witbier' => ['abv' => 4.9, 'ibu' => 14, 'flavor' => ['Orange peel', 'Coriander']],
            'American Wheat' => ['abv' => 4.8, 'ibu' => 20, 'flavor' => ['Lemon']],
            'Dunkelweizen' => ['abv' => 5.3, 'ibu' => 15, 'flavor' => ['Banana', 'Caramel']],
            'Raspberry Wheat' => ['abv' => 4.7, 'ibu' => 12, 'flavor' => ['Raspberry']],
            'Weizenbock' => ['abv' => 7.5, 'ibu' => 22, 'flavor' => ['Dried fruit', 'Clove']],
        ],
        'cider' => [
            'Dry Apple Cider' => ['abv' => 6.5, 'flavor' => ['Green apple']],
            'Semi-Sweet Apple Cider' => ['abv' => 5.0, 'flavor' => ['Red apple', 'Honey']],
            'Pear Cider' => ['abv' => 5.0, 'flavor' => ['Pear']],
            'Cherry Cider' => ['abv' => 5.5, 'flavor' => ['Cherry', 'Apple']],
            'Hopped Cider' => ['abv' => 6.2, 'flavor' => ['Apple', 'Citrus']],
            'Rosé Cider' => ['abv' => 5.5, 'flavor' => ['Strawberry', 'Apple']],
        ],
        'hard-seltzer' => [
            'Black Cherry Hard Seltzer' => ['abv' => 5.0, 'flavor' => ['Black cherry']],
            'Mango Hard Seltzer' => ['abv' => 5.0, 'flavor' => ['Mango']],
            'Lime Hard Seltzer' => ['abv' => 5.0, 'flavor' => ['Lime']],
            'Grapefruit Hard Seltzer' => ['abv' => 4.5, 'flavor' => ['Grapefruit']],
            'Raspberry Hard Seltzer' => ['abv' => 5.0, 'flavor' => ['Raspberry']],
            'Watermelon Hard Seltzer' => ['abv' => 4.5, 'flavor' => ['Watermelon']],
        ],
        'kegs' => [
            'Lager Keg' => ['abv' => 4.8, 'ibu' => 15, 'style' => 'Lager', 'flavor' => ['Grain']],
            'Pale Ale Keg' => ['abv' => 5.4, 'ibu' => 38, 'style' => 'Pale Ale', 'flavor' => ['Citrus']],
            'IPA Keg' => ['abv' => 6.5, 'ibu' => 60, 'style' => 'IPA', 'flavor' => ['Pine', 'Grapefruit']],
            'Pilsner Keg' => ['abv' => 4.9, 'ibu' => 30, 'style' => 'Pilsner', 'flavor' => ['Floral']],
            'Amber Ale Keg' => ['abv' => 5.5, 'ibu' => 28, 'style' => 'Amber Ale', 'flavor' => ['Caramel']],
            'Light Lager Keg' => ['abv' => 4.2, 'ibu' => 10, 'style' => 'Light Lager', 'flavor' => ['Grain']],
        ],
        'mixers' => [
            'Ginger Beer' => ['flavor' => ['Ginger']],
            'Club Soda' => [],
            'Ginger Ale' => ['flavor' => ['Ginger']],
            'Margarita Mix' => ['flavor' => ['Lime', 'Orange']],
        ],
        'soda-and-water' => [
            'Lemon-Lime Soda' => ['flavor' => ['Lemon', 'Lime']],
            'Root Beer' => ['flavor' => ['Vanilla', 'Sassafras']],
            'Sparkling Water' => [],
        ],
        'juice' => [
            'Orange Juice' => ['flavor' => ['Orange']],
            'Cranberry Juice' => ['flavor' => ['Cranberry']],
            'Pineapple Juice' => ['flavor' => ['Pineapple']],
            'Grapefruit Juice' => ['flavor' => ['Grapefruit']],
            'Lime Juice' => ['flavor' => ['Lime']],
            'Tomato Juice' => ['flavor' => ['Tomato']],
        ],
        'bitters-and-syrups' => [
            'Aromatic Bitters' => ['abv' => 44.0, 'flavor' => ['Clove', 'Cinnamon']],
            'Orange Bitters' => ['abv' => 28.0, 'flavor' => ['Orange peel']],
            'Simple Syrup' => ['flavor' => ['Cane sugar']],
            'Grenadine' => ['flavor' => ['Pomegranate']],
            'Honey Syrup' => ['flavor' => ['Honey']],
            'Agave Syrup' => ['flavor' => ['Agave']],
        ],
        'ice' => [
            'Cubed Ice' => [],
            'Crushed Ice' => [],
            'Party Ice' => [],
            'Large Cube Ice' => [],
            'Nugget Ice' => [],
            'Block Ice' => [],
        ],
        'cups-and-glassware' => [
            'Red Party Cups' => ['container' => 'pack'],
            'Clear Plastic Cups' => ['container' => 'pack'],
            'Plastic Wine Cups' => ['container' => 'pack'],
            'Plastic Shot Cups' => ['container' => 'pack'],
            'Pint Glasses' => ['container' => 'box'],
            'Rocks Glasses' => ['container' => 'box'],
        ],
        'gift-bags' => [
            'Kraft Bottle Bag' => [],
            'Velvet Bottle Bag' => [],
            'Holiday Bottle Bag' => [],
            'Birthday Bottle Bag' => [],
            'Burlap Bottle Bag' => [],
            'Metallic Bottle Bag' => [],
        ],
        'whiskey' => [
            'Kentucky Straight Bourbon' => ['abv' => 45.0, 'style' => 'Bourbon', 'state' => 'Kentucky', 'flavor' => ['Vanilla', 'Oak']],
            'Straight Rye Whiskey' => ['abv' => 46.0, 'style' => 'Rye', 'flavor' => ['Black pepper', 'Caramel']],
            'Irish Whiskey' => ['abv' => 40.0, 'style' => 'Irish Whiskey', 'country' => 'IE', 'flavor' => ['Honey', 'Green apple']],
            'Single Malt Scotch 12 Year' => ['abv' => 43.0, 'style' => 'Scotch', 'country' => 'GB', 'region' => 'Speyside', 'age_years' => 12, 'flavor' => ['Dried fruit', 'Oak']],
        ],
        'vodka' => [
            'Wheat Vodka' => ['abv' => 40.0, 'style' => 'Plain'],
            'Potato Vodka' => ['abv' => 40.0, 'style' => 'Plain'],
            'Citrus Vodka' => ['abv' => 35.0, 'style' => 'Flavored', 'flavor' => ['Lemon', 'Lime']],
            'Vanilla Vodka' => ['abv' => 35.0, 'style' => 'Flavored', 'flavor' => ['Vanilla']],
            'Raspberry Vodka' => ['abv' => 35.0, 'style' => 'Flavored', 'flavor' => ['Raspberry']],
        ],
        'tequila' => [
            'Blanco Tequila' => ['abv' => 40.0, 'style' => 'Blanco', 'flavor' => ['Agave', 'Citrus']],
            'Reposado Tequila' => ['abv' => 40.0, 'style' => 'Reposado', 'flavor' => ['Agave', 'Vanilla']],
            'Añejo Tequila' => ['abv' => 40.0, 'style' => 'Añejo', 'age_years' => 1, 'flavor' => ['Oak', 'Caramel']],
            'Extra Añejo Tequila' => ['abv' => 40.0, 'style' => 'Extra Añejo', 'age_years' => 3, 'flavor' => ['Oak', 'Dried fruit']],
            'Cristalino Tequila' => ['abv' => 40.0, 'style' => 'Cristalino', 'flavor' => ['Vanilla', 'Agave']],
            'High-Proof Blanco Tequila' => ['abv' => 50.0, 'style' => 'Blanco', 'flavor' => ['Agave', 'Black pepper']],
        ],
        'mezcal' => [
            'Espadín Mezcal Joven' => ['abv' => 42.0, 'style' => 'Joven', 'flavor' => ['Smoke', 'Citrus']],
            'Espadín Mezcal Reposado' => ['abv' => 40.0, 'style' => 'Reposado', 'flavor' => ['Smoke', 'Vanilla']],
            'Espadín Mezcal Añejo' => ['abv' => 40.0, 'style' => 'Añejo', 'age_years' => 1, 'flavor' => ['Smoke', 'Oak']],
            'Tobalá Mezcal' => ['abv' => 46.0, 'style' => 'Joven', 'flavor' => ['Smoke', 'Tropical fruit']],
            'Cuishe Mezcal' => ['abv' => 47.0, 'style' => 'Joven', 'flavor' => ['Smoke', 'Herbs']],
            'Ensamble Mezcal' => ['abv' => 45.0, 'style' => 'Joven', 'flavor' => ['Smoke', 'Roasted agave']],
        ],
        'rum' => [
            'Gold Rum' => ['abv' => 40.0, 'style' => 'Gold', 'flavor' => ['Caramel', 'Vanilla']],
            'Dark Rum' => ['abv' => 40.0, 'style' => 'Dark', 'flavor' => ['Molasses', 'Oak']],
            'Spiced Rum' => ['abv' => 35.0, 'style' => 'Spiced', 'flavor' => ['Cinnamon', 'Vanilla']],
            'Coconut Rum' => ['abv' => 21.0, 'style' => 'Flavored', 'flavor' => ['Coconut']],
            'Overproof Rum' => ['abv' => 63.0, 'style' => 'Overproof', 'flavor' => ['Banana', 'Molasses']],
        ],
        'gin' => [
            'London Dry Gin' => ['abv' => 43.0, 'style' => 'London Dry', 'flavor' => ['Juniper', 'Lemon peel']],
            'Contemporary Gin' => ['abv' => 42.0, 'style' => 'Contemporary', 'flavor' => ['Cucumber', 'Floral']],
            'Navy Strength Gin' => ['abv' => 57.0, 'style' => 'Navy Strength', 'flavor' => ['Juniper', 'Black pepper']],
            'Old Tom Gin' => ['abv' => 40.0, 'style' => 'Old Tom', 'flavor' => ['Juniper', 'Licorice']],
            'Pink Gin' => ['abv' => 38.0, 'style' => 'Flavored', 'flavor' => ['Strawberry', 'Juniper']],
        ],
        'brandy' => [
            'California Brandy' => ['abv' => 40.0, 'style' => 'Brandy', 'state' => 'California', 'flavor' => ['Dried fruit', 'Vanilla']],
            'VS Cognac' => ['abv' => 40.0, 'style' => 'Cognac', 'country' => 'FR', 'region' => 'Cognac', 'age_years' => 2, 'flavor' => ['Pear', 'Oak']],
            'VSOP Cognac' => ['abv' => 40.0, 'style' => 'Cognac', 'country' => 'FR', 'region' => 'Cognac', 'age_years' => 4, 'flavor' => ['Apricot', 'Oak']],
            'XO Cognac' => ['abv' => 40.0, 'style' => 'Cognac', 'country' => 'FR', 'region' => 'Cognac', 'age_years' => 10, 'flavor' => ['Dried fig', 'Leather']],
            'Apple Brandy' => ['abv' => 40.0, 'style' => 'Apple Brandy', 'flavor' => ['Baked apple', 'Cinnamon']],
            'Peach Brandy' => ['abv' => 35.0, 'style' => 'Flavored', 'flavor' => ['Peach']],
        ],
        'liqueur' => [
            'Irish Cream Liqueur' => ['abv' => 17.0, 'style' => 'Cream', 'country' => 'IE', 'flavor' => ['Cream', 'Chocolate']],
            'Coffee Liqueur' => ['abv' => 20.0, 'style' => 'Coffee', 'flavor' => ['Coffee', 'Vanilla']],
            'Orange Liqueur' => ['abv' => 40.0, 'style' => 'Fruit', 'flavor' => ['Orange']],
            'Herbal Liqueur' => ['abv' => 35.0, 'style' => 'Herbal', 'flavor' => ['Mint', 'Licorice']],
            'Amaretto' => ['abv' => 24.0, 'style' => 'Nut', 'country' => 'IT', 'flavor' => ['Almond']],
            'Elderflower Liqueur' => ['abv' => 20.0, 'style' => 'Floral', 'flavor' => ['Elderflower']],
        ],
        'sake' => [
            'Junmai Sake' => ['abv' => 15.0, 'style' => 'Junmai', 'flavor' => ['Rice', 'Mushroom']],
            'Junmai Ginjo Sake' => ['abv' => 15.5, 'style' => 'Junmai Ginjo', 'flavor' => ['Melon', 'Pear']],
            'Junmai Daiginjo Sake' => ['abv' => 16.0, 'style' => 'Junmai Daiginjo', 'flavor' => ['White peach', 'Floral']],
            'Honjozo Sake' => ['abv' => 15.0, 'style' => 'Honjozo', 'flavor' => ['Rice']],
            'Nigori Sake' => ['abv' => 14.0, 'style' => 'Nigori', 'flavor' => ['Coconut', 'Cream']],
            'Yuzu Sake' => ['abv' => 10.0, 'style' => 'Flavored', 'flavor' => ['Yuzu']],
        ],
        'wine' => [
            'California Chardonnay' => ['abv' => 13.5, 'subtype' => 'White', 'varietal' => 'Chardonnay', 'state' => 'California', 'flavor' => ['Apple', 'Butter']],
        ],
        'thc' => [
            'Lemon THC Seltzer' => ['thc_mg' => 5, 'flavor' => ['Lemon']],
        ],
    ];

    /**
     * How each group is packed: a department, or a category that differs from its department.
     * A size is [volume of one unit, unit, units in a pack, pack note]. The second one is
     * only used for the products in VARIANT_POSITIONS. A keg of 1984 oz is a half barrel.
     */
    private const PACKING = [
        'beer' => ['container' => 'can', 'country' => 'US', 'sizes' => [[12, 'oz', 6, '6-pack'], [12, 'oz', 12, '12-pack']]],
        'hard-seltzer' => ['container' => 'can', 'country' => 'US', 'sizes' => [[12, 'oz', 12, '12-pack'], [12, 'oz', 24, '24-pack']]],
        'kegs' => ['container' => 'keg', 'country' => 'US', 'sizes' => [[1984, 'oz', 1, '1/2 barrel'], [992, 'oz', 1, '1/4 barrel']]],
        'mixers' => ['container' => 'bottle', 'country' => 'US', 'sizes' => [[200, 'ml', 4, '4-pack'], [200, 'ml', 8, '8-pack']]],
        'soda-and-water' => ['container' => 'can', 'country' => 'US', 'sizes' => [[12, 'oz', 12, '12-pack'], [12, 'oz', 24, '24-pack']]],
        'juice' => ['container' => 'bottle', 'country' => 'US', 'sizes' => [[1, 'l', 1, null], [2, 'l', 1, null]]],
        'bitters-and-syrups' => ['container' => 'bottle', 'country' => 'US', 'sizes' => [[200, 'ml', 1, null], [375, 'ml', 1, null]]],
        'ice' => ['container' => 'bag', 'country' => 'US', 'sizes' => [[null, null, 1, '10 lb bag'], [null, null, 1, '20 lb bag']]],
        'cups-and-glassware' => ['container' => 'pack', 'country' => 'US', 'sizes' => [[null, null, 20, '20-pack'], [null, null, 40, '40-pack']]],
        'gift-bags' => ['container' => 'bag', 'country' => 'US', 'sizes' => [[null, null, 1, 'Holds 1 bottle'], [null, null, 1, 'Holds 2 bottles']]],
        'spirits' => ['container' => 'bottle', 'country' => 'US', 'sizes' => [[750, 'ml', 1, null], [1750, 'ml', 1, null]]],
        'tequila' => ['container' => 'bottle', 'country' => 'MX', 'sizes' => [[750, 'ml', 1, null], [1750, 'ml', 1, null]]],
        'mezcal' => ['container' => 'bottle', 'country' => 'MX', 'sizes' => [[750, 'ml', 1, null], [1750, 'ml', 1, null]]],
        'sake' => ['container' => 'bottle', 'country' => 'JP', 'sizes' => [[720, 'ml', 1, null], [1800, 'ml', 1, null]]],
        'wine' => ['container' => 'bottle', 'country' => 'US', 'sizes' => [[750, 'ml', 1, null], [1500, 'ml', 1, null]]],
        'thc' => ['container' => 'can', 'country' => 'US', 'sizes' => [[12, 'oz', 4, '4-pack'], [12, 'oz', 8, '8-pack']]],
    ];

    public function __construct(private readonly GtinNormalizer $gtin) {}

    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->warn('Sample products are not added in production.');

            return;
        }

        // These only add what is missing too.
        $this->call([DepartmentSeeder::class, CategorySeeder::class, BrandSeeder::class]);

        $added = DB::transaction(fn (): int => $this->addProducts());

        $this->command?->info("Sample products added: {$added}.");
    }

    private function addProducts(): int
    {
        $brands = Brand::pluck('brand_id', 'brand_slug');
        $added = 0;
        $sequence = 0; // Makes the barcodes, so it also counts products that are skipped.

        foreach ($this->groups() as $group) {
            $products = (self::BRANDED[$group['slug']] ?? []) + (self::SAMPLES[$group['slug']] ?? []);
            $position = 0;

            foreach ($products as $name => $details) {
                $sizes = array_slice(self::PACKING[$group['packing']]['sizes'], 0, in_array(++$position, self::VARIANT_POSITIONS, true) ? 2 : 1);
                $codes = array_map($this->testUpc(...), range($sequence + 1, $sequence + count($sizes)));
                $sequence += count($sizes);
                $slug = "test-{$group['slug']}-".CatalogSlug::from($name);

                if ($this->exists($slug, $codes)) {
                    continue;
                }

                $family = $this->addFamily($group, $slug, $name, $details, $brands[$details['brand'] ?? ''] ?? null);

                foreach ($sizes as $index => $size) {
                    $this->addItem($family, $group, $details, $size, $codes[$index], ($index + 1) * 10);
                }

                $added++;
            }
        }

        return $added;
    }

    /**
     * Every category, then the departments without categories. Keep this order and the
     * order of the products: the barcodes depend on it.
     *
     * @return list<array{slug: string, label: string, department: Department, category: ?Category, packing: string}>
     */
    private function groups(): array
    {
        $groups = [];

        foreach (CategorySeeder::CATEGORIES as $key => $categories) {
            $department = $this->department($key);

            foreach (array_keys($categories) as $name) {
                $slug = CategorySeeder::slug($name);
                $groups[] = [
                    'slug' => $slug,
                    'label' => $name,
                    'department' => $department,
                    'category' => $department->categories()->where('category_key', $slug)->first()
                        ?? $department->categories()->where('category_path', $slug)->firstOrFail(),
                    'packing' => isset(self::PACKING[$slug]) ? $slug : $key,
                ];
            }
        }

        foreach (['wine' => 'Wine', 'thc' => 'THC beverage'] as $key => $label) {
            $groups[] = ['slug' => $key, 'label' => $label, 'department' => $this->department($key), 'category' => null, 'packing' => $key];
        }

        return $groups;
    }

    private function department(string $key): Department
    {
        return Department::firstWhere('department_key', $key) ?? Department::where('department_slug', $key)->firstOrFail();
    }

    /**
     * The barcodes are checked too, so a product is still found when its slug was changed.
     *
     * @param  list<string>  $codes
     */
    private function exists(string $slug, array $codes): bool
    {
        $gtins = array_map($this->gtin->normalize(...), $codes);

        return ProductFamily::where('product_family_slug', $slug)->exists()
            || ProductItem::whereIn('product_item_gtin', $gtins)->exists()
            || ProductBarcode::whereIn('product_barcode_gtin14', $gtins)->exists();
    }

    /**
     * @param  array<string, mixed>  $group
     * @param  array<string, mixed>  $details
     */
    private function addFamily(array $group, string $slug, string $name, array $details, ?int $brandId): ProductFamily
    {
        $flavors = $details['flavor'] ?? [];

        return ProductFamily::create([
            'department_id' => $group['department']->department_id,
            'category_id' => $group['category']?->category_id,
            'brand_id' => $brandId,
            'product_family_name' => isset($details['brand']) ? $name : "Sample {$name}",
            'product_family_slug' => $slug,
            'product_family_description' => self::NOTE.' Sample product for development and testing. Not a real listing.',
            'product_family_tasting_notes' => $flavors ? self::NOTE.' Notes of '.mb_strtolower(implode(' and ', $flavors)).'.' : null,
            'product_family_status' => ProductStatus::Published,
        ]);
    }

    /**
     * @param  array<string, mixed>  $group
     * @param  array<string, mixed>  $details
     * @param  array{0: ?int, 1: ?string, 2: int, 3: ?string}  $size
     */
    private function addItem(ProductFamily $family, array $group, array $details, array $size, string $code, int $sortOrder): void
    {
        [$volume, $unit, $pack, $note] = $size;
        $isSample = ! isset($details['brand']);
        $isBeer = $isSample && isset($details['ibu']);
        $gtin = $this->gtin->normalize($code);

        $item = $family->items()->make([
            'product_item_gtin' => $gtin,
            'product_item_volume' => $volume === null ? null : $volume * $pack,
            'product_item_volume_unit' => $unit,
            'product_item_single_volume' => $pack > 1 ? $volume : null,
            'product_item_single_volume_unit' => $pack > 1 ? $unit : null,
            'product_item_pack_count' => $pack,
            'product_item_pack_note' => $note,
            'product_item_container' => $details['container'] ?? self::PACKING[$group['packing']]['container'],
            'product_item_abv' => $details['abv'] ?? null,
            'product_item_ibu' => $details['ibu'] ?? null,
            'product_item_thc_mg' => $details['thc_mg'] ?? null,
            'product_item_country' => $isSample ? $details['country'] ?? self::PACKING[$group['packing']]['country'] : null,
            'product_item_state' => $details['state'] ?? null,
            'product_item_region' => $details['region'] ?? null,
            'product_item_origin' => $isBeer ? 'Craft' : null,
            'product_item_brewery' => $isBeer ? 'Sample Brewery' : null,
            'product_item_style' => $details['style'] ?? ($isBeer ? substr($family->product_family_name, strlen('Sample ')) : null),
            'product_item_varietal' => $details['varietal'] ?? null,
            'product_item_subtype' => $details['subtype'] ?? null,
            'product_item_age_years' => $details['age_years'] ?? null,
            'product_item_status' => ProductStatus::Published,
            'product_item_sort_order' => $sortOrder,
        ]);
        $item->product_item_web_title = "{$family->product_family_name}, {$item->sizeLabel()}";
        $item->save();

        $item->barcodes()->create([
            'product_barcode_code_raw' => $code,
            'product_barcode_gtin14' => $gtin,
            'product_barcode_kind' => BarcodeKind::Unit->value,
            'product_barcode_source' => self::SOURCE,
        ]);

        $item->addMeta('short_description', self::NOTE." Sample product in {$group['label']}.");

        foreach ($details['flavor'] ?? [] as $flavor) {
            $item->addMeta('flavor', $flavor);
        }
    }

    /**
     * A 12-digit UPC with a correct check digit: "20" and a running number.
     */
    private function testUpc(int $sequence): string
    {
        $body = sprintf('20%09d', $sequence);

        return $body.$this->gtin->checkDigit($body);
    }
}
