<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Contact extends Model {
    use HasFactory;
    protected $fillable = ['user_id','first_name','last_name','email','formality','salutation'];

    public function scheduledMails() {
        return $this->belongsToMany(ScheduledMail::class, 'scheduled_mail_recipient');
    }
    public function mailHistories() {
        return $this->belongsToMany(MailHistory::class, 'mail_history_recipient');
    }
}
