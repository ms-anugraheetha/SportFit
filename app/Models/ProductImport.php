<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

/** One uploaded CSV / Excel file of products, from upload through preview to the finished import. */
class ProductImport extends Model
{
    use Prunable;

    public const MODES = [
        'upsert' => 'Create new and update existing',
        'create' => 'Create new only (existing SKUs are skipped)',
        'update' => 'Update existing only (new SKUs are skipped)',
    ];

    /** Uploaded files and row details are kept this long, then removed by `model:prune`. */
    public const KEEP_DAYS = 30;

    /** Private disk for uploaded files (config sportfit.imports.disk): never the public disk. */
    public static function disk(): string
    {
        return (string) config('sportfit.imports.disk', 'local');
    }

    protected $fillable = [
        'user_id', 'original_name', 'path', 'format', 'mode', 'status', 'headers', 'mapping', 'total_rows',
        'processed_rows', 'created_count', 'updated_count', 'unchanged_count', 'skipped_count', 'failed_count',
        'duplicate_count', 'cursor', 'batch', 'state', 'error_message', 'started_at', 'finished_at',
    ];

    protected function casts(): array
    {
        return [
            'headers' => 'array',
            'mapping' => 'array',
            'state' => 'array',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function rows(): HasMany
    {
        return $this->hasMany(ProductImportRow::class)->orderBy('row_number');
    }

    public function isFinished(): bool
    {
        return in_array($this->status, ['completed', 'failed'], true);
    }

    public function isWorking(): bool
    {
        return in_array($this->status, ['queued', 'running'], true);
    }

    public function getModeLabelAttribute(): string
    {
        return self::MODES[$this->mode] ?? $this->mode;
    }

    public function prunable(): Builder
    {
        return static::where('created_at', '<', now()->subDays(self::KEEP_DAYS))
            ->whereNotIn('status', ['queued', 'running']);
    }

    protected function pruning(): void
    {
        $this->deleteFile();
    }

    public function deleteFile(): void
    {
        if ($this->path) {
            Storage::disk(self::disk())->delete($this->path);
        }
    }
}
