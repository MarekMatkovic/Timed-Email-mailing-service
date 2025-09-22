<?php
namespace App\Services;

use Google_Client;
use Google_Service_Gmail;
use Google_Service_Gmail_Message;
use App\Models\User;
use Illuminate\Support\Facades\Log;
/**
 * @param  User    $user
 * @param  string  $to
 * @param  string  $subject
 * @param  string  $bodyText    Čistý text z template->body_text (alebo null)
 * @param  string  $bodyHtml    HTML z template->body_html (alebo null)
 * @param  array   $attachments
 */
class GmailService
{
    public function sendMailViaGmailApi(User   $user,
                                        string $to,
                                        string $subject,
                                        ?string $bodyText,
                                        ?string $bodyHtml,
                                        array  $attachments = [])
    {
        // 1) Init Google client
        $client = new Google_Client();
        $client->setClientId(config('services.google.client_id'));
        $client->setClientSecret(config('services.google.client_secret'));
        $client->setAccessType('offline');
        $client->addScope(\Google_Service_Gmail::GMAIL_SEND);

        // 2) Load and set token
        $token = $user->gmail_token;           // assuming cast to array in User model
        $client->setAccessToken($token);

        // 3) Refresh if needed
        if ($client->isAccessTokenExpired()) {
            $client->fetchAccessTokenWithRefreshToken($client->getRefreshToken());
            $user->update(['gmail_token' => $client->getAccessToken()]);
        }

        // 4) Init Gmail service
        $gmail = new Google_Service_Gmail($client);

        // boundaries
        // 5) Build the raw message
        $mixedB = uniqid('mixed_', true);
        $altB   = uniqid('alt_', true);

// Headers
        $raw  = "From: {$user->email}\r\n";
        $raw .= "To: {$to}\r\n";
        $raw .= "Subject: {$subject}\r\n";
        $raw .= "MIME-Version: 1.0\r\n";
        $raw .= "Content-Type: multipart/mixed; boundary=\"{$mixedB}\"\r\n\r\n";

// Begin mixed
        $raw .= "--{$mixedB}\r\n";

// Ak máme HTML, ideme multipart/alternative
        if ($bodyHtml) {
            $raw .= "Content-Type: multipart/alternative; boundary=\"{$altB}\"\r\n\r\n";

            // **Plain text part** – tu vložíme dva extra CRLF pred $bodyText
            $raw .= "--{$altB}\r\n";
            $raw .= "Content-Type: text/plain; charset=UTF-8\r\n\r\n";
            $raw .= "\r\n"        // 1. prázdny riadok
                . "\r\n"        // 2. prázdny riadok
                . $bodyText     // vaše telo so začínajúcim \n
                . "\r\n\r\n";

            // **HTML part**
            $raw .= "--{$altB}\r\n";
            $raw .= "Content-Type: text/html; charset=UTF-8\r\n\r\n";
            $raw .= $bodyHtml . "\r\n\r\n";

            // Ukončenie alternative
            $raw .= "--{$altB}--\r\n\r\n";
        } else {
            // **Iba plain text** (keď niet HTML), stále pod mixed
            $raw .= "Content-Type: text/plain; charset=UTF-8\r\n\r\n";
            $raw .= "\r\n"      // 1. prázdny riadok
                . "\r\n"      // 2. prázdny riadok
                . $bodyText   // telo
                . "\r\n\r\n";
        }

// **Až teraz** blok príloh – bez ďalšieho textu
        foreach ($attachments as $filePath) {
            $data     = base64_encode(file_get_contents($filePath));
            $filename = basename($filePath);

            $raw .= "--{$mixedB}\r\n";
            $raw .= "Content-Type: application/octet-stream; name=\"{$filename}\"\r\n";
            $raw .= "Content-Transfer-Encoding: base64\r\n";
            $raw .= "Content-Disposition: attachment; filename=\"{$filename}\"\r\n\r\n";
            $raw .= chunk_split($data) . "\r\n\r\n";
        }

// Ukončenie mixed
        $raw .= "--{$mixedB}--";


        // zakóduj a odošli
        $b64    = strtr(base64_encode($raw), ['+' => '-', '/' => '_', '=' => '']);
        $msg    = new Google_Service_Gmail_Message();
        $msg->setRaw($b64);

        return $gmail->users_messages->send('me', $msg);
    }
}
