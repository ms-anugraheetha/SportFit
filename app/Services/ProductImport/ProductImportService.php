<?php

namespace App\Services\ProductImport;

use App\Jobs\RunProductImport;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductAttributeValue;
use App\Models\ProductImport;
use App\Models\ProductImportRow;
use App\Models\ProductVariant;
use App\Models\User;
use App\Support\Money;
use App\Support\Slug;
use App\Support\StorefrontCache;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Bulk product import from CSV / Excel: upload -> map columns -> preview (nothing saved) -> import
 * (queued) -> summary and error report. Also builds the templates and the product export.
 */
class ProductImportService
{
    public const MAX_ROWS = 5000;
    public const MAX_KB = 5120;

    /** Seconds of work per queued job before it hands over to the next one (the queue's retry_after is 90). */
    public static int $sliceSeconds = 45;

    /** Store the upload privately, read its header and count its rows. */
    public function upload(UploadedFile $file, string $mode, User $user): ProductImport
    {
        $format = strtolower($file->getClientOriginalExtension()) === 'xlsx' ? 'xlsx' : 'csv';

        if ($problem = SpreadsheetFile::contentProblem($file->getRealPath(), $format)) {
            throw ValidationException::withMessages(['file' => $problem]);
        }

        $path = $file->storeAs('imports', Str::uuid().'.'.$format, ProductImport::disk());
        // Read the upload's own temp file: the stored copy may be on R2, which has no local path.
        $absolute = $file->getRealPath();

        try {
            $headers = null;
            $count = 0;
            foreach (SpreadsheetFile::rows($absolute, $format) as $cells) {
                if ($headers === null) {
                    $headers = $cells;

                    continue;
                }
                if (! RowPlanner::isBlank($cells) && ++$count > self::MAX_ROWS) {
                    break;
                }
            }
        } catch (Throwable $e) {
            Storage::disk(ProductImport::disk())->delete($path);
            Log::warning('Product import file could not be read', ['error' => $e->getMessage()]);

            throw ValidationException::withMessages(['file' => 'The file could not be read. Check it opens in Excel and save it again as .xlsx or CSV UTF-8.']);
        }

        $problem = match (true) {
            $headers === null || RowPlanner::isBlank($headers) => 'The first row must hold the column names (download a template to see them).',
            $count === 0 => 'The file has a header row but no products.',
            $count > self::MAX_ROWS => 'The file has more than '.number_format(self::MAX_ROWS).' rows. Split it into smaller files.',
            default => null,
        };
        if ($problem) {
            Storage::disk(ProductImport::disk())->delete($path);

            throw ValidationException::withMessages(['file' => $problem]);
        }

        $headers = array_map(fn ($h, $i) => $h !== '' ? mb_substr($h, 0, 100) : 'Column '.($i + 1), $headers, array_keys($headers));

        return ProductImport::create([
            'user_id' => $user->id,
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
            'path' => $path,
            'format' => $format,
            'mode' => array_key_exists($mode, ProductImport::MODES) ? $mode : 'upsert',
            'status' => 'uploaded',
            'headers' => $headers,
            'mapping' => ImportColumns::guessMapping($headers),
            'total_rows' => $count,
        ]);
    }

