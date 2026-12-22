<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
class AcademyInstructor extends Model {
    protected $fillable=['name','slug','title','avatar','bio','expertise','website','linkedin','is_active','sort_order','approval_status','application_notes'];
    protected function casts(): array { return ['expertise'=>'array','is_active'=>'boolean']; }
    public function courses(): HasMany { return $this->hasMany(AcademyCourse::class,'instructor_id'); }
}