<?php

error_reporting(0);

$link = mysqli_connect("localhost", "keyauth", "mynewpassword", "restorecord");

if ($link === false) {
    die("Error with db: " . mysqli_connect_error());
}

// Discord Bot
$client_id = "1287868946019651687";
$client_secret = "dgEsjY5LDZRnxOn2ioZuOo77vnFPTAlM";
$BotToken = "MTI4Nzg2ODk0NjAxOTY1MTY4Nw.GKdG38.-bf76XOo71wkfB0h8CBO6qGH0cWnPXXDTkJbEI";

$redirect_uri = "https://udmanservices.online/udrestore/auth/"; // AUTH
$verify_uri = "https://udmanservices.online/udrestore/verify/";
$SellSNSecret = "Ge6PXwVkqbroxmR6u6lfdZgVF/BUApUYFD1AKomwG0rAKKoAB9QDLqs685ddKxEzK/tZhE7XJbHYB2dZh+DYrw=="; // replace with your webhook secret
$SellixSecret = "7rnp2qDPGUlev1cfBNlDvWR4f4liaPDe";
$shoppyApiKey = "IylYvyyUf3kPNEYDl0HehIaAiUjMZRvT5HqS0g9vcWLUpHEQyM";

// Webhooks
$AdminLogs = "https://discord.com/api/webhooks/1287871408432480266/IhBEXmenggkfzh9THgNxBsBa4ya0xi-HUVki_wveNrrkinmT6229cT2rLqmyarc5xfTT";
$Logs = "https://discord.com/api/webhooks/1287871163804029002/0df9qzhS2mxxptzQLisAcWT_UtcqS3rX3kvXPZRnJ8fp-sJmF2CLfGZo01CRRD1tsDEG";

?>