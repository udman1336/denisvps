<?php
include '../includes/misc/autoload.phtml';
include '../includes/api/1.0/autoload.phtml';
include '../includes/api/shared/autoload.phtml';
include '../includes/dashboard/autoload.phtml';
include 'includes/variables.php';

//error_reporting(E_ALL);
//ini_set('display_errors', 1);

function formatViewCount($number) {
    if ($number >= 1000000) {
        return number_format($number / 1000000, 1) . 'M';
    } elseif ($number >= 1000) {
        return number_format($number / 1000, 1) . 'K';
    } else {
        return $number;
    }
}

$servername = "localhost";
$db_username = "keyauth";
$db_password = "mynewpassword";
$database = "autobio";

$conn = new mysqli($servername, $db_username, $db_password, $database);

if ($conn->connect_error) {
    die(json_encode(['error' => 'Connection failed: ' . $conn->connect_error]));
}

ob_start();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$requrl = $_SERVER['REQUEST_URI'];
$uri = trim($_SERVER['REQUEST_URI'], '/');
$pieces = explode('/', $uri);

if (isset($pieces[1])) {
    $username = $pieces[1];
} else {
    if (isset($_SESSION['autobiousername'])) {
        header("Location: dashboard/information");
        exit();
    }
    header("Location: login/");
}

$encryptedIP = EncryptHASHING(get_client_ip(), "s");

