<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AcademyMembershipPlan extends Model
{
    protected $fillable = ['name','slug','description','duration_months','price','benefits','is_active','is_featured','sort_order'];

    protected function casts(): array
    {
        return ['price'=>'integer','duration_months'=>'integer','benefits'=>'array','is_active'=>'boolean','is_featured'=>'boolean'];
    }

    public function memberships(): HasMany { return $this->hasMany(AcademyMembership::class, 'plan_id'); }
}
