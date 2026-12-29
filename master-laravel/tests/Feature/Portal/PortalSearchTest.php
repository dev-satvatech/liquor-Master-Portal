<?php

namespace Tests\Feature\Portal;

use App\Enums\PortalRole;
use App\Models\Brand;
use App\Models\ProductBarcode;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PortalSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_needs_catalog_access(): void
    {
        $this->get('/portal/search?q=x')->assertRedirect('/portal/login');

        $this->actingAs(User::factory()->portal()->create());
        $this->get('/portal')->assertSee('Search products, brands, UPC');
        $this->get('/portal/search')->assertOk()->assertSee('Enter a name or barcode');

        Role::findByName(PortalRole::Staff->value)->syncPermissions([]);
        $this->get('/portal/search?q=x')->assertForbidden();
        $this->get('/portal')->assertSee('Search is not available');
    }

    #[TestWith(['042100005264'], 'UPC-A')]
    #[TestWith(['0 42100 00526 4'], 'printed with spaces')]
    #[TestWith(['0042100005264'], 'EAN-13')]
    #[TestWith(['04252614'], 'UPC-E')]
    #[TestWith(['00526'], 'a part of it')]
    #[TestWith(['10000526'], 'eight digits of it')]
    #[TestWith(['BIN-12'], 'store code')]
    #[TestWith(['04006381333931'], 'main barcode without a record')]
    public function test_an_item_is_found_by_barcode(string $search): void
    {
        $this->actingAs(User::factory()->portal()->create());
        ProductBarcode::factory()->create(['product_barcode_code_raw' => '96385074', 'product_barcode_gtin14' => '00000096385074']);
        $item = ProductItem::factory()->create(['product_item_gtin' => '04006381333931']);
        ProductBarcode::factory()->for($item, 'item')->create(['product_barcode_code_raw' => '042100005264', 'product_barcode_gtin14' => '00042100005264']);
        ProductBarcode::factory()->for($item, 'item')->create(['product_barcode_code_raw' => 'BIN-12', 'product_barcode_gtin14' => null]);

        $response = $this->get('/portal/search?q='.urlencode($search))->assertOk();

        $this->assertSame([$item->product_item_id], $response->viewData('items')->pluck('product_item_id')->all());
        $response->assertSee(route('portal.products.items.barcodes.index', [$item->family, $item]));
    }

    public function test_a_part_that_looks_like_a_gtin8_still_finds_the_longer_code(): void
    {
        $this->actingAs(User::factory()->portal()->create());
        // 96385074 is a valid GTIN-8 and also a part of this code.
        ProductBarcode::factory()->create(['product_barcode_code_raw' => '1963850740', 'product_barcode_gtin14' => null]);

        $this->assertCount(1, $this->get('/portal/search?q=96385074')->viewData('items'));
        $this->assertCount(0, $this->get('/portal/search?q=963')->viewData('items'));
    }

    public function test_products_and_brands_are_found_by_name(): void
    {
        $this->actingAs(User::factory()->portal()->create());
        $brand = Brand::factory()->create(['brand_name' => 'Corona']);
        $family = ProductFamily::factory()->for($brand, 'brand')->create(['product_family_name' => 'Corona Extra']);
        ProductItem::factory()->for($family, 'family')->create(['product_item_web_title' => 'Corona Extra Can']);
        ProductFamily::factory()->create(['product_family_name' => 'Unrelated']);

        $this->get('/portal/search?q=corona')->assertOk()
            ->assertSee('Corona Extra Can')->assertSee(route('portal.products.items.index', $family))->assertDontSee('Unrelated');
        $this->get('/portal/search?q='.urlencode('<b>none'))->assertSee('Nothing found')->assertDontSee('<b>none', false);
    }
}
