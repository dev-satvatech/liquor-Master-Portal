<?php

namespace Tests\Feature\Portal;

use App\Enums\PortalRole;
use App\Models\Brand;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use App\Models\User;
use App\Services\BrandService;
use App\Services\ImageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\TestWith;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Images of product families and items, and brand logos.
 */
class ImageManagementTest extends TestCase
{
    use RefreshDatabase;

    private ProductFamily $family;

    private ProductItem $item;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public', ['url' => config('filesystems.disks.public.url')]);
        Storage::fake('local');
        $this->family = ProductFamily::factory()->create(['product_family_name' => 'Corona Extra']);
        $this->item = ProductItem::factory()->for($this->family, 'family')->create(['product_item_web_title' => 'Corona Extra 12 oz']);
    }

    public function test_guests_are_sent_to_login(): void
    {
        foreach (['family', 'item'] as $owner) {
            $this->get($this->url($owner))->assertRedirect('/portal/login');
            $this->post($this->url($owner), ['images' => [$this->image()]])->assertRedirect('/portal/login');
        }
        $this->assertDatabaseCount('media', 0);
    }

    #[TestWith(['family'])]
    #[TestWith(['item'])]
    public function test_staff_can_view_but_not_change(string $owner): void
    {
        $image = $this->add($owner);
        $this->actingAs(User::factory()->portal()->create());

        $this->get($this->url($owner))->assertOk()->assertSee('bottle.jpg')
            ->assertDontSee('Add images')->assertDontSee('data-drag-handle', false)->assertDontSee('Delete bottle.jpg');
        $this->assertChangesAreForbidden($owner, $image);

        $this->actingAs(User::factory()->portal()->create());
        Role::findByName(PortalRole::Staff->value)->syncPermissions([]);
        $this->get($this->url($owner))->assertForbidden();
        $this->assertChangesAreForbidden($owner, $image);
    }

    #[TestWith(['family', 'product_family', 'corona-extra'])]
    #[TestWith(['item', 'product_item', 'corona-extra-12-oz'])]
    public function test_admin_can_add_order_and_delete_images(string $owner, string $type, string $slug): void
    {
        $this->actingAsAdmin();
        $this->get($this->url($owner))->assertOk()->assertSee('No images yet')->assertSee('Add images');

        $this->post($this->url($owner), ['images' => [$this->image('a.jpg'), $this->image('b.png'), $this->image('c.webp')]])
            ->assertSessionHasNoErrors()->assertRedirect($this->url($owner))->assertSessionHas('status', '3 images were added.');
        [$a, $b, $c] = $this->{$owner}->images()->get()->all();
        $this->assertSame(['a.jpg', 'b.png', 'c.webp'], [$a->name, $b->name, $c->name]);
        $this->assertDatabaseHas('media', ['id' => $a->id, 'model_type' => $type, 'model_id' => $this->{$owner}->getKey(), 'disk' => 'local', 'conversions_disk' => 'public']);
        $this->assertMatchesRegularExpression("/\A{$slug}-[a-z0-9]{12}\.jpg\z/", $a->file_name);
        foreach ([$a, $b, $c] as $image) {
            $this->assertFilesExist($image);
        }

        $this->putJson("{$this->url($owner)}/{$c->id}/position", ['after' => null, 'before' => $a->id])->assertOk()
            ->assertExactJson(['message' => 'c.webp was moved.', 'orders' => [$c->id => 10, $a->id => 20, $b->id => 30]]);
        $this->assertTrue($this->{$owner}->mainImage()->sole()->is($c));
        $this->assertSame([$c->id, $a->id, $b->id], $this->{$owner}->images()->pluck('id')->all());
        $this->get($this->url($owner))->assertOk()->assertSeeInOrder(['c.webp', 'a.jpg', 'b.png']);

        $this->post($this->url($owner), ['images' => [$this->image('last.jpg')]])->assertSessionHas('status', 'The image was added.');
        $this->assertSame('last.jpg', $this->{$owner}->images()->get()->last()->name);

        $this->delete("{$this->url($owner)}/{$c->id}")->assertRedirect($this->url($owner))->assertSessionHas('status', 'c.webp was deleted.');
        $this->assertModelMissing($c);
        $this->assertFilesMissing($c);
        $this->assertFilesExist($a);
        $this->assertTrue($this->{$owner}->mainImage()->sole()->is($a));
    }

    public function test_smaller_versions_keep_the_proportions_and_are_never_enlarged(): void
    {
        $this->actingAsAdmin();
        $this->post($this->url('family'), ['images' => [$this->image('big.jpg', 2000, 1000), $this->image('small.png', 100, 50)]])->assertSessionHasNoErrors();
        [$big, $small] = $this->family->images()->get()->all();

        $this->assertSame([300, 150, IMAGETYPE_WEBP], array_slice(getimagesize($big->getPath('thumb')), 0, 3));
        $this->assertSame([1200, 600, IMAGETYPE_WEBP], array_slice(getimagesize($big->getPath('large')), 0, 3));
        $this->assertSame([100, 50], array_slice(getimagesize($small->getPath('large')), 0, 2));
    }

    public function test_image_addresses_are_public_urls_and_not_server_paths(): void
    {
        $url = $this->add('family')->getUrl('large');

        $this->assertStringStartsWith('http', $url);
        $this->assertStringContainsString('/storage/', $url);
        $this->assertStringNotContainsString(storage_path(), $url);
    }

    public function test_unsafe_damaged_and_oversized_files_are_refused(): void
    {
        $this->actingAsAdmin();
        config(['portal.images.max_kilobytes' => 100, 'portal.images.max_dimension' => 500]);
        $png = $this->image('x.png', 400, 400)->getContent();
        $files = [
            'script.php' => [$this->file('script.php', '<?php echo 1;'), 'is not a JPG, PNG or WebP image.'],
            'script.jpg' => [$this->file('script.jpg', '<?php echo 1;'), 'is not a JPG, PNG or WebP image.'],
            'logo.svg' => [$this->file('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'), 'is not a JPG, PNG or WebP image.'],
            'moving.gif' => [UploadedFile::fake()->image('moving.gif'), 'is not a JPG, PNG or WebP image.'],
            'heavy.jpg' => [$this->image('heavy.jpg')->size(101), 'is too large. The limit is 100 KB.'],
            'wide.jpg' => [$this->image('wide.jpg', 501, 10), 'cannot be used. An image can be up to 500 pixels wide and high.'],
            'damaged.png' => [$this->file('damaged.png', substr($png, 0, 60)), 'is damaged and cannot be opened.'],
        ];

        foreach ($files as $name => [$file, $message]) {
            // One bad file stops the whole upload, and the message names it.
            $this->post($this->url('family'), ['images' => [$this->image(), $file]])->assertSessionHasErrors(['images.1' => "{$name} {$message}"]);
        }
        $this->post($this->url('family'), ['images' => ['text']])->assertSessionHasErrors('images.0');
        $this->post($this->url('family'), ['images' => 'text'])->assertSessionHasErrors('images');
        $this->post($this->url('family'))->assertSessionHasErrors(['images' => 'Choose at least one image.']);
        $this->assertDatabaseCount('media', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    /**
     * A photo can contain the location where it was taken.
     */
    public function test_the_public_files_do_not_have_the_data_of_the_camera(): void
    {
        $this->actingAsAdmin();
        // One EXIF field, the image description, right after the start of the file.
        $text = "taken-at-home\0";
        $exif = "Exif\0\0II*\0".pack('VvvvVVV', 8, 1, 0x010E, 2, strlen($text), 26, 0).$text;
        $jpeg = substr_replace($this->image()->getContent(), "\xFF\xE1".pack('n', strlen($exif) + 2).$exif, 2, 0);
        $file = $this->file('photo.jpg', $jpeg);
        $this->assertSame('taken-at-home', exif_read_data($file->getPathname())['ImageDescription']);

        $this->post($this->url('family'), ['images' => [$file]])->assertSessionHasNoErrors();
        $image = $this->family->images()->sole();

        $this->assertStringContainsString('taken-at-home', Storage::disk('local')->get($image->getPathRelativeToRoot()));
        $this->assertCount(2, Storage::disk('public')->allFiles());
        foreach (Storage::disk('public')->allFiles() as $path) {
            $this->assertStringNotContainsString('taken-at-home', Storage::disk('public')->get($path));
        }
    }

    public function test_the_command_moves_earlier_originals_to_the_private_disk(): void
    {
        $upload = fn (): Media => $this->family->addMedia($this->image())->toMediaCollection('images', 'public');
        [$image, $halfway, $lost] = [$upload(), $upload(), $upload()];
        $updatedAt = $image->fresh()->updated_at;
        $path = $image->getPathRelativeToRoot();
        $contents = Storage::disk('public')->get($path);
        Storage::disk('local')->put($halfway->getPathRelativeToRoot(), 'x');
        Storage::disk('public')->delete([$halfway->getPathRelativeToRoot(), $lost->getPathRelativeToRoot()]);
        $this->travel(1)->hours();

        $this->artisan('portal:protect-originals')->expectsOutputToContain('Originals moved: 2. Not moved: 1.')->assertFailed();

        $this->assertSame($contents, Storage::disk('local')->get($path));
        $this->assertFilesExist($image->refresh());
        $this->assertSame(['local', 'public'], [$image->disk, $image->conversions_disk]);
        $this->assertEquals($updatedAt, $image->updated_at);
        $this->assertSame('local', $halfway->refresh()->disk);
        $this->assertSame('public', $lost->refresh()->disk);

        $lost->delete();
        $this->artisan('portal:protect-originals')->expectsOutputToContain('Originals moved: 0. Not moved: 0.')->assertSuccessful();

        config(['portal.images.originals_disk' => 'public']);
        $this->artisan('portal:protect-originals')->assertFailed();

        config(['portal.images.originals_disk' => null]);
        $this->artisan('portal:protect-originals')->expectsOutputToContain('optimize:clear')->assertFailed();
    }

    public function test_the_stored_file_type_follows_the_contents(): void
    {
        $this->actingAsAdmin();
        $file = $this->file('photo.html', $this->image('x.png')->getContent());
        $this->post($this->url('family'), ['images' => [$file]])->assertSessionHasNoErrors();
        $files = [...Storage::disk('public')->allFiles(), ...Storage::disk('local')->allFiles()];
        $this->assertCount(3, $files);

        foreach ($files as $path) {
            $this->assertMatchesRegularExpression('/\.(png|webp)\z/', $path);
        }
    }

    public function test_the_number_of_images_is_limited(): void
    {
        $this->actingAsAdmin();
        config(['portal.images.max_per_upload' => 2, 'portal.images.max_per_product' => 3]);

        $this->post($this->url('item'), ['images' => [$this->image(), $this->image(), $this->image()]])
            ->assertSessionHasErrors(['images' => 'Choose up to 2 images at a time.']);
        $this->post($this->url('item'), ['images' => [$this->image(), $this->image()]])->assertSessionHasNoErrors();
        $this->post($this->url('item'), ['images' => [$this->image(), $this->image()]])
            ->assertSessionHasErrors(['images' => 'A product can have up to 3 images. This one has 2.']);
        $this->post($this->url('item'), ['images' => [$this->image()]])->assertSessionHasNoErrors();
        $this->get($this->url('item'))->assertOk()->assertSee('which is the limit')->assertDontSee('type="file"', false);
    }

    public function test_an_image_is_only_found_under_its_own_product(): void
    {
        $this->actingAsAdmin();
        $ofFamily = $this->add('family');
        $ofItem = $this->add('item');
        $logo = $this->addLogo(Brand::factory()->create());
        $otherItem = ProductItem::factory()->create();

        foreach ([$ofItem, $logo] as $image) {
            $this->delete("{$this->url('family')}/{$image->id}")->assertNotFound();
        }
        $this->delete("{$this->url('item')}/{$ofFamily->id}")->assertNotFound();
        $this->get("/portal/products/{$this->family->product_family_id}/items/{$otherItem->product_item_id}/images")->assertNotFound();
        $this->putJson("{$this->url('family')}/{$ofFamily->id}/position", ['after' => $ofItem->id])->assertUnprocessable();
        $this->assertDatabaseCount('media', 3);
    }

    public function test_lists_show_the_main_image_and_the_number_of_images(): void
    {
        $this->actingAsAdmin();
        foreach (['family' => '/portal/products', 'item' => "/portal/products/{$this->family->product_family_id}/items"] as $owner => $list) {
            $main = $this->add($owner);
            $second = $this->add($owner);

            $this->get($list)->assertOk()->assertSee($main->getUrl('thumb'))->assertDontSee($second->getUrl('thumb'))
                ->assertSee($this->url($owner))->assertSee('(2)');
        }
    }

    public function test_deleting_a_product_deletes_its_images(): void
    {
        $this->actingAsAdmin();
        $ofItem = $this->add('item');
        $ofFamily = $this->add('family');

        // Refused while the family has an item, so nothing may be lost.
        $this->delete("/portal/products/{$this->family->product_family_id}")->assertSessionHas('error');
        $this->assertFilesExist($ofFamily);

        $this->delete("/portal/products/{$this->family->product_family_id}/items/{$this->item->product_item_id}")->assertSessionHas('status');
        $this->assertFilesMissing($ofItem);
        $this->assertFilesExist($ofFamily);

        $this->delete("/portal/products/{$this->family->product_family_id}")->assertSessionHas('status');
        $this->assertFilesMissing($ofFamily);
        $this->assertDatabaseCount('media', 0);
    }

    public function test_a_delete_refused_by_the_database_keeps_the_logo(): void
    {
        $brand = Brand::factory()->create();
        $logo = $this->addLogo($brand);
        // A product family is added right after the service checked that there is none.
        Brand::deleting(fn () => ProductFamily::factory()->for($brand)->create());

        $this->assertFalse(app(BrandService::class)->delete($brand));
        $this->assertModelExists($logo);
        $this->assertFilesExist($logo);
    }

    public function test_a_brand_logo_is_added_replaced_and_removed(): void
    {
        $this->actingAsAdmin();
        $data = ['brand_name' => 'Demo Brand', 'brand_is_active' => '1'];

        $this->post('/portal/brands', $data + ['logo' => $this->image('first.png')])->assertSessionHasNoErrors();
        $brand = Brand::sole();
        $first = $brand->logo;
        $this->assertDatabaseHas('media', ['model_type' => 'brand', 'collection_name' => 'logo', 'name' => 'first.png']);
        $this->assertMatchesRegularExpression('/\Ademo-brand-logo-[a-z0-9]{12}\.png\z/', $first->file_name);
        $this->assertFilesExist($first);
        $this->get('/portal/brands')->assertSee($first->getUrl('thumb'))->assertSee('Logo of Demo Brand');
        $url = "/portal/brands/{$brand->brand_id}";
        $this->get("{$url}/edit")->assertSee($first->getUrl('thumb'))->assertSee('Remove the current logo');

        $this->put($url, $data)->assertSessionHasNoErrors();
        $this->assertModelExists($first);

        $this->put($url, ['brand_name' => 'Changed'] + $data + ['logo' => $this->file('bad.png', 'text')])
            ->assertSessionHasErrors(['logo' => 'The logo is not a JPG, PNG or WebP image.']);
        $this->assertSame('Demo Brand', $brand->refresh()->brand_name);

        // A new logo wins from the checkbox.
        $this->put($url, $data + ['logo' => $this->image('second.webp'), 'remove_logo' => '1'])->assertSessionHasNoErrors();
        $second = $brand->refresh()->logo;
        $this->assertSame('second.webp', $second->name);
        $this->assertModelMissing($first);
        $this->assertFilesMissing($first);

        $this->put($url, $data + ['remove_logo' => '1'])->assertSessionHasNoErrors();
        $this->assertNull($brand->refresh()->logo);
        $this->assertFilesMissing($second);
        $this->get("{$url}/edit")->assertOk()->assertDontSee('Remove the current logo');
    }

    public function test_deleting_a_brand_deletes_its_logo(): void
    {
        $this->actingAsAdmin();
        $brand = Brand::factory()->create();
        $logo = $this->addLogo($brand);

        $this->delete("/portal/brands/{$brand->brand_id}")->assertSessionHas('status');
        $this->assertModelMissing($logo);
        $this->assertFilesMissing($logo);
    }

    public function test_the_media_table_uses_innodb(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            $this->markTestSkipped('Needs MySQL.');
        }

        $this->assertSame('InnoDB', DB::scalar("select engine from information_schema.tables where table_schema = database() and table_name = 'media'"));
    }

    private function assertChangesAreForbidden(string $owner, Media $image): void
    {
        $this->post($this->url($owner), ['images' => [$this->image()]])->assertForbidden();
        $this->putJson("{$this->url($owner)}/{$image->id}/position", ['after' => $image->id])->assertForbidden();
        $this->delete("{$this->url($owner)}/{$image->id}")->assertForbidden();
        $this->assertDatabaseCount('media', 1);
    }

    /**
     * The original is only on the private disk, and its smaller versions are public.
     */
    private function assertFilesExist(Media $image): void
    {
        Storage::disk('local')->assertExists($image->getPathRelativeToRoot());
        Storage::disk('public')->assertExists($this->versions($image))->assertMissing($image->getPathRelativeToRoot());
    }

    private function assertFilesMissing(Media $image): void
    {
        Storage::disk('local')->assertMissing($image->getPathRelativeToRoot());
        Storage::disk('public')->assertMissing($this->versions($image));
    }

    /**
     * @return list<string>
     */
    private function versions(Media $image): array
    {
        return array_map(fn (string $version): string => $image->getPathRelativeToRoot($version), ['thumb', 'large']);
    }

    private function add(string $owner): Media
    {
        return app(ImageService::class)->add($this->{$owner}, $this->image(), 'images', 'bottle');
    }

    private function addLogo(Brand $brand): Media
    {
        return app(ImageService::class)->add($brand, $this->image('logo.png'), 'logo', 'logo');
    }

    private function image(string $name = 'bottle.jpg', int $width = 40, int $height = 60): UploadedFile
    {
        return UploadedFile::fake()->image($name, $width, $height);
    }

    /**
     * A real file, because the type of a fake one is taken from its name.
     */
    private function file(string $name, string $contents): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'upload');
        file_put_contents($path, $contents);
        $this->beforeApplicationDestroyed(fn () => @unlink($path));

        return new UploadedFile($path, $name, test: true);
    }

    private function url(string $owner): string
    {
        $family = "/portal/products/{$this->family->product_family_id}";

        return $owner === 'family' ? "{$family}/images" : "{$family}/items/{$this->item->product_item_id}/images";
    }

    private function actingAsAdmin(): void
    {
        $this->actingAs(User::factory()->portal(PortalRole::Admin)->create());
    }
}
