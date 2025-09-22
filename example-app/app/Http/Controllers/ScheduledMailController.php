<?php

namespace App\Http\Controllers;

use App\Models\ScheduledMail;
use App\Models\Template;
use App\Models\Contact;
use App\Models\MailHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use App\Mail\PersonalizedMail;
use Carbon\Carbon;
use App\Services\GmailService;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\RedirectResponse;




class ScheduledMailController extends Controller
{
    /**
     * Gmail API service for sending emails.
     *
     * @var GmailService
     */
    protected GmailService $gmail;

    /**
     * Inject the GmailService via the constructor.
     *
     * @param  GmailService  $gmail
     */
    public function __construct(GmailService $gmail)
    {
        $this->gmail = $gmail;
    }

    public function index()
    {
        $scheduled = ScheduledMail::where('user_id', Auth::id())
            ->with('template')
            ->orderBy('send_at', 'desc')
            ->paginate(15);

        return view('scheduled-mails.index', compact('scheduled'));
    }

    public function create()
    {
        $templates = Template::where('user_id', Auth::id())->get();
        $contacts  = Contact::where('user_id', Auth::id())->get();

        return view('scheduled-mails.create', compact('templates', 'contacts'));
    }


    public function store(Request $request)
    {
        $data = $request->validate([
            'template_id'   => 'required|exists:templates,id',
            'send_at'       => 'required|date',
            'recipients'    => 'required|array|min:1',
            'recipients.*'  => 'integer|exists:contacts,id',
        ]);

        $data['user_id'] = Auth::id();

        $scheduled = ScheduledMail::create($data);
        $scheduled->recipients()->sync($data['recipients']);

        return redirect()->route('scheduled-mails.index')
            ->with('success', 'Mail scheduled successfully.');
    }

    public function show(ScheduledMail $scheduledMail)
    {
        if ($scheduledMail->user_id !== Auth::id()) {
            abort(403);
        }

        $scheduledMail->load('template', 'recipients');

        return view('scheduled-mails.show', compact('scheduledMail'));
    }

    public function edit(ScheduledMail $scheduledMail)
    {
        if ($scheduledMail->user_id !== Auth::id()) {
            abort(403);
        }

        $templates = Template::where('user_id', Auth::id())->get();
        $contacts  = Contact::where('user_id', Auth::id())->get();

        return view('scheduled-mails.edit', compact('scheduledMail', 'templates', 'contacts'));
    }

    public function update(Request $request, ScheduledMail $scheduledMail)
    {
        if ($scheduledMail->user_id !== Auth::id()) {
            abort(403);
        }

        $data = $request->validate([
            'template_id'   => 'required|exists:templates,id',
            'send_at'       => 'required|date',
            'recipients'    => 'required|array|min:1',
            'recipients.*'  => 'integer|exists:contacts,id',
        ]);

        $data['user_id'] = Auth::id();

        $scheduledMail->update($data);
        $scheduledMail->recipients()->sync($data['recipients']);

        return redirect()->route('scheduled-mails.index')
            ->with('success', 'Schedule updated successfully.');
    }

    public function destroy(ScheduledMail $scheduledMail)
    {
        if ($scheduledMail->user_id !== Auth::id()) {
            abort(403);
        }

        $scheduledMail->recipients()->detach();
        $scheduledMail->delete();

        return redirect()->route('scheduled-mails.index')
            ->with('success', 'Scheduled mail deleted.');
    }

    /**
     * Send a one-off report email via Gmail API.
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function send(ScheduledMail $scheduledMail): RedirectResponse
    {
        $user = Auth::user();

        // Authorization
        if ($scheduledMail->user_id !== $user->id) {
            abort(403);
        }
        if (empty($user->gmail_token)) {
            return redirect()->route('google.redirect')
                ->with('error', 'Najprv prepojte svoj účet Gmail.');
        }

        $template   = $scheduledMail->template;
        $recipients = $scheduledMail->recipients;

        // Prepare attachments
        $attachments = [];
        foreach ($template->attachments ?? [] as $file) {
            $relative = preg_match('/^attachments\//', $file) ? $file : "attachments/{$file}";
            $path = Storage::disk('public')->path($relative);
            if (file_exists($path)) {
                $attachments[] = $path;
            } else {
                Log::warning("Attachment not found for ScheduledMail {$scheduledMail->id}: {$path}");
            }
        }

        // Send emails per recipient
        foreach ($recipients as $contact) {
            // Determine formality and use contact's salutation
            $contactFormality = $contact->formality ?? $template->formality ?? 'vykanie';
            $salPrefix = $contact->salutation;  // use contact's salutation field

            if ($contactFormality === 'tykanie') {
                $salLine = "Ahoj, {$contact->first_name}.";
            } else {
                // Ensure space if prefix exists
                $prefix = trim($salPrefix) !== '' ? $salPrefix . ' ' : '';
                $salLine = "Dobrý deň {$prefix}{$contact->last_name}.";
            }

            // Build subject
            $subject = str_replace('{{salutation}}', $salLine, $template->subject);

            // Build bodies
            $plainBody = $template->body_plain ?? strip_tags($template->body_html);
            $bodyText  = "\n" . $salLine . "\n\n" . $plainBody;
            if (!empty($template->body_html)) {
                $htmlBody = '<p>' . e($salLine) . '</p>' . $template->body_html;
            } else {
                $htmlBody = '<p>' . e($bodyText) . '</p>';
            }

            // Send via Gmail API
            try {
                $this->gmail->sendMailViaGmailApi(
                    $user,
                    $contact->email,
                    $subject,
                    $bodyText,
                    $htmlBody,
                    $attachments
                );
            } catch (\Exception $e) {
                Log::error("Failed to send scheduled mail ID {$scheduledMail->id} to {$contact->email}: {$e->getMessage()}");
            }
        }

        // Record history
        $history = MailHistory::create([
            'user_id'     => $user->id,
            'template_id' => $template->id,
            'sent_at'     => Carbon::now(),
        ]);
        $history->recipients()->sync($recipients->pluck('id')->toArray());

        // Delete scheduled mail
        $scheduledMail->delete();

        return redirect()->route('scheduled-mails.index')
            ->with('success', 'Scheduled mail odoslaný cez Gmail API.');
    }
    public function sendDue(): void
    {
        $now = Carbon::now();
        $due = ScheduledMail::with(['template','recipients','user'])
            ->where('send_at', '<=', $now)
            ->get();

        foreach ($due as $mail) {
            // jednoducho prepni do send() – znovu pusti tu metódu
            $this->send($mail);
        }
    }
}
