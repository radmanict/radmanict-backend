<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AcademyMembership extends Model
{
    protected $fillable = ['user_id','plan_id','order_id','starts_at','ends_at','status'];
    protected function casts(): array { return ['starts_at'=>'datetime','ends_at'=>'datetime']; }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function plan(): BelongsTo { return $this->belongsTo(AcademyMembershipPlan::class, 'plan_id'); }
    public function order(): BelongsTo { return $this->belongsTo(AcademyOrder::class, 'order_id'); }
}
