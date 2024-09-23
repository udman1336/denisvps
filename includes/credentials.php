<?php
/*
All sensitive credentials stored here.

NOTE: change this file name from credentials.example.php to credentials.php
*/

error_reporting(0);

$databaseHost = "localhost";
$databaseUsername = "keyauth";
$databasePassword = "mynewpassword";
$databaseName = "main";

$mysqlRequireSSL = false; // in case the MySQL server requires SSL


$fileuploaddatabaseHost = "localhost";
$fileuploaddatabaseUsername = "keyauth";
$fileuploaddatabasePassword = "mynewpassword";
$fileuploaddatabaseName = "fileuploader";

$fileuploadmysqlRequireSSL = false; // in case the MySQL server requires SSL


$logwebhook = "https://discord.com/api/webhooks/1231354834200957040/Op5u0Lh_vPzb47u07QS0i25HzslKbbx5RdcRnNu56gEIaf7-WbOM_93W5SS4air3SwcO"; // discord webhook which receives login logs and keys created

$adminwebhook = "https://discord.com/api/webhooks/1231354863187787809/cxJTicfOVtlsmF3hJ6GxI5QXVzj28lLx2oY2PfUnhm7940WxF98jfwIIz3N0M7U5S10a"; // discord webhook which receives admin actions

$apiwebhook = "https://discord.com/api/webhooks/1248358006970777721/NBxPsK3VMm9qeemmcUHkoHeGqToE5K6eeYO_Y7kcEEWXZasG686lZ4b-bEu0PHCDc_s7"; // discord webhook which receives api actions

$redisServers = []; // URLs to purge redis keys from each server (used on live KeyAuth website only)

$redisPass = "";

$keyauthStatsToken = ""; // discord bot token for KeyAuth Stats

$webhookun = "UdAuth Logs"; // webhook username

$adminwebhookun = "UdAuth Admin Logs"; // admin webhook's username

$apiwebhookun = "UdAuth API Logs"; // admin webhook's username

$awsAccessKey = ""; // used for AWS SES to send emails

$awsSecretKey = ""; // used for AWS SES to send emails
