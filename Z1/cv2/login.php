<?php

session_start();

// Check if the user is already logged in, if yes then redirect him to restricted page.
if (isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true) {
    header("location: restricted.php");
    exit;
}

require_once "../../../config.php";
require_once 'vendor/autoload.php';
require_once 'utilities.php';

use RobThree\Auth\Providers\Qr\EndroidQrCodeProvider;
use RobThree\Auth\TwoFactorAuth;

$redirect_uri = "https://node81.webte.fei.stuba.sk/Z1/cv2/oauth2callback.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $sql = "SELECT id, fullname, email, password, 2fa_code, created_at FROM users WHERE email = :email";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(":email", $_POST["email"], PDO::PARAM_STR);
    $errors = "";

    if ($stmt->execute()) {
        if ($stmt->rowCount() == 1) {
            $row = $stmt->fetch();
            $hashed_password = $row["password"];

            if (password_verify($_POST['password'], $hashed_password)) {
                $tfa = new TwoFactorAuth(new EndroidQrCodeProvider());
                if ($tfa->verifyCode($row["2fa_code"], $_POST['2fa'], 2)) {
                    $_SESSION["loggedin"] = true;
                    $_SESSION["fullname"] = $row['fullname'];
                    $_SESSION["email"] = $row['email'];
                    $_SESSION["created_at"] = $row['created_at'];

                    setcookie("user", json_encode(["fullname" => $row['fullname'], "email" => $row['email']]), time() + (86400 * 30), "/");
                    setcookie("cookies_accepted", "true", time() + (86400 * 30), "/");

                    $login_sql = "INSERT INTO users_login (user_id, login_type, email, fullname, login_time) VALUES (:user_id, 'standard', :email, :fullname, NOW())";
                    $login_stmt = $pdo->prepare($login_sql);
                    $login_stmt->bindParam(":user_id", $row['id'], PDO::PARAM_INT);
                    $login_stmt->bindParam(":email", $row['email'], PDO::PARAM_STR);
                    $login_stmt->bindParam(":fullname", $row['fullname'], PDO::PARAM_STR);
                    $login_stmt->execute();

                    header("location: restricted.php");
                } else {
                    $errors = "Neplatný kód 2FA.";
                }
            } else {
                $errors = "Nesprávny email alebo heslo.";
            }
        } else {
            $errors = "Nesprávny email alebo heslo.";
        }
    } else {
        $errors = "Ups. Niečo sa pokazilo...";
    }

    unset($stmt);
    unset($pdo);
}
?>

<!doctype html>
<html lang="sk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Prihlásenie</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        #cookie-banner {
            position: fixed;
            bottom: 0;
            left: 0;
            width: 100%;
            background: rgba(0, 0, 0, 0.85);
            color: white;
            padding: 15px;
            text-align: center;
            display: none;
        }
        .login-container {
            max-width: 400px;
            margin: auto;
        }
    </style>
</head>
<body class="container mt-5">
<div class="card p-4 shadow-sm login-container">
    <h1 class="text-center">Prihlásenie</h1>

    <?php if (!empty($errors)) { echo "<div class='alert alert-danger'>$errors</div>"; } ?>

    <form action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" method="post">
        <div class="mb-3">
            <label for="email" class="form-label">E-Mail:</label>
            <input type="text" name="email" id="email" class="form-control" required>
        </div>
        <div class="mb-3">
            <label for="password" class="form-label">Heslo:</label>
            <input type="password" name="password" id="password" class="form-control" required>
        </div>
        <div class="mb-3" id="2fa-container" style="display: none;">
            <label for="2fa" class="form-label">2FA kód:</label>
            <input type="number" name="2fa" id="2fa" class="form-control">
        </div>
        <button type="submit" class="btn btn-primary w-100">Prihlásiť sa</button>
    </form>
    <p class="text-center mt-3">
        Alebo sa prihláste pomocou <a href="<?php echo filter_var($redirect_uri, FILTER_SANITIZE_URL) ?>">Google konta</a>
    </p>
    <p class="text-center"><a href="forgot_password.php">Zabudli ste heslo?</a></p>
    <p class="text-center">Nemáte účet? <a href="register.php">Zaregistrujte sa tu.</a></p>
</div>

<div id="cookie-banner">
    Používame cookies na zlepšenie vašej skúsenosti. Používaním stránky súhlasíte s našimi podmienkami.
    <button class="btn btn-sm btn-primary ms-3" onclick="acceptCookies()">Rozumiem</button>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const passwordField = document.getElementById('password');
        const twoFAField = document.getElementById('2fa-container');

        passwordField.addEventListener('blur', () => {
            if (passwordField.value !== '') {
                twoFAField.style.display = 'block';
            }
        });

        if (!document.cookie.includes("cookies_accepted=true")) {
            document.getElementById('cookie-banner').style.display = 'block';
        }
    });

    function acceptCookies() {
        document.cookie = "cookies_accepted=true; path=/; max-age=" + (86400 * 30);
        document.getElementById('cookie-banner').style.display = 'none';
    }
</script>
</body>
</html>