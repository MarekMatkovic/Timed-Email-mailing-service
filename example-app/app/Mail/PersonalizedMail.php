<?php
namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class PersonalizedMail extends Mailable {
    use Queueable, SerializesModels;

    public $template, $contact;

    public function __construct($template, $contact) {
        $this->template = $template;
        $this->contact  = $contact;
    }

    public function build()
    {
        $subject = str_replace('{{salutation}}', $this->contact->salutation, $this->template->subject);

        $m = $this->subject($subject);

        foreach ($this->template->attachments ?? [] as $file) {
            $m->attach(storage_path("app/{$file}"));
        }

        return $m
            ->view('emails.template', ['body'=>$this->template->body_html,'contact'=>$this->contact])
            ->text('emails.template_plain',['body'=>$this->template->body_plain,'contact'=>$this->contact]);
    }
}
