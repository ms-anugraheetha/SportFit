<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Jobs\RunProductImport;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductImport;
use App\Models\ProductVariant;
use App\Services\ProductImport\ProductImportService;
use App\Services\ProductImport\SpreadsheetFile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

class ProductImportTest extends AdminTestCase
{
    private const HEADER = 'sku,product_name,product_name_ar,product_slug,category,price,stock,attributes,visible';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
        $this->category('Cardio');
        $colour = ProductAttribute::create(['name' => 'Colour', 'name_ar' => 'اللون', 'sort_order' => 1]);
        $colour->values()->create(['value' => 'Black', 'value_ar' => 'أسود', 'sort_order' => 1]);
    }

    protected function tearDown(): void
    {
        ProductImportService::$sliceSeconds = 45;
        parent::tearDown();
    }

    private function csv(array $lines, string $header = self::HEADER, string $name = 'products.csv'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, implode("\n", array_merge([$header], $lines))."\n");
    }

    private function upload(UploadedFile $file, string $mode = 'upsert', $user = null): ProductImport
    {
        $this->actingAs($user ?? $this->staff())
            ->post('/admin/product-imports', ['file' => $file, 'mode' => $mode])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        return ProductImport::latest('id')->firstOrFail();
    }

    private function previewAndRun(ProductImport $import, ?array $mapping = null): ProductImport
    {
        $this->post("/admin/product-imports/{$import->id}/preview", ['mapping' => $mapping ?? $import->mapping])
            ->assertSessionHasNoErrors();
        $this->post("/admin/product-imports/{$import->id}/run")->assertRedirect();

        return $import->fresh();
    }

    /** @return array<int, array<int, string>> */
    private function readDownload($response, string $format): array
    {
        $path = tempnam(sys_get_temp_dir(), 't').'.'.$format;
        file_put_contents($path, $response->streamedContent());

        return iterator_to_array(SpreadsheetFile::rows($path, $format), false);
    }

    public function test_import_files_on_a_cloud_disk_are_read_by_the_worker(): void
    {
        // Railway: the web service stores the upload on R2 and the separate worker reads it back from there.
        config([
            'sportfit.imports.disk' => 'r2-private',
            'filesystems.disks.r2-private' => ['driver' => 's3', 'bucket' => 'test'],
        ]);
        Storage::fake('r2-private');

        $import = $this->upload($this->csv(['CLOUD-1,Cloud Bike,,,Cardio,10,3,,yes']));
        Storage::disk('r2-private')->assertExists($import->path);
        $this->assertSame([], Storage::disk('local')->allFiles());

        $import = $this->previewAndRun($import);

        $this->assertSame('completed', $import->status);
        $this->assertSame(1, $import->created_count);
        $this->assertTrue(ProductVariant::where('sku', 'CLOUD-1')->exists());
    }

    public function test_templates_download_in_both_formats(): void
    {
        $this->actingAs($this->staff());

        $csv = $this->get('/admin/product-imports/template.csv')->assertOk();
        $this->assertStringStartsWith("\u{FEFF}sku,product_name", $csv->streamedContent());

        $rows = $this->readDownload($this->get('/admin/product-imports/template.xlsx')->assertOk(), 'xlsx');
        $this->assertSame('sku', $rows[0][0]);
        $this->assertSame('جهاز مشي', $rows[1][2]);
    }

    public function test_upload_stores_the_file_privately_and_matches_columns(): void
    {
        $import = $this->upload($this->csv(['A-1,Bike,,,Cardio,10,1,,yes']));

        $this->assertSame('uploaded', $import->status);
        $this->assertSame(1, $import->total_rows);
        $this->assertSame(0, $import->mapping['sku']);
        $this->assertSame(5, $import->mapping['price']);
        Storage::disk('local')->assertExists($import->path);
        $this->assertSame([], Storage::disk('public')->allFiles());

        $this->get("/admin/product-imports/{$import->id}")->assertOk()->assertSee('Match the columns');
    }

    public function test_preview_saves_nothing_and_lists_planned_actions(): void
    {
        $import = $this->upload($this->csv([
            'TRD-BLK,Treadmill,جهاز مشي,treadmill-x,Cardio,450.500,5,Colour: Black,yes',
            'TRD-WHT,,,treadmill-x,,455,2,Colour: White,',
            ',No sku,,,Cardio,1,1,,',
        ]));

        $this->post("/admin/product-imports/{$import->id}/preview", ['mapping' => $import->mapping])->assertRedirect();

        $this->assertSame(0, Product::count());
        $this->assertSame('previewed', $import->fresh()->status);
        $this->assertSame(['create', 'create', 'error'], $import->rows()->pluck('action')->all());
        $this->get("/admin/product-imports/{$import->id}")->assertOk()
            ->assertSee('Nothing has been saved yet')
            ->assertSee('SKU is required.')
            ->assertSee('New value &quot;White&quot; will be added to Colour.', false);
    }

    public function test_import_creates_products_variations_and_attribute_values(): void
    {
        $import = $this->previewAndRun($this->upload($this->csv([
            'TRD-BLK,Treadmill,جهاز مشي,treadmill-x,Cardio,450.500,5,Colour: Black,no',
            'TRD-WHT,,,treadmill-x,,455,2,Colour: White,',
            'BIKE-1,Spin bike,,,cardio,"1,200.000",0,,yes',
        ])));

        $this->assertSame('completed', $import->status);
        $this->assertSame(3, $import->created_count);
        $this->assertSame(0, $import->failed_count);

        $treadmill = Product::where('slug', 'treadmill-x')->firstOrFail();
        $this->assertSame('جهاز مشي', $treadmill->name_ar);
        $this->assertTrue($treadmill->is_hidden);
        $this->assertSame(2, $treadmill->variants()->count());
        $white = ProductVariant::where('sku', 'TRD-WHT')->firstOrFail();
        $this->assertSame(455000, $white->price_minor);
        $this->assertSame(['White'], $white->attributeValues->pluck('value')->all());
        $this->assertSame(2, ProductAttribute::first()->values()->count());

        $bike = ProductVariant::where('sku', 'BIKE-1')->firstOrFail();
        $this->assertSame(1200000, $bike->price_minor);
        $this->assertSame('spin-bike', $bike->product->slug);
        $this->assertFalse($bike->product->is_hidden);

        $this->get("/admin/product-imports/{$import->id}")->assertOk()->assertSee('Finished')->assertSee('Created');
    }

    public function test_products_can_be_imported_into_subcategories(): void
    {
        $cardio = Category::where('slug', 'cardio')->firstOrFail();
        $treadmills = Category::create(['parent_id' => $cardio->id, 'name' => 'Treadmills', 'slug' => 'treadmills', 'status' => true]);
        $bikes = Category::create(['parent_id' => $cardio->id, 'name' => 'Exercise Bikes', 'slug' => 'exercise-bikes', 'status' => true]);

        $import = $this->previewAndRun($this->upload($this->csv([
            'SUB-1,Pad one,,pad-one,Treadmills,10,1,,',
            'SUB-2,Pad two,,pad-two,Cardio > Exercise Bikes,10,1,,',
            'SUB-3,Pad three,,pad-three,exercise-bikes,10,1,,',
            'SUB-4,Pad four,,pad-four,Strength > Treadmills,10,1,,',
        ])));

        $this->assertSame(3, $import->created_count);
        $this->assertSame(1, $import->failed_count);
        $this->assertSame($treadmills->id, Product::where('slug', 'pad-one')->value('category_id'));
        $this->assertSame($bikes->id, Product::where('slug', 'pad-two')->value('category_id'));
        $this->assertSame($bikes->id, Product::where('slug', 'pad-three')->value('category_id'));

        // The export names a subcategory as "Main > Sub", which imports back unchanged.
        $csv = $this->get('/admin/products/export.csv')->assertOk()->streamedContent();
        $this->assertStringContainsString('Cardio > Exercise Bikes', $csv);
        $again = $this->previewAndRun($this->upload(UploadedFile::fake()->createWithContent('export.csv', $csv)));
        $this->assertSame(3, $again->unchanged_count);
        $this->assertSame(0, $again->failed_count);
    }

    public function test_existing_sku_is_updated_and_blank_cells_change_nothing(): void
    {
        $product = $this->product('Rower');
        $product->update(['name_ar' => 'جهاز تجديف']);
        $variant = $this->variant($product, ['sku' => 'ROW-1', 'price_minor' => 100000, 'stock_quantity' => 3]);

        $import = $this->previewAndRun($this->upload($this->csv(['ROW-1,,,,,99.250,7,,'])));

        $this->assertSame(1, $import->updated_count);
        $variant->refresh();
        $this->assertSame(99250, $variant->price_minor);
        $this->assertSame(7, $variant->stock_quantity);
        $this->assertSame('Rower', $product->fresh()->name);
        $this->assertSame('جهاز تجديف', $product->fresh()->name_ar);

        // The same file again changes nothing.
        $again = $this->previewAndRun($this->upload($this->csv(['ROW-1,,,,,99.250,7,,'])));
        $this->assertSame(1, $again->unchanged_count);
        $this->assertSame(0, $again->updated_count);
    }

    public function test_create_only_and_update_only_modes_skip_the_other_rows(): void
    {
        $this->variant($this->product('Rower'), ['sku' => 'ROW-1']);
        $lines = ['ROW-1,,,,,50,1,,', 'NEW-1,New bike,,,Cardio,60,1,,'];

        $create = $this->previewAndRun($this->upload($this->csv($lines), 'create'));
        $this->assertSame([1, 0, 1], [$create->created_count, $create->updated_count, $create->skipped_count]);
        $this->assertSame(12500, ProductVariant::where('sku', 'ROW-1')->value('price_minor'));

        $update = $this->previewAndRun($this->upload($this->csv(['ROW-1,,,,,50,1,,', 'NEW-2,Other,,,Cardio,60,1,,']), 'update'));
        $this->assertSame([0, 1, 1], [$update->created_count, $update->updated_count, $update->skipped_count]);
        $this->assertNull(ProductVariant::where('sku', 'NEW-2')->first());
    }

    public function test_duplicate_skus_in_one_file_use_the_first_row_only(): void
    {
        $import = $this->previewAndRun($this->upload($this->csv([
            'DUP-1,Bench,,,Cardio,10,1,,',
            'DUP-1,Bench,,,Cardio,99,1,,',
        ])));

        $this->assertSame(1, $import->created_count);
        $this->assertSame(1, $import->duplicate_count);
        $this->assertSame(10000, ProductVariant::where('sku', 'DUP-1')->value('price_minor'));
    }

    public function test_bad_rows_fail_with_reasons_while_good_rows_are_saved(): void
    {
        $reserved = $this->variant($this->product('Rower'), ['sku' => 'ROW-1', 'stock_quantity' => 5]);
        $reserved->forceFill(['reserved_quantity' => 4])->save();
        $deleted = $this->product('Old');
        $this->variant($deleted, ['sku' => 'OLD-1']);
        $deleted->delete();

        $import = $this->previewAndRun($this->upload($this->csv([
            'OK-1,Good bike,,,Cardio,10,1,,',
            'BAD-1,Bad category,,,Yoga,10,1,,',
            'BAD-2,Bad price,,,Cardio,12.3456,1,,',
            'BAD-3,Bad attribute,,,Cardio,10,1,Size: XL,',
            'ROW-1,,,,,,2,,',
            'OLD-1,,,,,20,,,',
            'ROW-1X,Wrong slug,,rower,Cardio,10,1,,maybe',
        ])));

        $this->assertSame('completed', $import->status);
        $this->assertSame(1, $import->created_count);
        $this->assertSame(6, $import->failed_count);
        $this->assertNotNull(ProductVariant::where('sku', 'OK-1')->first());
        $this->assertSame(5, $reserved->fresh()->stock_quantity);

        $messages = $import->rows()->pluck('messages', 'sku');
        $this->assertStringContainsString('Category "Yoga" does not exist', $messages['BAD-1'][0]);
        $this->assertStringContainsString('Price "12.3456" is not valid', $messages['BAD-2'][0]);
        $this->assertStringContainsString('Attribute "Size" does not exist', $messages['BAD-3'][0]);
        $this->assertStringContainsString('4 units reserved', $messages['ROW-1'][0]);
        $this->assertStringContainsString('deleted product', $messages['OLD-1'][0]);
        $this->assertStringContainsString('Visible in store must be yes or no', $messages['ROW-1X'][0]);
    }

    public function test_error_report_lists_failed_rows_with_original_cells_and_escapes_formulas(): void
    {
        $import = $this->previewAndRun($this->upload($this->csv([
            'OK-1,Good bike,,,Cardio,10,1,,',
            'BAD-1,"=HYPERLINK(""http://x"")",,,Nowhere,10,1,,',
        ])));

        $response = $this->get("/admin/product-imports/{$import->id}/report.csv")->assertOk();
        $content = $response->streamedContent();
        $this->assertStringContainsString("'=HYPERLINK", $content);

        $rows = $this->readDownload($this->get("/admin/product-imports/{$import->id}/report.csv"), 'csv');
        $this->assertSame(['Row', 'Result', 'Problem', 'sku'], array_slice($rows[0], 0, 4));
        $this->assertCount(2, $rows);
        $this->assertSame(['3', 'Failed'], array_slice($rows[1], 0, 2));
        $this->assertSame('=HYPERLINK("http://x")', $rows[1][4]); // apostrophe removed again when read back

        $xlsx = $this->readDownload($this->get("/admin/product-imports/{$import->id}/report.xlsx")->assertOk(), 'xlsx');
        $this->assertSame('BAD-1', $xlsx[1][3]);
    }

    public function test_excel_files_import_with_arabic_text_and_numbers(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'x').'.xlsx';
        SpreadsheetFile::write($path, 'xlsx', ['Products' => [
            ['SKU', 'Product Name', 'Product name (Arabic)', 'Category', 'Price (KWD)', 'Stock'],
            ['100200300', 'Dumbbell set', 'دمبل', 'Cardio', '35.5', '12'],
        ]]);

        $import = $this->previewAndRun($this->upload(new UploadedFile($path, 'catalogue.xlsx', null, null, true)));

        $this->assertSame(1, $import->created_count);
        $variant = ProductVariant::where('sku', '100200300')->firstOrFail();
        $this->assertSame(35500, $variant->price_minor);
        $this->assertSame('دمبل', $variant->product->name_ar);
    }

    public function test_columns_can_be_mapped_by_hand(): void
    {
        $import = $this->upload($this->csv(['X-1,Kettlebell,Cardio,8.000,4'], 'Code number,Item,Group,Cost,Qty'));
        $this->assertArrayNotHasKey('sku', $import->mapping);   // "Code number" is not a known name
        $this->assertSame(4, $import->mapping['stock']);          // "Qty" is

        $this->post("/admin/product-imports/{$import->id}/preview", ['mapping' => ['sku' => 0, 'price' => 1, 'stock' => 1]])
            ->assertSessionHasErrors('mapping.stock');
        $this->post("/admin/product-imports/{$import->id}/preview", ['mapping' => ['product_name' => 1]])
            ->assertSessionHasErrors('mapping.sku');

        $import = $this->previewAndRun($import, ['sku' => 0, 'product_name' => 1, 'category' => 2, 'price' => 3, 'stock' => 4]);
        $this->assertSame(1, $import->created_count);
        $this->assertSame(4, ProductVariant::where('sku', 'X-1')->value('stock_quantity'));
    }

    public function test_semicolon_csv_with_bom_is_read(): void
    {
        $file = UploadedFile::fake()->createWithContent('excel.csv', "\u{FEFF}sku;product_name;category;price\nS-1;Mat;Cardio;5\n");
        $import = $this->previewAndRun($this->upload($file));

        $this->assertSame(1, $import->created_count);
        $this->assertSame('Mat', ProductVariant::where('sku', 'S-1')->firstOrFail()->product->name);
    }

    public function test_wrong_or_unsafe_files_are_refused(): void
    {
        $this->actingAs($this->staff());
        $post = fn ($file) => $this->post('/admin/product-imports', ['file' => $file, 'mode' => 'upsert']);

        $post(UploadedFile::fake()->create('products.pdf', 10, 'application/pdf'))->assertSessionHasErrors('file');
        $post(UploadedFile::fake()->image('photo.xlsx'))->assertSessionHasErrors('file');
        $post(UploadedFile::fake()->createWithContent('latin.csv', "sku,product_name\nA,".mb_convert_encoding('Café', 'ISO-8859-1', 'UTF-8')."\n"))->assertSessionHasErrors('file');
        $post(UploadedFile::fake()->createWithContent('empty.csv', "sku,product_name\n"))->assertSessionHasErrors('file');
        $post(UploadedFile::fake()->create('big.csv', ProductImportService::MAX_KB + 1, 'text/csv'))->assertSessionHasErrors('file');

        $tooMany = "sku,price\n".implode("\n", array_map(fn ($i) => "S{$i},1", range(1, ProductImportService::MAX_ROWS + 1)));
        $post(UploadedFile::fake()->createWithContent('many.csv', $tooMany))->assertSessionHasErrors('file');

        $this->assertSame(0, ProductImport::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_an_import_runs_only_once(): void
    {
        Queue::fake();
        $import = $this->upload($this->csv(['A-1,Bike,,,Cardio,10,1,,']));
        $this->post("/admin/product-imports/{$import->id}/preview", ['mapping' => $import->mapping]);

        $this->post("/admin/product-imports/{$import->id}/run");
        $this->post("/admin/product-imports/{$import->id}/run")->assertSessionHas('error');

        Queue::assertPushed(RunProductImport::class, 1);
        $this->assertSame('queued', $import->fresh()->status);
        $this->get("/admin/product-imports/{$import->id}")->assertOk()->assertSee('Waiting to start');

        // A repeated job for a slice that already ran does nothing.
        app(ProductImportService::class)->run($import->id, 0);
        app(ProductImportService::class)->run($import->id, 0);
        $this->assertSame(1, ProductVariant::where('sku', 'A-1')->count());
        $this->assertSame('completed', $import->fresh()->status);
    }

    public function test_long_imports_continue_across_queue_jobs(): void
    {
        ProductImportService::$sliceSeconds = 0; // every row in its own job

        $import = $this->previewAndRun($this->upload($this->csv([
            'G-1,Gym rack,,,Cardio,100,1,Colour: Red,',
            'G-2,,,gym-rack,,110,1,Colour: Black,',
            'G-1,Gym rack,,,Cardio,999,1,,',
            'G-3,Gym rack,,,,120,1,Colour: red,',
        ])));

        $this->assertSame('completed', $import->status);
        $this->assertSame([3, 1], [$import->created_count, $import->duplicate_count]);
        $this->assertSame(1, Product::count());
        $this->assertSame(3, Product::first()->variants()->count());
        $this->assertSame(2, ProductAttribute::first()->values()->count()); // "Red" created once, "red" reused
    }

    public function test_export_matches_the_import_format_and_round_trips_unchanged(): void
    {
        $product = $this->product('Rower');
        $this->variant($product, ['sku' => 'ROW-1', 'price_minor' => 123450]);
        $this->actingAs($this->staff());

        $rows = $this->readDownload($this->get('/admin/products/export.xlsx')->assertOk(), 'xlsx');
        $this->assertSame('sku', $rows[0][0]);
        $this->assertSame(['ROW-1', 'Rower'], array_slice($rows[1], 0, 2));
        $this->assertSame('123.450', $rows[1][array_search('price', $rows[0], true)]);

        $csv = $this->get('/admin/products/export.csv')->assertOk()->streamedContent();
        $import = $this->previewAndRun($this->upload(UploadedFile::fake()->createWithContent('export.csv', $csv)));
        $this->assertSame(1, $import->unchanged_count);
        $this->assertSame(0, $import->failed_count);
    }

    public function test_order_staff_cannot_import_or_export(): void
    {
        $staff = $this->staff(Role::OrderStaff);

        $this->actingAs($staff)->get('/admin/product-imports')->assertForbidden();
        $this->actingAs($staff)->get('/admin/product-imports/template.csv')->assertForbidden();
        $this->actingAs($staff)->get('/admin/products/export.csv')->assertForbidden();
        $this->actingAs($staff)->post('/admin/product-imports', ['file' => $this->csv(['A,B,,,Cardio,1,1,,']), 'mode' => 'upsert'])->assertForbidden();
    }

    public function test_cancel_removes_the_file_and_old_imports_are_pruned(): void
    {
        $import = $this->upload($this->csv(['A-1,Bike,,,Cardio,10,1,,']));
        $this->delete("/admin/product-imports/{$import->id}")->assertRedirect('/admin/product-imports');
        Storage::disk('local')->assertMissing($import->path);

        $old = $this->upload($this->csv(['A-2,Bike,,,Cardio,10,1,,']));
        $old->forceFill(['created_at' => now()->subDays(31)])->save();
        $this->artisan('model:prune', ['--model' => [ProductImport::class]])->assertSuccessful();
        $this->assertNull($old->fresh());
        Storage::disk('local')->assertMissing($old->path);
    }

    public function test_import_pages_render(): void
    {
        $import = $this->previewAndRun($this->upload($this->csv(['A-1,Bike,دراجة,,Cardio,10,1,,'])));

        $this->get('/admin/product-imports')->assertOk()->assertSee('products.csv')->assertSee('Finished');
        $this->get("/admin/product-imports/{$import->id}?show=created")->assertOk()->assertSee('A-1');
        $this->get('/admin')->assertOk()->assertSee('Import products');
    }

    public function test_brand_column_is_matched_by_name_and_must_exist(): void
    {
        $brand = \App\Models\Brand::create(['name' => 'Axox', 'name_ar' => 'أكسوكس', 'slug' => 'axox']);
        $header = 'sku,product_name,category,brand,price';

        $this->previewAndRun($this->upload($this->csv(['B-1,Bike,Cardio,AXOX,10', 'B-2,Rower,Cardio,أكسوكس,10', 'B-3,Sled,Cardio,,10', 'B-4,Rack,Cardio,Unknown,10'], $header)));

        $brandOf = fn (string $sku) => ProductVariant::where('sku', $sku)->first()?->product->brand_id;
        $this->assertSame($brand->id, $brandOf('B-1'));
        $this->assertSame($brand->id, $brandOf('B-2'));
        $this->assertNull($brandOf('B-3'));
        $this->assertFalse(ProductVariant::where('sku', 'B-4')->exists());

        $rows = $this->readDownload($this->get('/admin/products/export.csv')->assertOk(), 'csv');
        $column = array_search('brand', $rows[0], true);
        $this->assertSame('Axox', $rows[1][$column]);
        $this->assertSame('10.000', $rows[1][array_search('price', $rows[0], true)]);
    }
}
