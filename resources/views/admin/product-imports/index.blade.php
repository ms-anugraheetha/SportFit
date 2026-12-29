<x-admin-layout title="Import products" subtitle="Create or update products from a CSV or Excel file. SKU decides which product a row belongs to.">
    <x-slot name="actions">
        <a href="{{ route('admin.products.index') }}" class="adm-btn adm-btn-secondary"><x-icon name="arrow" class="w-3.5 h-3.5 rotate-180" /> All products</a>
    </x-slot>

    <div class="grid gap-6 lg:grid-cols-3 mb-8">
        <section class="adm-card p-5 md:p-6 lg:col-span-2">
            <h2 class="text-lg font-semibold">1. Upload a file</h2>
            <p class="text-sm text-gray-500 mt-1 mb-4">.xlsx or .csv, up to {{ $maxMb }} MB and {{ number_format($maxRows) }} rows. Nothing is saved until you have checked the preview.</p>

            <form method="POST" action="{{ route('admin.product-imports.store') }}" enctype="multipart/form-data" class="space-y-4"
                  x-data="{ name: '', busy: false }" @submit="busy = true">
                @csrf
                <div>
                    <label for="file" class="adm-label">File</label>
                    <input id="file" name="file" type="file" required accept=".csv,.xlsx,text/csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
                           class="mt-1 block w-full text-sm file:me-3 file:min-h-[2.75rem] file:rounded-md file:border file:border-ink/15 file:bg-white file:px-4 file:text-sm file:font-semibold file:text-ink hover:file:bg-sand" @change="name = $event.target.files.length ? $event.target.files[0].name : ''">
                    @error('file')<p class="mt-1 text-sm text-brand-dark" role="alert">{{ $message }}</p>@enderror
                </div>

                <fieldset>
                    <legend class="adm-label">What should the import do?</legend>
                    <div class="mt-2 space-y-2 text-sm">
                        @foreach ($modes as $value => $label)
                            <label class="flex items-start gap-2 min-h-[2.75rem] md:min-h-0">
                                <input type="radio" name="mode" value="{{ $value }}" class="mt-0.5 adm-check rounded-full" @checked(old('mode', 'upsert') === $value)>
                                <span>{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>

                <button type="submit" class="adm-btn adm-btn-primary" :disabled="busy"><x-icon name="upload" class="w-4 h-4" /> <span x-text="busy ? 'Reading file…' : 'Upload and match columns'">Upload and match columns</span></button>
            </form>
        </section>

        <aside class="adm-card p-5 md:p-6 text-sm">
            <h2 class="text-lg font-semibold mb-2">Templates and export</h2>
            <p class="text-gray-600 mb-3">Start from a template, or export your products, change them in Excel and import the file back.</p>
            <ul class="space-y-2">
                <li><a href="{{ route('admin.product-imports.template', 'xlsx') }}" class="adm-link inline-flex items-center gap-2 min-h-[2.75rem] md:min-h-0"><x-icon name="download" class="w-4 h-4" /> Excel template (with instructions)</a></li>
                <li><a href="{{ route('admin.product-imports.template', 'csv') }}" class="adm-link inline-flex items-center gap-2 min-h-[2.75rem] md:min-h-0"><x-icon name="download" class="w-4 h-4" /> CSV template</a></li>
                <li><a href="{{ route('admin.products.export', 'xlsx') }}" class="adm-link inline-flex items-center gap-2 min-h-[2.75rem] md:min-h-0"><x-icon name="download" class="w-4 h-4" /> Export all products (Excel)</a></li>
                <li><a href="{{ route('admin.products.export', 'csv') }}" class="adm-link inline-flex items-center gap-2 min-h-[2.75rem] md:min-h-0"><x-icon name="download" class="w-4 h-4" /> Export all products (CSV)</a></li>
            </ul>
            <h3 class="font-semibold mt-5 mb-1">Good to know</h3>
            <ul class="list-disc ps-5 space-y-1 text-gray-600">
                <li>One row per variation. An existing SKU updates it; a new SKU creates it.</li>
                <li>A blank cell leaves the current value unchanged.</li>
                <li>Arabic text works in both formats. For CSV, save as "CSV UTF-8" in Excel.</li>
                <li>Categories, subcategories, brands and attributes must exist first. For a subcategory, use its name or "Main > Sub" (for example Cardio > Treadmills). New attribute values (for example a new colour) are added.</li>
                <li>Images are added on each product's page.</li>
            </ul>
        </aside>
    </div>

    <h2 class="text-lg font-semibold mb-3">Recent imports</h2>
    <div class="adm-card overflow-x-auto">
        <table class="adm-table table-stack">
            <thead><tr><th>File</th><th>By</th><th>Started</th><th>Rows</th><th>Result</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @forelse ($imports as $import)
                    <tr>
                        <td data-label="File"><a href="{{ route('admin.product-imports.show', $import) }}" class="adm-link break-all">{{ $import->original_name }}</a></td>
                        <td data-label="By">{{ $import->user?->name ?? '—' }}</td>
                        <td data-label="Started" class="whitespace-nowrap">{{ $import->created_at->timezone(config('sportfit.display_timezone'))->format('j M Y, H:i') }}</td>
                        <td data-label="Rows">{{ number_format($import->total_rows) }}</td>
                        <td data-label="Result" class="text-xs">
                            @if ($import->isFinished())
                                {{ $import->created_count }} created · {{ $import->updated_count }} updated · {{ $import->failed_count }} failed
                            @else
                                —
                            @endif
                        </td>
                        <td data-label="Status">@include('admin.product-imports._status', ['import' => $import])</td>
                        <td data-label="" class="text-end"><a href="{{ route('admin.product-imports.show', $import) }}" class="adm-btn adm-btn-secondary adm-btn-sm">Open</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="p-6 text-center text-gray-500">No imports yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $imports->links() }}</div>
    <p class="mt-3 text-xs text-gray-500">Uploaded files and row details are removed automatically after {{ \App\Models\ProductImport::KEEP_DAYS }} days.</p>
</x-admin-layout>
