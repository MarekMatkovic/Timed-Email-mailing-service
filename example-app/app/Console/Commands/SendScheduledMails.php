<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\ScheduledMail;
use App\Models\MailHistory;
use App\Services\GmailService;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;

class SendScheduledMails extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'mail:send-scheduled';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send scheduled mails via Gmail API using the selected template';

    /**
     * Gmail API service.
     *
     * @var GmailService
     */
    protected GmailService $gmail;

    /**
     * Create a new command instance.
     *
     * @param  GmailService  $gmail
     * @return void
     */
    public function __construct(GmailService $gmail)
    {
        parent::__construct();

        $this->gmail = $gmail;
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        // Fetch due scheduled mails
        $scheduledMails = ScheduledMail::with(['template', 'recipients', 'user'])
            ->where('send_at', '<=', Carbon::now())
            ->get();

        foreach ($scheduledMails as $scheduled) {
            $template   = $scheduled->template;
            $user       = $scheduled->user;
            $recipients = $scheduled->recipients;

            // Prepare attachments
            $attachments = [];
            if (!empty($template->attachments)) {
                foreach ($template->attachments as $file) {
                    $attachments[] = storage_path("app/public/{$file}");
                }
            }

            // Send individual emails
            foreach ($recipients as $contact) {
                // Replace placeholders in subject/body if needed
                $subject  = str_replace('{{salutation}}', $contact->salutation, $template->subject);
                $bodyHtml = str_replace('{{salutation}}', $contact->salutation, $template->body_html);

                try {
                    $this->gmail->sendMailViaGmailApi(
                        $user,
                        $contact->email,
                        $subject,
                        $bodyHtml,
                        $attachments
                    );
                } catch (\Exception $e) {
                    Log::error("Failed to send scheduled mail ID {$scheduled->id} to {$contact->email}: {$e->getMessage()}");
                }
            }

            // Record history
            $history = MailHistory::create([
                'user_id'     => $user->id,
                'template_id' => $template->id,
                'sent_at'     => Carbon::now(),
            ]);
            $history->recipients()->sync($recipients->pluck('id')->toArray());

            // Remove the scheduled mail
            $scheduled->delete();
        }

        return 0;
    }
}
