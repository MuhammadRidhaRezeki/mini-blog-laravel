<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Comment extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'body',
        'article_id',
        'user_id',
    ];

    /**
     * The article this comment was left on.
     */
    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }

    /**
     * The user who wrote the comment.
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * May this user delete the comment?
     *
     * The comment's author always may. So may the article's author
     * (moderating their own article) and any admin.
     */
    public function canBeDeletedBy(User $user): bool
    {
        return $user->isAdmin()
            || $user->id === $this->user_id
            || $user->id === $this->article->user_id;
    }
}
