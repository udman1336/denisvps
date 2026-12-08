<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require __DIR__ . '/vendor/autoload.php';
session_start();

header('Content-Type: text/html; charset=utf-8');

$credentialsFile = 'credentials.json';
$client = new Google_Client();
$client->setAuthConfig($credentialsFile);
$client->addScope(Google_Service_Gmail::GMAIL_READONLY);
$client->setAccessType('offline');
$client->setPrompt('consent');

if (isset($_SESSION['access_token']) && $_SESSION['access_token']) {
    $client->setAccessToken($_SESSION['access_token']);

    if ($client->isAccessTokenExpired()) {
        $client->fetchAccessTokenWithRefreshToken($client->getRefreshToken());
        $_SESSION['access_token'] = $client->getAccessToken();
    }

    $service = new Google_Service_Gmail($client);
    $user = 'me';

    try {
      $messages = $service->users_messages->listUsersMessages($user, [
          'q' => 'from:help@acct.epicgames.com subject:(verification OR code)',
          'maxResults' => 5
      ]);
    } catch (Exception $e) {
        echo "<p style='color:red;'>Gmail API Error: " . htmlspecialchars($e->getMessage()) . "</p>";
        exit;
    }

    $output = '';

    if ($messages->getMessages()) {
        foreach ($messages->getMessages() as $message) {
            $msg = $service->users_messages->get($user, $message->getId());
            $payload = $msg->getPayload();
            $headers = $payload->getHeaders();

            // Extract headers
            $subject = $from = 'Unknown';
            foreach ($headers as $header) {
                if ($header->getName() === 'Subject') $subject = $header->getValue();
                if ($header->getName() === 'From') $from = $header->getValue();
            }

            // Extract body (prefer HTML part)
            $bodyData = '';
            $parts = $payload->getParts();
            if (empty($parts)) {
                $bodyData = $payload->getBody()->getData();
            } else {
                foreach ($parts as $part) {
                    if ($part->getMimeType() === 'text/html') {
                        $bodyData = $part->getBody()->getData();
                        break;
                    }
                }
            }

            // Decode and sanitize the body
            $decodedBody = base64_decode(strtr($bodyData, '-_', '+/'));
            $decodedBody = html_entity_decode($decodedBody);
            $decodedBody = preg_replace('/=09/', '', $decodedBody);
            
            if (preg_match('/code.*?(\d{6})/is', $decodedBody, $matches)) {
                $twoFactorCode = $matches[1];
            } else {
                $twoFactorCode = 'Code not found';
            }

            // Build HTML output
            $output .= "
                <div class='email' style='margin-bottom:15px; padding:10px; background:#1a1d45; border-radius:6px;'>
                    <p><strong>From:</strong> " . htmlspecialchars($from) . "</p>
                    <p><strong>Subject:</strong> " . htmlspecialchars($subject) . "</p>
                    <p><strong>Two-Factor Code:</strong> <code style='color:#4bb3e3; font-size:1.2em;'>" . htmlspecialchars($twoFactorCode) . "</code></p>
                </div>
            ";
        }
    } else {
        $output = "<p>No recent Epic Games verification emails found.</p>";
    }

    echo $output;

} else {
    echo "User not authenticated.";
}
