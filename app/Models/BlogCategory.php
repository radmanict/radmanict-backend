<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class BlogCategory extends Model
{
    protected $fillable = ['name','slug','description','name_en','slug_en','description_en','is_active','sort_order'];
    protected function casts(): array { return ['is_active'=>'boolean']; }
    public function posts(): BelongsToMany { return $this->belongsToMany(BlogPost::class, 'blog_category_post'); }
}