    /**
     * Check the mapping, then plan every row without saving any product.
     *
     * @param  array<string, mixed>  $mapping  field key => column index ('' = not used)
     */
    public function preview(ProductImport $import, array $mapping, ?string $mode = null): void
    {
        abort_unless(in_array($import->status, ['uploaded', 'previewed'], true), 409, 'This import has already started.');

        $clean = [];
        foreach (ImportColumns::keys() as $key) {
            $value = $mapping[$key] ?? '';
            if ($value === '' || $value === null) {
                continue;
            }
            if (! ctype_digit((string) $value) || (int) $value >= count($import->headers)) {
                throw ValidationException::withMessages(["mapping.$key" => 'Choose a column from the file.']);
            }
            $clean[$key] = (int) $value;
        }
        if (! isset($clean['sku'])) {
            throw ValidationException::withMessages(['mapping.sku' => 'Choose the column that holds the SKU.']);
        }
        $repeated = array_diff_key($clean, array_unique($clean));
        if ($repeated) {
            $key = array_key_first($repeated);
            throw ValidationException::withMessages(["mapping.$key" => 'Each file column can be used for one field only.']);
        }

        $mode = $mode !== null && array_key_exists($mode, ProductImport::MODES) ? $mode : $import->mode;
        $planner = new RowPlanner($mode, $clean);
        $rows = [];

        foreach ($this->dataRows($import) as $line => $cells) {
            $plan = $planner->plan($line, $cells);
            $rows[] = [
                'product_import_id' => $import->id,
                'row_number' => $line,
                'sku' => $plan->sku !== null ? mb_substr($plan->sku, 0, 120) : null,
                'action' => $plan->action(),
                'outcome' => null,
                'messages' => json_encode($plan->messages(), JSON_UNESCAPED_UNICODE),
                'data' => json_encode(array_values($cells), JSON_UNESCAPED_UNICODE),
                'product_id' => $plan->productId,
            ];
        }

        DB::transaction(function () use ($import, $clean, $mode, $rows) {
            $import->rows()->delete();
            foreach (array_chunk($rows, 500) as $chunk) {
                ProductImportRow::insert($chunk);
            }
            $import->update(['mapping' => $clean, 'mode' => $mode, 'status' => 'previewed']);
        });
    }

    /** Queue the import. Only a previewed import can start, and only once. */
    public function start(ProductImport $import): bool
    {
        $claimed = ProductImport::whereKey($import->id)->where('status', 'previewed')
            ->update(['status' => 'queued', 'cursor' => 0, 'batch' => 0, 'state' => null, 'processed_rows' => 0]);
        if ($claimed) {
            RunProductImport::dispatch($import->id, 0);
        }

        return (bool) $claimed;
    }

    /**
     * Run by the queue worker, in slices of about SLICE_SECONDS so no job outlives the queue's retry
     * window; each slice queues the next. Each row is saved in its own transaction.
     */
    public function run(int $importId, int $batch = 0): void
    {
        // Claim this slice: a repeated or stale job matches nothing and stops.
        $claimed = ProductImport::whereKey($importId)->where('batch', $batch)->whereIn('status', ['queued', 'running'])
            ->update(['status' => 'running', 'batch' => $batch + 1]);
        if (! $claimed) {
            return;
        }

        $import = ProductImport::findOrFail($importId);
        $import->started_at ??= now();
        $counts = [
            'created' => $import->created_count, 'updated' => $import->updated_count, 'unchanged' => $import->unchanged_count,
            'skipped' => $import->skipped_count, 'failed' => $import->failed_count, 'duplicate' => $import->duplicate_count,
        ];
        $processed = $import->processed_rows;
        $cursor = $import->cursor;
        $deadline = microtime(true) + static::$sliceSeconds;
        $sliceRows = 0;

        try {
            $planner = new RowPlanner($import->mode, $import->mapping ?? []);
            $planner->restore($import->state);

            foreach ($this->dataRows($import) as $line => $cells) {
                if ($line <= $cursor) {
                    continue;
                }
                if ($sliceRows > 0 && microtime(true) > $deadline) { // at least one row per slice, so it always moves on
                    $import->update(['cursor' => $cursor, 'processed_rows' => $processed, 'state' => $planner->state()] + $this->countColumns($counts));
                    RunProductImport::dispatch($importId, $batch + 1);

                    return;
                }

                $plan = $planner->plan($line, $cells);
                [$outcome, $productId] = $this->apply($plan, $planner);
                $counts[$outcome]++;

                ProductImportRow::updateOrCreate(
                    ['product_import_id' => $import->id, 'row_number' => $line],
                    [
                        'sku' => $plan->sku !== null ? mb_substr($plan->sku, 0, 120) : null,
                        'action' => $plan->action(),
                        'outcome' => $outcome,
                        'messages' => $plan->messages(),
                        'data' => array_values($cells),
                        'product_id' => $productId,
                    ],
                );
                $cursor = $line;
                $sliceRows++;

                if (++$processed % 50 === 0) {
                    $import->update(['processed_rows' => $processed, 'cursor' => $cursor] + $this->countColumns($counts));
                }
            }

            $import->update([
                'status' => 'completed', 'processed_rows' => $processed, 'cursor' => $cursor, 'state' => null, 'finished_at' => now(),
            ] + $this->countColumns($counts));
        } catch (Throwable $e) {
            Log::error('Product import stopped', ['import' => $importId, 'error' => $e->getMessage()]);
            report($e);
            $import->update([
                'status' => 'failed',
                'finished_at' => now(),
                'processed_rows' => $processed,
                'cursor' => $cursor,
                'state' => null,
                'error_message' => 'The import stopped unexpectedly. Rows listed as created or updated were saved; the rest were not. Fix the file and import it again (saved rows will show as unchanged).',
            ] + $this->countColumns($counts));
        } finally {
            StorefrontCache::flush();
        }
    }

