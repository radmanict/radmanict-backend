<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
class AcademyCategory extends Model {
    protected $fillable=['name','slug','icon','description','parent_id','is_active','sort_order'];
    protected function casts(): array { return ['is_active'=>'boolean']; }
    public function courses(): HasMany { return $this->hasMany(AcademyCourse::class,'category_id'); }
    public function parent() { return $this->belongsTo(self::class, 'parent_id'); }
    public function children(): HasMany { return $this->hasMany(self::class, 'parent_id'); }
}