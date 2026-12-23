<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One data row of an import file: its original cells, the previewed action and the final outcome. */
class ProductImportRow extends Model
{
    public $timestamps = false;

    /** Preview actions and import outcomes, with the badge style used for each. */
    public const BADGES = [
        'create' => 'adm-badge-ok', 'created' => 'adm-badge-ok',
        'update' => 'adm-badge-ink', 'updated' => 'adm-badge-ink',
        'unchanged' => 'adm-badge-muted', 'skipped' => 'adm-badge-muted',
        'duplicate' => 'adm-badge-warn',
        'error' => 'adm-badge-bad', 'failed' => 'adm-badge-bad',
    ];

    protected $fillable = ['product_import_id', 'row_number', 'sku', 'action', 'outcome', 'messages', 'data', 'product_id'];

    protected function casts(): array
    {
        return ['messages' => 'array', 'data' => 'array'];
    }

    public function import(): BelongsTo
    {
        return $this->belongsTo(ProductImport::class, 'product_import_id');
    }

    /** The outcome once imported, otherwise the previewed action. */
    public function getStateAttribute(): string
    {
        return $this->outcome ?? $this->action;
    }
}
