<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
class AcademyCourse extends Model {
    use SoftDeletes;
    protected $fillable=['category_id','instructor_id','type','title','slug','subtitle','excerpt','description','cover_image','cover_alt','level','duration_minutes','lesson_count','production_status','access_type','price','old_price','currency','course_status','is_featured','show_on_academy_home','show_in_blog','is_active','sort_order','learning_outcomes','requirements','seo','published_at','schedule_details','starts_at','ends_at','capacity','meeting_url'];
    protected function casts(): array { return ['price'=>'decimal:2','old_price'=>'decimal:2','is_featured'=>'boolean','show_on_academy_home'=>'boolean','show_in_blog'=>'boolean','is_active'=>'boolean','learning_outcomes'=>'array','requirements'=>'array','seo'=>'array','published_at'=>'datetime']; }
    public function category(): BelongsTo { return $this->belongsTo(AcademyCategory::class,'category_id'); }
    public function instructor(): BelongsTo { return $this->belongsTo(AcademyInstructor::class,'instructor_id'); }
    public function chapters(): HasMany { return $this->hasMany(AcademyCourseChapter::class,'course_id')->orderBy('sort_order'); }
}