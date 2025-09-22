<?php
use Google_Client;
use Google_Service_Gmail;
use Illuminate\Http\Request;

class GmailController extends Controller
{
public function redirectToGoogle()
{
$client = new Google_Client();
$client->setClientId(config('services.gmail.client_id'));
$client->setClientSecret(config('services.gmail.client_secret'));
$client->setRedirectUri(config('services.gmail.redirect'));
$client->addScope(Google_Service_Gmail::GMAIL_SEND);
$client->setAccessType('offline');      // na refresh token
$client->setPrompt('consent');          // vždy ukáže consent screen

return redirect()->away($client->createAuthUrl());
}

public function handleGoogleCallback(Request $request)
{
$client = new Google_Client();
$client->setClientId(config('services.gmail.client_id'));
$client->setClientSecret(config('services.gmail.client_secret'));
$client->setRedirectUri(config('services.gmail.redirect'));

$token = $client->fetchAccessTokenWithAuthCode($request->code);

// Ulož si $token['access_token'] a $token['refresh_token'] do DB
auth()->user()->update([
'gmail_token' => json_encode($token),
]);

return redirect()->route('home')->with('success','Pripojené k Gmail API.');
}
}
