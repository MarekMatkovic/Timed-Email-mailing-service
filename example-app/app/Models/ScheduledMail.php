<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ScheduledMail extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'template_id',
        'send_at',
    ];

    public function template()
    {
        return $this->belongsTo(Template::class);
    }

    public function recipients()
    {
        return $this->belongsToMany(Contact::class, 'scheduled_mail_recipient');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