$query = $conn->query("SELECT * FROM `bios` WHERE `name` = '$username'");
if ($query->num_rows <= 0) {
    $bio = "";
    $background = "";
    $pfp = "";
    $location = "";
    $website = "";

    die("Autobio Not Found...Please Go To https://udmanservices.online/autobio/login To Login Or Enter A Valid User's URL");
    sleep(2);
    header("Location: dashboard/");
} else {
    $bioData = $query->fetch_assoc();
    $bio = DecryptHASHING($bioData['bio'], "s");
    $bioId = $bioData['id'];
    $pfp = DecryptHASHING($bioData['pfp'], "s");
    $location = DecryptHASHING($bioData['location'], "s");
    $website = DecryptHASHING($bioData['website'], "s");
    $viewCount = $bioData['views'];
    $musictrack = DecryptHASHING($bioData['musictrack'], "s");
    $background = DecryptHASHING($bioData['background'], "s");

    $viewCheck = $conn->query("SELECT * FROM `bio_views` WHERE `bio_id` = $bioId AND `encrypted_ip` = '$encryptedIP'");
    if ($viewCheck->num_rows == 0) {
        $conn->query("UPDATE `bios` SET `views` = `views` + 1 WHERE `id` = $bioId");

        $conn->query("INSERT INTO `bio_views` (`bio_id`, `encrypted_ip`) VALUES ($bioId, '$encryptedIP')");

        $viewCount++;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="AutoBio For <?php echo htmlspecialchars($username); ?>">
    <title><?php echo htmlspecialchars($username); echo " (@"; echo htmlspecialchars($username); echo ")";?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="icon" href="<?php echo htmlspecialchars($pfp); ?>" type="image/png">

    <style>
        body {
            background-color: #0A0A0A;
            color: #ffffff;
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            <?php if (!empty($background)): ?>
                background-image: url('<?php echo htmlspecialchars($background); ?>');
                background-size: cover;
                background-position: center;
            <?php endif; ?>
        }
        .card {
            position: relative; /* Allow absolute positioning of child elements */
            background-color: #000000;
            border-radius: 25px;
            padding: 30px;
            width: 600px; /* Set a fixed width */
            text-align: center;
            box-shadow: 0px 4px 10px rgba(0, 0, 0, 0.5);
            border: 1px solid rgba(255, 255, 255, 0.1);
            transition: transform 0.001s; /* Smooth transition for the tilt effect */
        }


        .view-count {
            position: absolute;
            top: 10px;
            left: 10px;
            font-size: 14px;
            display: inline-flex;
            align-items: center;
            background-color: #1c1c1c; /* Dark grey background */
            padding: 5px 15px;
            border-radius: 20px; /* More rounded corners for a pill-like effect */
            color: #e0e0e0; /* Slightly lighter text color for better contrast */
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.6); /* Subtle shadow for depth */
            font-family: 'Source Code Pro', monospace;
        }

        .view-count .view-icon {
            font-size: 16px;
            margin-right: 8px;
            color: #e0e0e0; /* Icon color matching the text */
        }

        .full-view-count {
            visibility: hidden;
            opacity: 0;
            position: absolute;
            background-color: #444; /* Grey tooltip background */
            color: #fff;
            text-align: center;
            border-radius: 5px;
            padding: 5px;
            top: 35px;
            left: 50%;
            transform: translateX(-50%);
            white-space: nowrap;
            transition: opacity 0.3s;
            font-size: 12px;
            z-index: 1000;
            box-shadow: 0px 2px 5px rgba(0, 0, 0, 0.5);
        }

        .formatted-view-count:hover + .full-view-count {
            visibility: visible;
            opacity: 1;
        }


        .music-controller {
            display: flex;
            align-items: center;
            padding: 15px;
            background-color: #222; /* Dark background for the controller */
            border-radius: 10px;
            box-shadow: 0px 4px 10px rgba(0, 0, 0, 0.7);
            position: absolute; /* Use absolute positioning */
            bottom: 20px; /* Position it at the bottom */
            left: 20px; /* Position it on the left */
            width: 300px; /* Set a width for the controller */
        }




        .controller-bar {
            display: flex;
            align-items: center;
            width: 100%;
        }

        button {
            background: none;
            border: none;
            color: white;
            font-size: 24px;
            cursor: pointer;
            transition: transform 0.2s;
        }

        button:hover {
            transform: scale(1.1);
        }

        .progress-container {
            flex: 1;
            margin: 0 10px;
        }

        input[type="range"] {
            -webkit-appearance: none;
            appearance: none;
            width: 100%;
            height: 5px;
            border-radius: 5px;
            background: #444; /* Progress track background */
        }

        input[type="range"]::-webkit-slider-thumb {
            -webkit-appearance: none;
            appearance: none;
            width: 15px; /* Thumb width */
            height: 15px; /* Thumb height */
            border-radius: 50%;
            background: #f0f0f0; /* Thumb color */
            cursor: pointer;
        }

        input[type="range"]::-moz-range-thumb {
            width: 15px; /* Thumb width */
            height: 15px; /* Thumb height */
            border-radius: 50%;
            background: #f0f0f0; /* Thumb color */
            cursor: pointer;
        }

        .volume-control {
            display: flex;
            align-items: center;
        }



        .profile-picture {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            margin-bottom: 20px;
        }

        .profile-name {
            font-size: 24px;
            font-weight: bold;
            color: #f0f0f0;
            margin-bottom: 10px;
        }

        .highlight {
            display: block;
            margin: 10px 0;
            font-size: 18px;
            color: #b3b3b3;
        }

        .location, .website-link {
            color: #b3b3b3;
            font-size: 14px;
        }

        .website-container {
            padding: 15px;
            border-radius: 15px;
            background-color: #1c1c1c;
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            justify-content: center; /* Center the items horizontally */
            align-items: center; /* Center the items vertically */
        }

        .website-link {
            display: inline-flex;
            align-items: center;
            text-decoration: none;
            padding: 8px 12px;
            border-radius: 8px;
            background-color: #ffffff;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            color: #333;
            font-size: 14px;
        }
        .website-link i {
            margin-right: 5px;
        }

        .social-icons {
            display: flex;
            justify-content: space-around;
            margin-top: 20px;
        }

        .social-icons a {
            font-size: 20px;
            color: #f0f0f0;
            text-decoration: none;
            transition: color 0.3s;
        }

        .social-icons a:hover {
            color: #4c4cff;
        }

        .bio {
            margin-top: 15px;
            color: #b3b3b3; /* You can adjust the color to your preference */
            font-size: 16px; /* Adjust font size as needed */
            line-height: 1.5; /* Makes it more readable */
        }
    </style>

</head>
<body>

<div class="card">
    <div class="view-count">
        <span class="view-icon">&#128065;</span> <!-- Using a Unicode eye icon -->
        <span class="formatted-view-count">
            <?php echo formatViewCount($viewCount); ?> Views
        </span>
        <span class="full-view-count"><?php echo number_format($viewCount); ?> Views</span>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const card = document.querySelector('.card');

            if (card) {
                card.addEventListener('mousemove', (event) => {
                    const { width, height } = card.getBoundingClientRect();
                    const x = event.clientX - card.offsetLeft - width / 2;
                    const y = event.clientY - card.offsetTop - height / 2;

                    const tiltX = (y / height) * 10; // Adjust tilt strength
                    const tiltY = (x / width) * -10; // Adjust tilt strength

                    card.style.transform = `rotateX(${tiltX}deg) rotateY(${tiltY}deg)`;
                });

                card.addEventListener('mouseleave', () => {
                    card.style.transform = 'rotateX(0deg) rotateY(0deg)'; // Reset tilt on mouse leave
                });
            } else {
                console.error('Card element not found!');
            }
        });
    </script>





    <!-- Profile Picture -->
    <?php if (!empty($pfp)): ?>
        <img src="<?php echo htmlspecialchars($pfp); ?>" alt="Profile Picture" class="profile-picture">
    <?php endif; ?>

    <div class="profile-name"><?php echo htmlspecialchars($username); ?></div>
    <div class="highlight"><i class="fa-solid fa-fire"></i></div>

    <!-- Bio -->
    <?php if (!empty($bio)): ?>
        <div class="bio"><?php echo nl2br(htmlspecialchars($bio)); ?></div>
    <?php endif; ?>

    <!-- Website -->
    <?php 
        $websiteArray = array_filter(array_map('trim', explode("\n", $website)));
        $FontAwesomeIcons = array(
            'discord.gg' => 'fab fa-discord',
            'github.com' => 'fab fa-github',
            'twitter.com' => 'fab fa-twitter',
            'twitter.com' => 'fab fa-twitter',
            'youtube.com' => 'fab fa-youtube',
            'shop' => 'fab fa-shopify',
            't.me' => 'fab fa-telegram',
            'spotify' => 'fab fa-spotify',
            'soundcloud' => 'fab fa-soundcloud',
            'instagram.com' => 'fab fa-instagram',
            'facebook.com' => 'fab fa-facebook',
            'linkedin' => 'fab fa-linkedin',
        );

        if (!empty($websiteArray)):
    ?>
        <div class="website-container">
            <?php foreach ($websiteArray as $Website): ?>
                <a href="<?php echo htmlspecialchars($Website); ?>" class="website-link" target="_blank">
                    <?php 
                        $iconClass = 'fas fa-globe';
                        foreach ($FontAwesomeIcons as $key => $icon) {
                            if (strpos($Website, $key) !== false) {
                                $iconClass = $icon;
                                break;
                            }
                        }
                    ?>
                    <i class="<?php echo htmlspecialchars($iconClass); ?>"></i> 
                </a>
            <?php endforeach; ?>
        </div>
    <?php 
        endif;
    ?>




    <!-- Location -->
    <?php if (!empty($location)): ?>
        <div class="location"><i class="fa-solid fa-location-dot"></i> <?php echo htmlspecialchars($location); ?></div>
    <?php endif; ?>

