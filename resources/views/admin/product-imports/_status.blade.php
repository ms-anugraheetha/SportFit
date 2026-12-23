@php
    [$label, $tone] = match ($import->status) {
        'uploaded' => ['Match columns', 'adm-badge-warn'],
        'previewed' => ['Ready to import', 'adm-badge-warn'],
        'queued' => ['Waiting to start', 'adm-badge-muted'],
        'running' => ['Importing', 'adm-badge-ink'],
        'completed' => [$import->failed_count ? 'Finished with problems' : 'Finished', $import->failed_count ? 'adm-badge-warn' : 'adm-badge-ok'],
        'failed' => ['Stopped', 'adm-badge-bad'],
        default => [ucfirst($import->status), 'adm-badge-muted'],
    };
@endphp
<span class="adm-badge {{ $tone }}">{{ $label }}</span>
