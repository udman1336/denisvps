<?php
if ($_SESSION['role'] == "Reseller") {
    header("location: ./?page=reseller-licenses");
    die();
}
if($role == "Manager" && !($permissions & 256)) {
    misc\auditLog\send("Attempted (and failed) to view logs.");
    dashboard\primary\error("You weren't granted permission to view this page.");
    die();
}

function EncryptHASHING($string, $enckey)
{
    return bin2hex(openssl_encrypt($string, 'aes-256-cbc', substr(hash('sha256', $enckey), 0, 32), OPENSSL_RAW_DATA, substr(hash('sha256', $_POST['init_iv']), 0, 16)));
}

function DecryptHASHING($string, $enckey)
{
    return openssl_decrypt(hex2bin($string), 'aes-256-cbc', substr(hash('sha256', $enckey), 0, 32), OPENSSL_RAW_DATA, substr(hash('sha256', $_POST['init_iv']), 0, 16));
}

$conn = \misc\mysql\getConnection();

function CustomStringEncrypt(string $string) {
    global $conn;

    $maxAttempts = 5;

    for ($i = 0; $i < $maxAttempts; $i++) {

        $key = sha1(misc\etc\generateRandomString(30));

        $result = $conn->query("SELECT COUNT(*) AS c FROM customencryptiondb WHERE stringkey = '$key'");

        if (!$result) {
            return false;
        }

        $row = $result->fetch_assoc();
        $keyExists = ((int)$row['c'] > 0);

        $result->free();

        if ($keyExists) {
            continue;
        }

        $stmt = $conn->prepare("INSERT INTO customencryptiondb (stringraw, stringkey) VALUES (?, ?)");

        if (!$stmt) {
            return false;
        }

        $stmt->bind_param("ss", $string, $key);

        if ($stmt->execute()) {
            $stmt->close();
            return $key;
        }

        $stmt->close();
    }

    return false;
}

if (isset($_POST['importTokensFile'])) {
    if ($_FILES['file_input']['error'] == UPLOAD_ERR_OK) {
        $fileContent = file_get_contents($_FILES['file_input']['tmp_name']);

        $key = CustomStringEncrypt(EncryptHASHING($fileContent, "s"));

        echo "<meta http-equiv='Refresh' Content='0; url=download-types.php?type=CheckTokens&key=$key'>";
    } else {
        dashboard\primary\error("File Upload Failed!");
        echo "<meta http-equiv='Refresh' Content='2;'>";
        return;
    }
}
?>

<div class="p-4 bg-[#09090d] block sm:flex items-center justify-between lg:mt-1.5">
    <div class="mb-1 w-full bg-[#0f0f17] rounded-xl">
        <div class="mb-4 p-4">
            <?php require '../app/layout/breadcrumb.php'; ?>
            <h1 class="text-xl font-semibold text-white-900 sm:text-2xl ">Checker</h1>
            <br>
            <div class="p-4 flex flex-col">
                <div class="overflow-x-auto">
                    <form method="POST">
                        <button type="button"
                            class="inline-flex text-white bg-blue-700 hover:opacity-60 focus:ring-0 font-medium rounded-lg text-sm px-5 py-2.5 mb-2 transition duration-200"
                            data-modal-toggle="import-key-modal" data-modal-target="import-key-modal">
                            <i class="lni lni-upload mr-2 mt-1"></i>Check Tokens
                        </button>

                        <br>
                    </form>

                    <div id="import-key-modal" tabindex="-1" aria-hidden="true"
                        class="fixed top-0 left-0 right-0 z-50 hidden w-full p-4 overflow-x-hidden overflow-y-auto md:inset-0 h-[calc(100%-1rem)] max-h-full">
                        <div class="relative w-full max-w-md max-h-full">
                            <!-- Modal content -->
                            <div class="relative bg-[#0f0f17] rounded-lg border border-[#1d4ed8] shadow">
                                <div class="px-6 py-6 lg:px-8">
                                    <h3 class="mb-4 text-xl font-medium text-white-900">Import Tokens .txt</h3>
                                    <hr class="h-px mb-4 mt-4 bg-gray-700 border-0">
                                    <form class="space-y-6" method="POST" enctype="multipart/form-data">
                                        <div class="relative">
                                            <input
                                                class="block w-full text-sm text-gray-400 border border-gray-700 rounded-lg cursor-pointer focus:outline-none"
                                                id="file_input" name="file_input" type="file">
                                        </div>
                                        <button type="submit" name="importTokensFile"
                                            class="w-full text-white bg-blue-700 hover:bg-blue-800 focus:ring-4 focus:outline-none focus:ring-blue-300 font-medium rounded-lg text-sm px-5 py-2.5 text-center">Check
                                            Tokens</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
