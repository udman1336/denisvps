<?php

include '../includes/connection.php';
include '../includes/functions.php';

// ini_set('display_errors', 1);
// ini_set('display_startup_errors', 1);
// error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// When Discord redirects the user back here, there will be a "code" and "state" parameter in the query string

if(get('code') && strlen(get('code')) == 30) {
  
  // used by in-app authorization
  if(get('state')) {
	$result = mysqli_query($link, "SELECT * FROM `servers` WHERE `guildid` = '".get('state')."'");
	while ($row = mysqli_fetch_array($result)) {
		$_SESSION['serverid'] = $row['serveridentification'];
	}
  }
  
  // Exchange the auth code for a token
  $response = apiRequest("https://discord.com/api/oauth2/token", true, array(
    "grant_type" => "authorization_code",
    'client_id' => $client_id, // Ensure this matches your application's client ID
    'client_secret' => $client_secret, // Ensure this matches your application's client secret
    'redirect_uri' => $redirect_uri, // Ensure this matches the registered redirect URI
    'code' => get('code')
  ), 'POST');

  $logout_token = $response->access_token;
  $_SESSION['access_token'] = $response->access_token;
  $_SESSION['refresh_token'] = $response->refresh_token;

	
  $server = "?id=" . $_SESSION['serveridentification'];
  header('Location: ' . $verify_uri . $server);
}

die("invalid request, please retry verification process");

?>