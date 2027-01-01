<?php

namespace App\Models;

use App\Services\ReviewContent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Post extends Model
{
    public const CATEGORIES = [
        'news'=>'Новости', 'interview'=>'Интервью', 'selection'=>'Подборки',
        'guide'=>'Гайды', 'recruitment'=>'Вакансии',
    ];

    protected $guarded = [];
    protected $attributes = ['category'=>'news','is_published'=>false,'content_format'=>'markdown'];
    protected $casts = [
        'is_published'=>'boolean', 'is_pinned'=>'boolean',
        'is_recruitment'=>'boolean', 'published_at'=>'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (Post $post) {
            if (!$post->slug) {
                $base = Str::substr(Str::slug($post->title, '-', 'ru'), 0, 130) ?: 'post';
                $post->slug = $base.'-'.Str::lower(Str::random(10));
            }
        });
        static::saving(function (Post $post) {
            if ($post->is_published && !$post->published_at) $post->published_at = now();
            if (!$post->is_published) $post->is_pinned = false;
        });
        static::deleting(function (Post $post) { $post->comments()->delete(); });
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function scopeInCategory(Builder $query, string $key): Builder
    {
        return $key === 'recruitment' ? $query->where('is_recruitment', true)
            : $query->where('is_recruitment', false)->where('category', $key);
    }

    public function getSectionAttribute(): string
    {
        return $this->is_recruitment ? 'recruitment' : $this->category;
    }

    public function getSectionLabelAttribute(): string
    {
        return self::CATEGORIES[$this->section] ?? 'Новости';
    }

    public function getImageUrlAttribute(): ?string
    {
        return Novel::storageUrl($this->image);
    }

    public function getUrlAttribute(): string
    {
        return route('blog.show', $this->slug);
    }

    public function html(): string
    {
        $html = $this->content_format === 'html' ? $this->content : Str::markdown((string) $this->content);
        return app(ReviewContent::class)->clean($html);
    }

    public function excerpt(int $length = 175): string
    {
        return ReviewContent::excerpt($this->html(), $length);
    }

    public function author() { return $this->belongsTo(User::class, 'user_id'); }
    public function comments() { return $this->morphMany(Comment::class, 'commentable')->latest(); }
    public function recommendations() { return $this->belongsToMany(User::class, 'post_recommendations'); }
    public function recruitmentApplications() { return $this->hasMany(RecruitmentApplication::class); }
}
