<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class BlogPost extends Model
{
    use SoftDeletes;
    protected $fillable = ['author_id','title','slug','excerpt','content','cover_image','cover_alt','title_en','slug_en','excerpt_en','content_en','cover_alt_en','seo_title_en','seo_description_en','status','is_featured','show_on_home','seo_title','seo_description','canonical_url','focus_keyword','reading_minutes','published_at'];
    protected function casts(): array { return ['is_featured'=>'boolean','show_on_home'=>'boolean','published_at'=>'datetime']; }
    public function author(): BelongsTo { return $this->belongsTo(User::class, 'author_id'); }
    public function categories(): BelongsToMany { return $this->belongsToMany(BlogCategory::class, 'blog_category_post'); }
    public function tags(): BelongsToMany { return $this->belongsToMany(BlogTag::class, 'blog_post_tag'); }
}