</div>


<div class="music-controller">
        <audio id="background-music" loop>
            <source src="<?php echo htmlspecialchars($musictrack); ?>" type="audio/mpeg">
            Your browser does not support the audio element.
        </audio>
        <div class="controller-bar">
            <button id="play-pause-btn" class="play"><i class="fa-solid fa-play"></i></button>

            <div class="volume-control">
                <input type="range" id="volume-bar" value="50" step="1" min="0" max="100">
            </div>
        </div>

        <?php if (!empty($musictrack)): ?>
        <audio id="background-music" style="display:none;" autoplay loop>
            <source src="<?php echo htmlspecialchars($musictrack); ?>" type="audio/mpeg">
            Your browser does not support the audio element.
        </audio>

        <script>
            const audio = document.getElementById('background-music');
            const playPauseBtn = document.getElementById('play-pause-btn');
            const volumeBar = document.getElementById('volume-bar');

            playPauseBtn.addEventListener('click', () => {
                if (audio.paused) {
                    audio.play().then(() => {
                        playPauseBtn.innerHTML = '<i class="fa-solid fa-pause"></i>'; // Change icon to pause
                    }).catch((error) => {
                        console.error("Error playing audio:", error);
                    });
                } else {
                    audio.pause();
                    playPauseBtn.innerHTML = '<i class="fa-solid fa-play"></i>'; // Change icon to play
                }
            });


            volumeBar.addEventListener('input', () => {
                audio.volume = volumeBar.value / 100;
            });

            audio.volume = volumeBar.value / 100; // Set initial volume
        </script>
    <?php endif; ?>
</div>



</body>
</html>