    /**
     * Save one planned row.
     *
     * @return array{0: string, 1: ?int} outcome and product id
     */
    private function apply(RowPlan $plan, RowPlanner $planner): array
    {
        $action = $plan->action();

        if (! $plan->writes()) {
            $outcome = match ($action) {
                RowPlan::ERROR => 'failed',
                RowPlan::DUPLICATE => 'duplicate',
                RowPlan::SKIPPED => 'skipped',
                default => 'unchanged',
            };
            if ($action === RowPlan::ERROR) {
                $planner->productFailed($plan->groupKey);
            }

            return [$outcome, $plan->productId];
        }

        try {
            $productId = DB::transaction(function () use ($plan, $planner) {
                $product = $plan->productId ? Product::lockForUpdate()->findOrFail($plan->productId) : null;

                if (! $product) {
                    $product = Product::create($plan->product + [
                        'slug' => Slug::unique(Product::class, $plan->slug ?? $plan->product['name']),
                    ]);
                } elseif ($plan->product) {
                    $product->update($plan->product);
                }

                $valueIds = $plan->values === null ? null : array_map(fn ($value) => $value['id'] ?? $this->createValue($value, $planner), $plan->values);

                if ($plan->variantId) {
                    $variant = ProductVariant::lockForUpdate()->findOrFail($plan->variantId);
                    if (isset($plan->variant['stock_quantity']) && $plan->variant['stock_quantity'] < $variant->reserved_quantity) {
                        throw ValidationException::withMessages(['stock' => "Stock cannot be lower than the {$variant->reserved_quantity} units reserved by open orders."]);
                    }
                    $variant->update($plan->variant);
                } else {
                    $variant = $product->variants()->create($plan->variant + ['sku' => $plan->sku]);
                }
                if ($valueIds !== null) {
                    $variant->attributeValues()->sync($valueIds);
                }

                return $product->id;
            });
        } catch (ValidationException $e) {
            $plan->fail(collect($e->errors())->flatten()->first());
            $planner->productFailed($plan->groupKey);

            return ['failed', $plan->productId];
        } catch (QueryException $e) {
            Log::warning('Product import row failed', ['sku' => $plan->sku, 'error' => $e->getMessage()]);
            $plan->fail('Could not be saved: the SKU or product slug was taken by another change at the same time. Import the file again.');
            $planner->productFailed($plan->groupKey);

            return ['failed', $plan->productId];
        }

        if (! $plan->productId) {
            $planner->productSaved($plan->groupKey, $productId);
        }

        return [$plan->variantId ? 'updated' : 'created', $productId];
    }

