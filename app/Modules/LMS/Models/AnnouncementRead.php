<?php
namespace App\Modules\LMS\Models;

use App\Models\Announcement;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class AnnouncementRead extends Model {
 protected $fillable=['announcement_id','user_id','read_at'];
 protected function casts(): array { return ['read_at'=>'datetime']; }
 public function announcement(): BelongsTo { return $this->belongsTo(Announcement::class); }

    public function user(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(User::class); }
}