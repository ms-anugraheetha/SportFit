<x-admin-layout title="Import products" :subtitle="$import->original_name.' · '.number_format($import->total_rows).' rows · '.$import->mode_label">
    <x-slot name="actions">
        <a href="{{ route('admin.product-imports.index') }}" class="adm-btn adm-btn-secondary"><x-icon name="arrow" class="w-3.5 h-3.5 rotate-180" /> All imports</a>
        @unless ($import->isWorking())
            <form method="POST" action="{{ route('admin.product-imports.destroy', $import) }}"
                  onsubmit="return confirm('{{ $import->isFinished() ? 'Remove this import from the history? Products it saved stay.' : 'Cancel this import? Nothing has been saved.' }}')">
                @csrf @method('DELETE')
                <button type="submit" class="adm-btn adm-btn-danger">{{ $import->isFinished() ? 'Remove' : 'Cancel' }}</button>
            </form>
        @endunless
    </x-slot>

    {{-- Steps --}}
    @php
        $step = match ($import->status) { 'uploaded' => 2, 'previewed' => 3, default => 4 };
        $headers = $import->headers ?? [];
        $name = fn ($row) => $nameIndex !== null ? ($row->data[$nameIndex] ?? '') : '';
    @endphp
    <ol class="mb-6 grid grid-cols-2 sm:grid-cols-4 gap-2 text-xs font-semibold" aria-label="Import steps">
        @foreach (['Upload', 'Match columns', 'Preview', 'Import'] as $i => $label)
            <li class="rounded-md px-3 py-2 {{ $i + 1 < $step ? 'bg-ink/10 text-ink' : ($i + 1 === $step ? 'bg-ink text-white' : 'bg-white text-gray-500 border border-ink/10') }}" @if ($i + 1 === $step) aria-current="step" @endif>
                {{ $i + 1 }}. {{ $label }}
            </li>
        @endforeach
    </ol>

    @if ($import->status === 'uploaded')
        {{-- Step 2: column matching --}}
        <form method="POST" action="{{ route('admin.product-imports.preview', $import) }}" class="adm-card p-5 md:p-6"
              x-data="{ busy: false }" @submit="busy = true">
            @csrf
            <h2 class="text-lg font-semibold">Match the columns</h2>
            <p class="text-sm text-gray-500 mt-1 mb-4">Columns with the template's names were matched for you. Choose "Not used" for anything the import should ignore. Only SKU is required; a blank cell or an unused column leaves that value unchanged on existing products.</p>

            <div class="mb-5 max-w-md">
                <label for="mode" class="adm-label">What should the import do?</label>
                <select id="mode" name="mode" class="mt-1 w-full adm-input">
                    @foreach ($modes as $value => $label)
                        <option value="{{ $value }}" @selected($import->mode === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <table class="adm-table table-stack">
                <thead><tr><th>Field</th><th>Column in your file</th><th>What to enter</th></tr></thead>
                <tbody>
                    @foreach ($fields as $key => [$label, $help])
                        @php $current = old("mapping.$key", $import->mapping[$key] ?? ''); @endphp
                        <tr>
                            <td data-label="Field" class="font-medium whitespace-nowrap">
                                <label for="map-{{ $key }}">{{ $label }}</label>
                                @if ($key === 'sku')<span class="adm-badge adm-badge-bad ms-1">Required</span>@endif
                            </td>
                            <td data-label="Column">
                                <select id="map-{{ $key }}" name="mapping[{{ $key }}]" class="adm-input text-sm w-full sm:w-56">
                                    <option value="">— Not used —</option>
                                    @foreach ($headers as $index => $header)
                                        <option value="{{ $index }}" @selected((string) $current === (string) $index)>{{ $header }}</option>
                                    @endforeach
                                </select>
                                @error("mapping.$key")<p class="mt-1 text-xs text-brand-dark" role="alert">{{ $message }}</p>@enderror
                            </td>
                            <td data-label="Help" class="text-xs text-gray-500">{{ $help }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            @php $unused = array_diff(array_keys($headers), array_values($import->mapping ?? [])); @endphp
            @if ($unused)
                <p class="mt-4 text-sm text-gray-600">Not matched yet: {{ collect($unused)->map(fn ($i) => $headers[$i])->join(', ') }}.</p>
            @endif

            <div class="mt-6 flex flex-wrap gap-3">
                <button type="submit" class="adm-btn adm-btn-primary" :disabled="busy"><span x-text="busy ? 'Checking every row…' : 'Preview import'">Preview import</span></button>
            </div>
        </form>

    @elseif ($import->status === 'previewed')
        {{-- Step 3: preview --}}
        @php
            $writes = ($counts['create'] ?? 0) + ($counts['update'] ?? 0);
            $problems = ($counts['error'] ?? 0) + ($counts['duplicate'] ?? 0);
        @endphp
        <div class="grid gap-3 grid-cols-2 md:grid-cols-3 lg:grid-cols-6 mb-5">
            @foreach (['create' => 'New', 'update' => 'Updates', 'unchanged' => 'Unchanged', 'skipped' => 'Skipped', 'duplicate' => 'Duplicates', 'error' => 'Errors'] as $state => $label)
                <a href="{{ request()->fullUrlWithQuery(['show' => $state, 'page' => null]) }}" class="adm-card p-3 transition hover:border-ink/30 {{ $filter === $state ? 'ring-2 ring-ink' : '' }}">
                    <span class="block text-2xl font-extrabold tabular-nums">{{ number_format($counts[$state] ?? 0) }}</span>
                    <span class="text-sm text-gray-600">{{ $label }}</span>
                </a>
            @endforeach
        </div>

        <div class="adm-card p-5 md:p-6 mb-5">
            <p class="text-sm">
                <strong>Nothing has been saved yet.</strong>
                {{ number_format($writes) }} {{ $writes === 1 ? 'row' : 'rows' }} will be saved.
                @if ($problems) {{ number_format($problems) }} {{ $problems === 1 ? 'row has a problem and will not' : 'rows have problems and will not' }} be imported: download them, fix them and import that file afterwards. @endif
            </p>
            <div class="mt-4 flex flex-wrap items-center gap-3">
                <form method="POST" action="{{ route('admin.product-imports.run', $import) }}" x-data="{ busy: false }" @submit="busy = true">
                    @csrf
                    <button type="submit" class="adm-btn adm-btn-primary" :disabled="busy || {{ $writes === 0 ? 'true' : 'false' }}">Import {{ number_format($writes) }} {{ $writes === 1 ? 'row' : 'rows' }}</button>
                </form>
                <form method="POST" action="{{ route('admin.product-imports.remap', $import) }}">
                    @csrf
                    <button type="submit" class="adm-btn adm-btn-secondary">Change column matching</button>
                </form>
                @if ($problems)
                    <a href="{{ route('admin.product-imports.report', [$import, 'xlsx']) }}" class="adm-btn adm-btn-secondary"><x-icon name="download" class="w-4 h-4" /> Rows with problems (Excel)</a>
                    <a href="{{ route('admin.product-imports.report', [$import, 'csv']) }}" class="adm-link text-sm">CSV</a>
                @endif
            </div>
        </div>

    @elseif ($import->isWorking())
        {{-- Step 4: running --}}
        @php $percent = $import->total_rows ? min(100, (int) floor($import->processed_rows * 100 / $import->total_rows)) : 0; @endphp
        <div class="adm-card p-5 md:p-6" x-data x-init="setTimeout(() => window.location.reload(), 3000)" role="status" aria-live="polite">
            <h2 class="text-lg font-semibold">{{ $import->status === 'queued' ? 'Waiting to start…' : 'Importing…' }}</h2>
            <p class="text-sm text-gray-500 mt-1">{{ number_format($import->processed_rows) }} of {{ number_format($import->total_rows) }} rows done. This page refreshes by itself; you can also leave it and come back.</p>
            <div class="mt-4 h-3 rounded-full bg-sand overflow-hidden" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $percent }}" aria-label="Import progress">
                <div class="h-full bg-ink transition-all" style="width: {{ $percent }}%"></div>
            </div>
            @if ($import->status === 'queued' && $import->updated_at->lt(now()->subMinutes(2)))
                <p class="mt-4 adm-alert bg-amber-50 border-amber-500 text-amber-900">The import has not started after two minutes. Check that the queue worker is running.</p>
            @endif
        </div>

    @else
        {{-- Step 4: summary --}}
        @if ($import->status === 'failed')
            <div class="adm-alert bg-brand/5 border-brand text-brand-dark mb-4" role="alert">{{ $import->error_message ?: 'The import stopped before the end.' }}</div>
        @endif
        <div class="grid gap-3 grid-cols-2 md:grid-cols-3 lg:grid-cols-6 mb-5">
            @foreach (['created' => 'Created', 'updated' => 'Updated', 'unchanged' => 'Unchanged', 'skipped' => 'Skipped', 'duplicate' => 'Duplicates', 'failed' => 'Failed'] as $state => $label)
                <a href="{{ request()->fullUrlWithQuery(['show' => $state, 'page' => null]) }}" class="adm-card p-3 transition hover:border-ink/30 {{ $filter === $state ? 'ring-2 ring-ink' : '' }}">
                    <span class="block text-2xl font-extrabold tabular-nums">{{ number_format($import->{$state.'_count'}) }}</span>
                    <span class="text-sm text-gray-600">{{ $label }}</span>
                </a>
            @endforeach
        </div>
        <div class="adm-card p-5 md:p-6 mb-5 text-sm flex flex-wrap items-center gap-3">
            <span>Finished {{ $import->finished_at?->timezone(config('sportfit.display_timezone'))->format('j M Y, H:i') }}{{ $import->user ? ' by '.$import->user->name : '' }}.</span>
            @if ($import->failed_count + $import->duplicate_count > 0)
                <a href="{{ route('admin.product-imports.report', [$import, 'xlsx']) }}" class="adm-btn adm-btn-secondary"><x-icon name="download" class="w-4 h-4" /> Error report (Excel)</a>
                <a href="{{ route('admin.product-imports.report', [$import, 'csv']) }}" class="adm-link">CSV</a>
            @endif
            <a href="{{ route('admin.products.index') }}" class="adm-link">Go to products</a>
        </div>
    @endif

    @if ($rows)
        <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
            <h2 class="text-lg font-semibold">Rows @if ($filter)<span class="text-sm font-normal text-gray-500">({{ $filter }})</span>@endif</h2>
            @if ($filter)<a href="{{ request()->fullUrlWithQuery(['show' => null, 'page' => null]) }}" class="adm-link text-sm">Show all rows</a>@endif
        </div>
        <div class="adm-card overflow-x-auto">
            <table class="adm-table table-stack">
                <thead><tr><th>Row</th><th>SKU</th><th>Product</th><th>Result</th><th>Details</th></tr></thead>
                <tbody>
                    @forelse ($rows as $row)
                        <tr>
                            <td data-label="Row" class="tabular-nums">{{ $row->row_number }}</td>
                            <td data-label="SKU" class="font-mono text-xs break-all">{{ $row->sku ?: '—' }}</td>
                            <td data-label="Product">
                                @if ($row->product_id && $import->isFinished() && in_array($row->state, ['created', 'updated', 'unchanged'], true))
                                    <a href="{{ route('admin.products.edit', $row->product_id) }}" class="adm-link"><bdi>{{ $name($row) ?: 'Open product' }}</bdi></a>
                                @else
                                    <bdi>{{ $name($row) ?: '—' }}</bdi>
                                @endif
                            </td>
                            <td data-label="Result"><span class="adm-badge {{ \App\Models\ProductImportRow::BADGES[$row->state] ?? 'adm-badge-muted' }}">{{ ucfirst($row->state) }}</span></td>
                            <td data-label="Details" class="text-xs text-gray-600">
                                <div class="space-y-0.5">@foreach ($row->messages ?? [] as $message)<p><bdi>{{ $message }}</bdi></p>@endforeach</div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="p-6 text-center text-gray-500">No rows here.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $rows->links() }}</div>
    @endif
</x-admin-layout>
