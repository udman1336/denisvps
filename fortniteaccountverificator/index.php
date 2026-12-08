<?php

$curl = curl_init();

curl_setopt_array($curl, [
	CURLOPT_URL => "https://privatix-temp-mail-v1.p.rapidapi.com/request/domains/",
	CURLOPT_RETURNTRANSFER => true,
	CURLOPT_ENCODING => "",
	CURLOPT_MAXREDIRS => 10,
	CURLOPT_TIMEOUT => 30,
	CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
	CURLOPT_CUSTOMREQUEST => "GET",
	CURLOPT_HTTPHEADER => [
		"x-rapidapi-host: privatix-temp-mail-v1.p.rapidapi.com",
		"x-rapidapi-key: 686cee95bbmsh0d286d41ddf1e68p1273c1jsn1b2ad7957af7"
	],
]);

$response = curl_exec($curl);
$err = curl_error($curl);

curl_close($curl);

if ($err) {
	echo "cURL Error #:" . $err;
} else {
	echo $response;
}