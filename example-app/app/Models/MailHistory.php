<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MailHistory extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',     // ← add this
        'template_id',
        'sent_at',
    ];

    public function template()
    {
        return $this->belongsTo(Template::class);
    }

    public function recipients()
    {
        return $this->belongsToMany(Contact::class, 'mail_history_recipient');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
