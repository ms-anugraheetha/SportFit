<?php

namespace App\Services\ProductImport;

/** What one import row will do (preview) or did (import), with everything needed to apply it. */
final class RowPlan
{
    public const CREATE = 'create';
    public const UPDATE = 'update';
    public const UNCHANGED = 'unchanged';
    public const SKIPPED = 'skipped';
    public const DUPLICATE = 'duplicate';
    public const ERROR = 'error';

    /** @var list<string> problems that stop the row */
    public array $errors = [];

    /** @var list<string> information for the admin, the row still goes ahead */
    public array $notes = [];

    public ?string $sku = null;

    /** Existing variation being updated. */
    public ?int $variantId = null;

    /** Existing product the variation belongs to or joins (null: a new product is created). */
    public ?int $productId = null;

    /** Rows with the same key belong to one product. */
    public ?string $groupKey = null;

    /** Slug requested for a new product (else made from the name). */
    public ?string $slug = null;

    /** Product columns to write (only the ones given in the row). */
    public array $product = [];

    /** Variation columns to write (only the ones given in the row). */
    public array $variant = [];

    /**
     * Attribute values for the variation, or null when the row has no attributes cell (leave unchanged).
     *
     * @var list<array{attribute_id: int, value: string, id: ?int}>|null
     */
    public ?array $values = null;

    public function __construct(public string $action = self::CREATE)
    {
    }

    public function fail(string $message): self
    {
        $this->errors[] = $message;

        return $this;
    }

    /** The final action: any error turns it into "error". */
    public function action(): string
    {
        return $this->errors ? self::ERROR : $this->action;
    }

    public function messages(): array
    {
        // A row that will not be imported only lists what is wrong with it.
        return array_values($this->errors ?: $this->notes);
    }

    public function writes(): bool
    {
        return in_array($this->action(), [self::CREATE, self::UPDATE], true);
    }
}