    private function createValue(array $value, RowPlanner $planner): int
    {
        $existing = ProductAttributeValue::where('product_attribute_id', $value['attribute_id'])
            ->whereRaw('lower(value) = ?', [mb_strtolower($value['value'])])->first();

        $model = $existing ?? ProductAttributeValue::create([
            'product_attribute_id' => $value['attribute_id'],
            'value' => $value['value'],
            'sort_order' => (int) ProductAttributeValue::where('product_attribute_id', $value['attribute_id'])->max('sort_order') + 1,
        ]);
        $planner->valueSaved($value['attribute_id'], $value['value'], $model->id);

        return $model->id;
    }

    /** Non-blank data rows (header skipped), keyed by line number. */
    private function dataRows(ProductImport $import): \Generator
    {
        $disk = Storage::disk(ProductImport::disk());
        if (! $import->path || ! $disk->exists($import->path)) {
            throw new \RuntimeException('The uploaded file is no longer available. Upload it again.');
        }

        // A local disk is read in place. A cloud disk (R2 on Railway, where the worker cannot see the
        // web container's files) is copied to a temp file first, removed again when reading stops.
        $base = $temp = null;
        if (config('filesystems.disks.'.ProductImport::disk().'.driver') === 'local') {
            $path = $disk->path($import->path);
        } else {
            $base = tempnam(sys_get_temp_dir(), 'import');
            $temp = $base.'.'.$import->format;
            $in = $disk->readStream($import->path);
            $out = fopen($temp, 'wb');
            stream_copy_to_stream($in, $out);
            fclose($out);
            if (is_resource($in)) {
                fclose($in);
            }
            $path = $temp;
        }

        try {
            $width = count($import->headers ?? []);
            foreach (SpreadsheetFile::rows($path, $import->format) as $line => $cells) {
                if ($line === 1 || RowPlanner::isBlank($cells)) {
                    continue;
                }
                yield $line => array_slice(array_pad($cells, $width, ''), 0, max($width, 1));
            }
        } finally {
            if ($temp !== null) {
                @unlink($temp);
                @unlink($base);
            }
        }
    }

    private function countColumns(array $counts): array
    {
        return [
            'created_count' => $counts['created'], 'updated_count' => $counts['updated'],
            'unchanged_count' => $counts['unchanged'], 'skipped_count' => $counts['skipped'],
            'failed_count' => $counts['failed'], 'duplicate_count' => $counts['duplicate'],
        ];
    }

    // ---- Files to download ---------------------------------------------------------------

    /** Rows that need fixing, with the original cells plus Row, Result and Problem columns. Returns a temp file path. */
    public function errorReport(ProductImport $import, string $format): string
    {
        $finished = $import->status === 'completed' || $import->status === 'failed';
        $states = $finished ? ['failed', 'duplicate'] : ['error', 'duplicate'];
        $column = $finished ? 'outcome' : 'action';
        $width = count($import->headers ?? []);

        $rows = [array_merge(['Row', 'Result', 'Problem'], $import->headers ?? [])];
        $import->rows()->whereIn($column, $states)->chunk(500, function ($chunk) use (&$rows, $column, $width) {
            foreach ($chunk as $row) {
                $rows[] = array_merge(
                    [(string) $row->row_number, ucfirst($row->{$column}), implode(' ', $row->messages ?? [])],
                    array_slice(array_pad($row->data ?? [], $width, ''), 0, $width),
                );
            }
        });

        return $this->writeTemp($format, ['Rows to fix' => $rows]);
    }

