<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
class Announcement extends Model {
 protected $fillable=['organization_id','created_by','classroom_id','title','body','audience','status','published_at','expires_at'];
 protected function casts(): array { return ['published_at'=>'datetime','expires_at'=>'datetime']; }
 public function classroom(): BelongsTo { return $this->belongsTo(Classroom::class); }
 public function reads(): HasMany { return $this->hasMany(AnnouncementRead::class); }
}