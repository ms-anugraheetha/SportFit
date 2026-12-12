<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedAttributes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;

/** Editable support pages (Delivery, Installation, Warranty, FAQs, About). */
class Page extends Model
{
    use HasFactory, HasLocalizedAttributes;

    /** The fixed set of pages: slug => English title. The Owner edits them; none can be added or deleted. */
    public const SLUGS = [
        'delivery' => 'Delivery',
        'installation' => 'Installation',
        'warranty' => 'Warranty',
        'faqs' => 'FAQs',
        'about' => 'About',
    ];

    protected $fillable = ['title', 'title_ar', 'slug', 'content', 'content_ar', 'status', 'meta_title', 'meta_description'];

    public function scopePublished($query)
    {
        return $query->where('status', 'published');
    }

    /** Plain text from the Owner, shown as safe paragraphs (no HTML is ever output). */
    public function renderedContent(): HtmlString
    {
        $text = (string) $this->localized('content');
        $paragraphs = preg_split('/\R{2,}/', trim($text), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return new HtmlString(collect($paragraphs)
            ->map(fn ($p) => '<p>'.nl2br(e(trim($p))).'</p>')
            ->implode("\n"));
    }
}
