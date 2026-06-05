<?php

namespace App\Models;

use App\Enums\Post\PostType;
use App\Enums\Post\PostStatus;
use App\Database\Configs\Table;
use App\Models\Traits\View\Viewable;
use App\Models\Traits\Base\BaseModel;
use Illuminate\Database\Eloquent\Model;
use App\Support\Casts\ModelTimestampCast;
use App\Models\Traits\Base\SupportsHashIds;
use App\Models\Traits\Bookmark\Bookmarkable;
use App\Models\Traits\Text\InteractsWithText;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Traits\Pagination\SupportsManualPagination;

class Post extends Model
{
    use HasFactory,
        Viewable,
        SupportsManualPagination,
        BaseModel,
        SupportsHashIds,
        Bookmarkable,
        InteractsWithText;

    public $table = Table::POSTS;

    public $guarded = [];

    protected $casts = [
        'type' => PostType::class,
        'status' => PostStatus::class,
        'is_sensitive' => 'boolean',
        'edited' => 'boolean',
        'profile_pinned' => 'boolean',
        'global_pinned' => 'boolean',
        'is_ai_generated' => 'boolean',
        'created_at' => ModelTimestampCast::class,
        'price' => 'decimal:2',
        'is_locked' => 'boolean',
        'is_video_monetized' => 'boolean'
    ];

    protected $attributes = [
        'content' => ''
    ];

    public function scopeActive($query)
    {
        return $query->where('status', PostStatus::ACTIVE);
    }

    public function scopeActiveById($query, $id)
    {
        return $query->active()->where('id', $id);
    }
    
    public function scopeExcludeSelf($query)
    {
        return $query->where('user_id', '!=', me()->id);
    }

    public function scopeTimelineFormatPosts($query)
    {
        return $query->active()->with(['user', 'reactions', 'quotedPost', 'linkSnapshot', 'comments' => function($query) {
            $query->with('user:id,avatar')->limit(3);
        }]);
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function linkSnapshot()
    {
        return $this->morphOne(LinkSnapshot::class, 'linkable', 'linkable_type', 'linkable_id', 'id');
    }

    public function quotingPost()
    {
        return $this->hasOne(Post::class, 'quote_post_id', 'id');
    }

    public function quotedPost()
    {
        return $this->belongsTo(Post::class, 'quote_post_id', 'id');
    }

    public function reports()
    {
        return $this->morphMany(Report::class, 'reportable', 'reportable_type', 'reportable_id', 'id');
    }

    public function media()
    {
        return $this->morphMany(Media::class, 'mediaable', 'mediaable_type', 'mediaable_id', 'id');
    }

    public function poll()
    {
        return $this->hasOne(PostPoll::class, 'post_id', 'id');
    }

    public function reactions()
    {
        return $this->morphMany(Reaction::class, 'reactable', 'reactable_type', 'reactable_id', 'id');
    }

    public function comments()
    {
        return $this->hasMany(Comment::class, 'post_id', 'id');
    }

    public function getUrlAttribute()
    {
        return url("publication/{$this->hashid}");
    }

    public function unlocks()
    {
        return $this->hasMany(PostUnlock::class, 'post_id');
    }

    public function isAccessibleBy($user = null)
    {
        // If not locked and has no price and is public, it's open
        if (!$this->is_locked && ($this->price === null || $this->price <= 0) && ($this->access_control === 'public' || empty($this->access_control))) {
            return true;
        }

        // If no user is logged in, they can't access locked content
        if (!$user) {
            return false;
        }

        // Admin can always access
        if ($user->isAdmin()) {
            return true;
        }

        // Author can always access their own content
        if ($this->user_id === $user->id) {
            return true;
        }

        // Check if user has explicitly unlocked this post
        $unlocked = \DB::table('post_unlocks')
            ->where('user_id', $user->id)
            ->where('post_id', $this->id)
            ->exists();
        if ($unlocked) {
            return true;
        }

        // If post is subscribers-only, check if user has a valid active subscription to this creator
        if ($this->access_control === 'subscribers') {
            $subscribed = \DB::table('creator_subscriptions')
                ->where('user_id', $user->id)
                ->where('creator_id', $this->user_id)
                ->where(function ($q) {
                    $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
                })->exists();
            if ($subscribed) {
                return true;
            }
        }

        return false;
    }
}
