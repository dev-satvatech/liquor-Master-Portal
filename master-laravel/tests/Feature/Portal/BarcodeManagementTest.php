<?php

namespace Tests\Feature\Portal;

use App\Enums\PortalRole;
use App\Models\ProductBarcode;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use App\Models\User;
use App\Services\ProductBarcodeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\TestWith;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class BarcodeManagementTest extends TestCase
{
    use RefreshDatabase;

    private const UPC = '036000291452';

    private const EAN = '4006381333931';

    private ProductItem $item;

    protected function setUp(): void
    {
        parent::setUp();

        $family = ProductFamily::factory()->create(['product_family_name' => 'Corona Extra']);
        $this->item = ProductItem::factory()->for($family, 'family')->create(['product_item_gtin' => null]);
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->get($this->url())->assertRedirect('/portal/login');
        $this->post($this->url(), $this->data())->assertRedirect('/portal/login');
        $this->assertDatabaseCount('product_barcodes', 0);
    }

    #[TestWith([PortalRole::Admin])]
    #[TestWith([PortalRole::Staff])]
    public function test_roles_without_catalog_permissions_have_no_access(PortalRole $role): void
    {
        $barcode = $this->add(self::UPC);
        $this->actingAs(User::factory()->portal($role)->create());
        Role::findByName($role->value)->syncPermissions([]);

        $this->get($this->url())->assertForbidden();
        $this->assertChangesAreForbidden($barcode);
    }

    public function test_staff_can_view_but_not_change(): void
    {
        $barcode = $this->add(self::UPC);
        $this->actingAs(User::factory()->portal()->create());

        $this->get(route('portal.products.items.index', $this->item->family))->assertSee('1 barcode')->assertSee($this->url());
        $this->get($this->url())->assertOk()
            ->assertSee(self::UPC)->assertSee('Main')
            ->assertDontSee('Add barcode')
            ->assertDontSee($this->url($barcode).'/edit');
        $this->assertChangesAreForbidden($barcode);
    }

    public function test_admin_can_do_every_action(): void
    {
        $this->actingAsAdmin();

        $this->get($this->url())->assertOk()->assertSee('No barcodes yet')->assertSee('Add barcode');
        $this->post($this->url(), $this->data(['product_barcode_code_raw' => ' 0 36000 29145 2 ']))
            ->assertSessionHasNoErrors()->assertRedirect($this->url())->assertSessionHas('status', self::UPC.' was added.');
        $barcode = ProductBarcode::sole();
        $this->assertDatabaseHas('product_barcodes', [
            'product_item_id' => $this->item->product_item_id, 'product_barcode_code_raw' => self::UPC,
            'product_barcode_gtin14' => '00036000291452', 'product_barcode_kind' => 'unit', 'product_barcode_source' => 'portal',
        ]);
        $this->assertMain('00036000291452');

        $this->get($this->url($barcode).'/edit')->assertOk()->assertSee('This is the main barcode');
        $this->put($this->url($barcode), $this->data(['product_barcode_code_raw' => self::EAN]))->assertSessionHasNoErrors()->assertRedirect($this->url());
        $this->assertSame('04006381333931', $barcode->refresh()->product_barcode_gtin14);
        $this->assertMain('04006381333931');

        $this->delete($this->url($barcode))->assertRedirect($this->url())->assertSessionHas('status', self::EAN.' was deleted.');
        $this->assertDatabaseCount('product_barcodes', 0);
        $this->assertMain(null);
    }

    public function test_a_barcode_is_only_found_under_its_own_item(): void
    {
        $this->actingAsAdmin();
        $other = ProductBarcode::factory()->create();

        $this->get($this->url($other).'/edit')->assertNotFound();
        $this->put($this->url($other), $this->data())->assertNotFound();
        $this->delete($this->url($other))->assertNotFound();
        $this->assertModelExists($other);
        $this->get($this->url())->assertDontSee($other->product_barcode_code_raw);
    }

    #[TestWith(['036000291453', 'the last digit does not match'], 'wrong check digit')]
    #[TestWith(['03600029145', 'Enter all 8, 12, 13 or 14 digits'], 'missing digit')]
    #[TestWith(['ABC-123', 'Enter all 8, 12, 13 or 14 digits'], 'letters')]
    #[TestWith(['', 'The code field is required.'], 'empty')]
    public function test_invalid_gtins_are_refused(string $code, string $message): void
    {
        $this->actingAsAdmin();

        $this->from($this->url())->followingRedirects()->post($this->url(), $this->data(['product_barcode_code_raw' => $code]))
            ->assertSee($message);
        $this->assertDatabaseCount('product_barcodes', 0);
    }

    public function test_other_invalid_fields_are_refused(): void
    {
        $this->actingAsAdmin();

        $this->post($this->url(), [])->assertSessionHasErrors(['product_barcode_code_raw', 'code_type', 'product_barcode_kind']);
        $this->post($this->url(), $this->data(['product_barcode_code_raw' => ['x'], 'product_barcode_kind' => 'x', 'code_type' => 'x']))
            ->assertSessionHasErrors(['product_barcode_code_raw', 'code_type', 'product_barcode_kind']);
        $this->assertDatabaseCount('product_barcodes', 0);
    }

    public function test_store_codes_have_no_gtin_and_may_repeat_on_other_items(): void
    {
        $this->actingAsAdmin();
        ProductBarcode::factory()->create(['product_barcode_code_raw' => 'BIN-12', 'product_barcode_gtin14' => null]);
        $store = $this->data(['product_barcode_code_raw' => 'BIN-12', 'code_type' => 'store']);

        $this->post($this->url(), $store)->assertSessionHasNoErrors();
        $barcode = $this->item->barcodes()->sole();
        $this->assertNull($barcode->product_barcode_gtin14);
        $this->assertMain(null);
        $this->get($this->url($barcode).'/edit')->assertSee('<option value="store" selected>', false);

        $this->assertRefused($store, 'This item already has this code.');
        $this->assertRefused(['product_barcode_code_raw' => self::UPC] + $store, 'This is a valid UPC, EAN or GTIN. Choose that type, so the item can be found by it.');
        $this->assertRefused(['product_barcode_code_raw' => '<b>'] + $store, 'Use only letters, numbers, spaces and . _ / -');
        $this->post($this->url(), ['product_barcode_code_raw' => 'BIN-13', 'is_main' => '1'] + $store)->assertSessionHasErrors('is_main');
        $this->assertSame(1, $this->item->barcodes()->count());
    }

    public function test_a_gtin_belongs_to_one_item(): void
    {
        $this->actingAsAdmin();
        $this->add(self::UPC);
        $other = ProductItem::factory()->for(ProductFamily::factory()->state(['product_family_name' => 'Other item']), 'family')->create(['product_item_gtin' => '04006381333931']);
        ProductBarcode::factory()->for($other, 'item')->create(['product_barcode_code_raw' => '96385074', 'product_barcode_gtin14' => '00000096385074']);
        $message = 'This barcode already belongs to Other item, 750 ml. A UPC or GTIN can be used for one item only.';

        $this->assertRefused($this->data(['product_barcode_code_raw' => '96385074']), $message);
        // Only the main barcode of the other item, without a barcode record.
        $this->assertRefused($this->data(['product_barcode_code_raw' => self::EAN]), $message);
        // The same UPC, written as an EAN-13.
        $this->assertRefused($this->data(['product_barcode_code_raw' => '0'.self::UPC]), 'This item already has this barcode.');
        $this->assertSame(1, $this->item->barcodes()->count());

        $this->put($this->url($this->item->barcodes()->sole()), $this->data(['product_barcode_code_raw' => self::EAN]))
            ->assertSessionHasErrors(['product_barcode_code_raw' => $message]);
        $this->assertMain('00036000291452');
    }

    public function test_the_database_refusing_a_duplicate_is_shown_as_a_message(): void
    {
        $other = ProductItem::factory()->create(['product_item_gtin' => null]);

        // Another request adds the same code between the check and the save.
        ProductBarcode::saving(function () use ($other): void {
            ProductBarcode::query()->insertOrIgnore([
                'product_item_id' => $other->product_item_id, 'product_barcode_code_raw' => self::UPC, 'product_barcode_gtin14' => '00036000291452',
            ]);
        });

        try {
            $this->add(self::UPC);
            $this->fail('The duplicate was saved.');
        } catch (ValidationException $exception) {
            $this->assertSame('This barcode was just added to another item.', $exception->getMessage());
        }

        $this->assertMain(null);
    }

    public function test_the_main_barcode_follows_changes(): void
    {
        $this->actingAsAdmin();
        $this->add('10036000291459', 'case');
        $this->assertMain(null);
        $first = $this->add(self::UPC);
        $second = $this->add(self::EAN);
        $this->assertMain('00036000291452');

        $this->put($this->url($second), $this->data(['product_barcode_code_raw' => self::EAN, 'is_main' => '1']))->assertSessionHasNoErrors();
        $this->assertMain('04006381333931');

        // A barcode of a case cannot stay the main one.
        $this->put($this->url($second), $this->data(['product_barcode_code_raw' => self::EAN, 'product_barcode_kind' => 'case']))->assertSessionHasNoErrors();
        $this->assertMain('00036000291452');
        $this->put($this->url($second), $this->data(['product_barcode_code_raw' => self::EAN, 'product_barcode_kind' => 'case', 'is_main' => '1']))
            ->assertSessionHasErrors('is_main');

        $this->delete($this->url($first));
        $this->assertMain(null);
        $this->put($this->url($second), $this->data(['product_barcode_code_raw' => self::EAN]));
        $this->assertMain('04006381333931');
    }

    public function test_a_main_barcode_without_a_record_is_kept_and_pointed_out(): void
    {
        $this->actingAsAdmin();
        $this->item->update(['product_item_gtin' => '04006381333931']);

        $this->get($this->url())->assertSee('The main barcode of this item, 04006381333931, is not in the list');
        $this->add(self::UPC);
        $this->assertMain('04006381333931');

        $this->add(self::EAN);
        $this->get($this->url())->assertDontSee('is not in the list');
        $this->assertMain('04006381333931');
    }

    public function test_the_source_changes_only_with_the_code(): void
    {
        $this->actingAsAdmin();
        $barcode = ProductBarcode::factory()->for($this->item, 'item')->create(['product_barcode_code_raw' => self::UPC, 'product_barcode_gtin14' => '00036000291452']);

        $this->put($this->url($barcode), $this->data(['product_barcode_kind' => 'case']))->assertSessionHasNoErrors();
        $this->assertSame('bottlepos', $barcode->refresh()->product_barcode_source);

        $this->put($this->url($barcode), $this->data(['product_barcode_code_raw' => self::EAN]))->assertSessionHasNoErrors();
        $this->assertSame('portal', $barcode->refresh()->product_barcode_source);
    }

    private function assertMain(?string $gtin): void
    {
        $this->assertSame($gtin, $this->item->refresh()->product_item_gtin);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function assertRefused(array $data, string $message): void
    {
        $this->post($this->url(), $data)->assertSessionHasErrors(['product_barcode_code_raw' => $message]);
    }

    private function assertChangesAreForbidden(ProductBarcode $barcode): void
    {
        $this->post($this->url(), $this->data(['product_barcode_code_raw' => self::EAN]))->assertForbidden();
        $this->get($this->url($barcode).'/edit')->assertForbidden();
        $this->put($this->url($barcode), $this->data(['product_barcode_code_raw' => self::EAN]))->assertForbidden();
        $this->delete($this->url($barcode))->assertForbidden();
        $this->assertSame(self::UPC, ProductBarcode::sole()->product_barcode_code_raw);
    }

    private function add(string $code, string $kind = 'unit'): ProductBarcode
    {
        return app(ProductBarcodeService::class)->save($this->item, new ProductBarcode, [
            'product_barcode_code_raw' => $code,
            'product_barcode_gtin14' => str_pad($code, 14, '0', STR_PAD_LEFT),
            'product_barcode_kind' => $kind,
        ]);
    }

    private function url(?ProductBarcode $barcode = null): string
    {
        return "/portal/products/{$this->item->product_family_id}/items/{$this->item->product_item_id}/barcodes"
            .($barcode ? "/{$barcode->product_barcode_id}" : '');
    }

    private function actingAsAdmin(): void
    {
        $this->actingAs(User::factory()->portal(PortalRole::Admin)->create());
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function data(array $overrides = []): array
    {
        return $overrides + ['product_barcode_code_raw' => self::UPC, 'code_type' => 'gtin', 'product_barcode_kind' => 'unit'];
    }
}
