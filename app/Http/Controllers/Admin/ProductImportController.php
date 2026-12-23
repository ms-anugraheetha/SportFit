<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProductImport;
use App\Services\ProductImport\ImportColumns;
use App\Services\ProductImport\ProductImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Bulk product import screens: upload, column mapping, preview, progress, summary and downloads. */
class ProductImportController extends Controller
{
    public function __construct(private readonly ProductImportService $imports)
    {
    }

    public function index(): View
    {
        return view('admin.product-imports.index', [
            'imports' => ProductImport::with('user')->latest('id')->paginate(15),
            'modes' => ProductImport::MODES,
            'maxRows' => ProductImportService::MAX_ROWS,
            'maxMb' => ProductImportService::MAX_KB / 1024,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'file' => ['required', 'file', 'max:'.ProductImportService::MAX_KB, 'extensions:csv,txt,xlsx',
                'mimetypes:text/csv,text/plain,application/csv,text/x-csv,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/zip,application/octet-stream'],
            'mode' => ['required', Rule::in(array_keys(ProductImport::MODES))],
        ], [
            'file.extensions' => 'Upload a .csv or .xlsx file.',
            'file.mimetypes' => 'Upload a .csv or .xlsx file.',
            'file.max' => 'The file is larger than '.(ProductImportService::MAX_KB / 1024).' MB.',
        ]);

        $import = $this->imports->upload($data['file'], $data['mode'], $request->user());

        return redirect()->route('admin.product-imports.show', $import)
            ->with('success', number_format($import->total_rows).' rows found. Check the column matching, then preview.');
    }

    public function show(Request $request, ProductImport $import): View
    {
        $filter = $request->query('show');
        $column = $import->isFinished() ? 'outcome' : 'action';
        $counts = $import->rows()->reorder()->selectRaw("{$column} as state, count(*) as total")->groupBy($column)->pluck('total', 'state')->all();

        $rows = in_array($import->status, ['previewed', 'completed', 'failed'], true)
            ? $import->rows()
                ->when($filter && array_key_exists($filter, $counts), fn ($q) => $q->where($column, $filter))
                ->paginate(50)->withQueryString()
            : null;

        return view('admin.product-imports.show', [
            'import' => $import,
            'fields' => ImportColumns::FIELDS,
            'counts' => $counts,
            'rows' => $rows,
            'filter' => $filter,
            'modes' => ProductImport::MODES,
            'skuIndex' => $import->mapping['sku'] ?? null,
            'nameIndex' => $import->mapping['product_name'] ?? null,
        ]);
    }

    public function preview(Request $request, ProductImport $import): RedirectResponse
    {
        $data = $request->validate([
            'mapping' => ['required', 'array'],
            'mapping.*' => ['nullable', 'integer', 'min:0'],
            'mode' => ['nullable', Rule::in(array_keys(ProductImport::MODES))],
        ]);

        $this->imports->preview($import, $data['mapping'], $data['mode'] ?? null);

        return redirect()->route('admin.product-imports.show', $import)
            ->with('success', 'Preview ready. Nothing has been saved yet.');
    }

    /** Back to column matching from the preview. */
    public function remap(ProductImport $import): RedirectResponse
    {
        abort_unless($import->status === 'previewed', 409);
        $import->rows()->delete();
        $import->update(['status' => 'uploaded']);

        return redirect()->route('admin.product-imports.show', $import);
    }

    public function run(ProductImport $import): RedirectResponse
    {
        if (! $this->imports->start($import)) {
            return redirect()->route('admin.product-imports.show', $import)->with('error', 'This import has already started.');
        }

        return redirect()->route('admin.product-imports.show', $import)->with('success', 'Import started.');
    }

    /** Cancel before it runs, or remove an old import and its file. Products already imported stay. */
    public function destroy(ProductImport $import): RedirectResponse
    {
        abort_if($import->isWorking(), 409, 'The import is running.');

        $import->deleteFile();
        $import->delete();

        return redirect()->route('admin.product-imports.index')->with('success', 'Import removed. Products it saved are not affected.');
    }

    public function report(ProductImport $import, string $format): BinaryFileResponse
    {
        $name = pathinfo($import->original_name, PATHINFO_FILENAME);

        return $this->download($this->imports->errorReport($import, $format), "rows-to-fix-{$import->id}-".str($name)->slug()->limit(40, '').".{$format}");
    }

    public function template(string $format): BinaryFileResponse
    {
        return $this->download($this->imports->template($format), "sportfit-product-import-template.{$format}");
    }

    public function export(string $format): BinaryFileResponse
    {
        return $this->download($this->imports->export($format), 'sportfit-products-'.now()->format('Y-m-d').".{$format}");
    }

    private function download(string $path, string $name): BinaryFileResponse
    {
        $type = str_ends_with($name, '.xlsx')
            ? 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
            : 'text/csv; charset=UTF-8';

        return response()->download($path, $name, ['Content-Type' => $type])->deleteFileAfterSend();
    }
}
