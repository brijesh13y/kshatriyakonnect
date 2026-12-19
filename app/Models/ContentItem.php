<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Support\RichTextSanitizer;
class ContentItem extends Model {
    public const COMMUNITY_PROFILE_MODULES = ['history','organization','leadership','gallery'];
    public const COMMUNITY_RESOURCE_MODULES = ['businesses','professionals','jobs','scholarships','schemes','events','news','education','sports','legal','volunteer','pages','services'];
    public const COMMUNITY_MANAGEABLE_MODULES = ['history','organization','leadership','gallery','jobs','scholarships','schemes','events','news','sports','legal','volunteer'];
    public const DIRECTORY_MODULES = ['businesses','professionals','jobs','scholarships','schemes','events','sports','legal','volunteer',...self::COMMUNITY_PROFILE_MODULES,'news','education'];
    public const MODULES = [...self::COMMUNITY_PROFILE_MODULES,...self::COMMUNITY_RESOURCE_MODULES];
    protected $fillable = ['community_id','module','title','slug','summary','body','location','source_url','image_path','parent_id','reviewed_at','status','featured','published_at','created_by','translations'];
    protected function casts(): array { return ['reviewed_at'=>'date','published_at'=>'datetime','featured'=>'boolean','translations'=>'array']; }
    public function translated(string $field, ?string $locale = null): mixed
    {
        $locale ??= app()->getLocale();

        return data_get($this->translations, $locale.'.'.$field) ?: $this->getAttribute($field);
    }

    public function localizedTitle(?string $locale = null): string
    {
        return (string) $this->translated('title', $locale);
    }

    public function localizedSummary(?string $locale = null): ?string
    {
        return $this->translated('summary', $locale);
    }

    public function localizedBody(?string $locale = null): string
    {
        return (string) $this->translated('body', $locale);
    }

    public function localizedLocation(?string $locale = null): ?string
    {
        return $this->translated('location', $locale);
    }
    public function setBodyAttribute(?string $value): void {
        $this->attributes['body'] = app(RichTextSanitizer::class)->sanitize($value);
    }
    public function getRenderedBodyAttribute(): string {
        return app(RichTextSanitizer::class)->sanitize($this->attributes['body'] ?? '');
    }

    public function getLocalizedRenderedBodyAttribute(): string
    {
        return app(RichTextSanitizer::class)->sanitize($this->localizedBody());
    }
    public function scopePublished(Builder $query): Builder {
        return $query->where('status','published')
            ->where(fn($q)=>$q->whereNull('published_at')->orWhere('published_at','<=',now()))
            ->where(fn($q)=>$q->whereNull('community_id')->orWhereHas('community',fn($communityQuery)=>$communityQuery->where('status','approved')));
    }
    public function community(): BelongsTo { return $this->belongsTo(Community::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function parent(): BelongsTo {
        return $this->belongsTo(self::class, 'parent_id')
            ->where('status', 'published')
            ->where(fn ($query) => $query->whereNull('published_at')->orWhere('published_at', '<=', now()));
    }
}