    /** Empty template with example rows; the Excel version adds instructions and the current categories and attributes. */
    public function template(string $format): string
    {
        $headers = ImportColumns::keys();
        $example = fn (array $values) => array_map(fn ($key) => $values[$key] ?? '', $headers);
        $category = Category::orderBy('sort_order')->orderBy('name')->value('name') ?? 'Cardio';

        $sheets = ['Products' => [
            $headers,
            $example(['sku' => 'TRD-1000-BLK', 'product_name' => 'Example treadmill', 'product_name_ar' => 'جهاز مشي', 'product_slug' => 'example-treadmill', 'category' => $category, 'short_description' => 'Folding home treadmill.', 'price' => '450.000', 'stock' => '5', 'attributes' => 'Colour: Black', 'available' => 'yes', 'visible' => 'no']),
            $example(['sku' => 'TRD-1000-WHT', 'product_slug' => 'example-treadmill', 'price' => '455.000', 'stock' => '2', 'attributes' => 'Colour: White']),
        ]];

        if ($format === 'xlsx') {
            $sheets['Instructions'] = array_merge(
                [['Column', 'What to enter']],
                array_map(fn ($key) => [$key, ImportColumns::FIELDS[$key][1]], $headers),
                [[], ['Rules', '']],
                array_map(fn ($rule) => ['', $rule], [
                    'One row per variation. The SKU decides: an existing SKU updates that variation, a new SKU creates one.',
                    'On update, a blank cell leaves the current value unchanged. Import cannot clear a value: do that on the product page.',
                    'Rows of new SKUs with the same product_slug (or the same product name when the slug is blank) become variations of one product. The first of those rows gives the product details.',
                    'The example rows show one new product in two colours. A quick price or stock update only needs the sku column plus the columns to change.',
                    'Images are not imported: add them on each product page.',
                    'Delete the example rows before importing. Keep the header row.',
                ]),
            );
            $sheets['Categories'] = array_merge([['Category name', 'Slug', 'Use in the category column']], Category::tree()
                ->flatMap(fn ($c) => collect([$c])->merge($c->children->each->setRelation('parent', $c)))
                ->map(fn ($c) => [$c->name, $c->slug, $c->full_name])->all());
            $sheets['Brands'] = array_merge([['Brand', 'Arabic name']], Brand::orderBy('name')->get()->map(fn ($b) => [$b->name, (string) $b->name_ar])->all());
            $sheets['Attributes'] = array_merge([['Attribute', 'Existing values']], ProductAttribute::with('values')->orderBy('name')->get()->map(fn ($a) => [$a->name, $a->values->pluck('value')->join(', ')])->all());
        }

        return $this->writeTemp($format, $sheets);
    }

    /** Every product variation (deleted ones excluded), in the import format, for export -> edit -> re-import. */
    public function export(string $format): string
    {
        $rows = [ImportColumns::keys()];
        $yesNo = fn ($value) => $value ? 'yes' : 'no';

        ProductVariant::query()
            ->whereHas('product')
            ->with(['product.category.parent', 'product.brand', 'attributeValues.attribute'])
            ->orderBy('product_id')->orderBy('id')
            ->chunk(500, function ($variants) use (&$rows, $yesNo) {
                foreach ($variants as $variant) {
                    $p = $variant->product;
                    $rows[] = [
                        (string) $variant->sku, (string) $p->name, (string) $p->name_ar, (string) $p->slug, (string) $p->category?->full_name, (string) $p->brand?->name,
                        (string) $p->short_description, (string) $p->short_description_ar, (string) $p->description, (string) $p->description_ar,
                        Money::toInput($variant->price_minor), (string) $variant->stock_quantity, (string) $variant->low_stock_threshold,
                        $variant->attributeValues->sortBy('product_attribute_id')->map(fn ($v) => $v->attribute?->name.': '.$v->value)->join(' | '),
                        $yesNo($variant->is_active), $yesNo($p->is_available), $yesNo(! $p->is_hidden), $yesNo($p->featured),
                        $yesNo($p->best_seller), $yesNo($p->new_arrival), (string) $p->dispatch_time, (string) $p->meta_title, (string) $p->meta_description,
                    ];
                }
            });

        return $this->writeTemp($format, ['Products' => $rows]);
    }

    private function writeTemp(string $format, array $sheets): string
    {
        $base = tempnam(sys_get_temp_dir(), 'sf-import-');
        @unlink($base);
        $path = $base.'.'.$format;
        SpreadsheetFile::write($path, $format, $sheets);

        return $path;
    }
}
