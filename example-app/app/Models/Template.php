<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Template extends Model {
    use HasFactory;
    protected $fillable = [
        'user_id','name','subject','body_html','body_plain', 'attachments'
    ];
    protected $casts = [
        'attachments'   => 'array',
    ];

    public function scheduledMails() {
        return $this->hasMany(ScheduledMail::class);
    }
    public function mailHistories() {
        return $this->hasMany(MailHistory::class);
    }
}
