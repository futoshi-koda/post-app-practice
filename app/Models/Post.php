<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Post extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'category_id',
        'title',
        'content',
        'published_at',
    ];

    protected $casts = [
        'published_at' => 'datetime',
    ];

    /**
     * 公開済みのポストだけ（下書きを除く）。タイムラインや詳細画面はこれだけを対象にする。
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->whereNotNull('published_at');
    }

    /**
     * 下書きか。published_at が null のポストが下書き。
     */
    public function isDraft(): bool
    {
        return $this->published_at === null;
    }

    /**
     * 一度でも編集されたか。列は持たず、更新日時が公開日時より後かどうかで判断する。
     * 公開するときは published_at と updated_at を同じ値にするので、公開した直後は「編集済み」にならない。
     * （リプライの追加ではポストの updated_at は動かない。下書きは公開前なので編集済みにしない）
     */
    public function isEdited(): bool
    {
        return ! $this->isDraft() && $this->updated_at->gt($this->published_at);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function replies(): HasMany
    {
        return $this->hasMany(Reply::class);
    }

    /**
     * このポストにいいねしたユーザー（中間テーブルは likes）。
     * 付け外ししてもポストの updated_at は動かないので「編集済み」にはならない。
     */
    public function likes(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'likes')->withTimestamps();
    }

    /**
     * このポストに付いたタグ（中間テーブルは post_tag）。
     * 付け替えてもポストの updated_at は動かないので「編集済み」にはならない。
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }
}
