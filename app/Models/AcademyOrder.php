<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AcademyOrder extends Model
{
    protected $fillable = ['public_id','user_id','course_id','plan_id','kind','amount','currency','status','gateway','authority','gateway_ref_id','gateway_response','paid_at'];
    protected function casts(): array { return ['amount'=>'integer','gateway_response'=>'array','paid_at'=>'datetime']; }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function course(): BelongsTo { return $this->belongsTo(AcademyCourse::class, 'course_id'); }
    public function plan(): BelongsTo { return $this->belongsTo(AcademyMembershipPlan::class, 'plan_id'); }
}
