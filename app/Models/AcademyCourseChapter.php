<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
class AcademyCourseChapter extends Model {
    protected $fillable=['course_id','title','description','sort_order','is_preview'];
    protected function casts(): array { return ['is_preview'=>'boolean']; }
    public function course(): BelongsTo { return $this->belongsTo(AcademyCourse::class,'course_id'); }
    public function lessons(): HasMany { return $this->hasMany(AcademyCourseLesson::class,'chapter_id')->orderBy('sort_order'); }
}