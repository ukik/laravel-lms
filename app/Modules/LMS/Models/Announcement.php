<?php
namespace App\Modules\LMS\Models;

use App\Models\Classroom;
use App\Models\AnnouncementRead;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
class Announcement extends Model {
 protected $fillable=['organization_id','created_by','classroom_id','title','body','audience','status','published_at','expires_at'];
 protected function casts(): array { return ['published_at'=>'datetime','expires_at'=>'datetime']; }
 public function classroom(): BelongsTo { return $this->belongsTo(Classroom::class); }
 public function reads(): HasMany { return $this->hasMany(AnnouncementRead::class); }

    public function organization(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(Organization::class); }
    public function creator(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
}