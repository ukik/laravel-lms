<?php

namespace App\Modules\LMS\Models;

use App\Models\User;
use App\Models\Organization;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentGuardian extends Model
{
    protected $fillable = [
        'organization_id',
        'student_id',
        'guardian_id',
        'relationship',
        'is_primary',
        'status',
    ];

    protected function casts(): array
    {
        return ['is_primary' => 'boolean'];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function guardian(): BelongsTo
    {
        return $this->belongsTo(User::class, 'guardian_id');
    }

    public function organization(): BelongsTo { return $this->belongsTo(Organization::class); }
}
