<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class AcademyCourseLesson extends Model {
    protected $fillable=['chapter_id','title','description','video_url','duration_seconds','is_preview','is_published','sort_order'];
    protected function casts(): array { return ['is_preview'=>'boolean','is_published'=>'boolean']; }
    public function chapter(): BelongsTo { return $this->belongsTo(AcademyCourseChapter::class,'chapter_id'); }
}