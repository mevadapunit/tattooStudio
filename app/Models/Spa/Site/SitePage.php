<?php

declare(strict_types=1);

namespace App\Models\Spa\Site;

use App\Domain\Site\Support\BlockTree;
use Database\Factories\Spa\Site\SitePageFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A page of the public website (Admin › Site pages). kind CONTENT | APP | PART, status PUBLISHED | HIDDEN. */
final class SitePage extends Model
{
    /** @use HasFactory<SitePageFactory> */
    use HasFactory;

    protected $table = 'site_pages';

    protected $dateFormat = 'Y-m-d H:i:s.v';

    protected $guarded = ['id'];

    protected $casts = [
        'hero' => 'array',
        'blocks' => 'array',
        'fields' => 'array',
        'locked_path' => 'boolean',
        'noindex' => 'boolean',
    ];

    public function revisions(): HasMany
    {
        return $this->hasMany(SitePageRevision::class, 'page_id');
    }

    public function redirects(): HasMany
    {
        return $this->hasMany(SitePageRedirect::class, 'page_id');
    }

    /** Fields that make up a page's content (what a revision stores and restores). */
    /** @return array<string, mixed> */
    public function snapshot(): array
    {
        return [
            'title' => $this->title,
            'path' => $this->path,
            'status' => $this->status,
            'hero' => $this->hero,
            'blocks' => $this->blocks,
            'fields' => $this->fields,
            'seoTitle' => $this->seo_title,
            'seoDescription' => $this->seo_description,
            'ogImage' => $this->og_image,
            'noindex' => (bool) $this->noindex,
        ];
    }

    /**
     * Search index document (global search; the shell's Scout setup adds the Searchable trait / indexing).
     * Only published content pages belong in a public index.
     *
     * @return array<string, mixed>
     */
    public function toSearchableArray(): array
    {
        return [
            'id' => $this->id,
            'kind' => $this->kind,
            'status' => $this->status,
            'path' => '/'.$this->path,
            'title' => $this->title,
            'seoTitle' => $this->seo_title,
            'seoDescription' => $this->seo_description,
            'heading' => is_array($this->hero) ? strip_tags((string) ($this->hero['title'] ?? '')) : null,
            'text' => BlockTree::text($this->blocks),
            'updatedAt' => $this->updated_at?->getTimestamp(),
        ];
    }

    public function shouldBeSearchable(): bool
    {
        return $this->status === 'PUBLISHED' && $this->kind === 'CONTENT';
    }
}
