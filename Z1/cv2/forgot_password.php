<?php
session_start();
require_once '../../../config.php';
require_once 'vendor/autoload.php';
// Database connection
try {
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}
use RobThree\Auth\TwoFactorAuth;
use RobThree\Auth\Providers\Qr\EndroidQrCodeProvider;

$tfa = new TwoFactorAuth(new EndroidQrCodeProvider());

// Initialize step
$step = 1;
$error = "";
$userId=0;



// Handle form submissions
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Step 1: Verify email
    if (isset($_POST["email"])) {
        $email = trim($_POST["email"]);

        $stmt = $pdo->prepare("SELECT id, 2fa_code FROM users WHERE email = :email");
        $stmt->execute(["email" => $email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            $_SESSION["reset_user_id"] = $user["id"];
            $_SESSION["two_factor_secret"] = $user["2fa_code"];
            $step = 2; // Move to 2FA step
        } else {
            $error = "Email sa nenašiel.";
        }
    }

    // Step 2: Verify 2FA Code
    if (isset($_POST["two_factor"])) {
        $userId = $_SESSION["reset_user_id"];
        $secret = $_SESSION["two_factor_secret"];

        if ($tfa->verifyCode($secret, $_POST["two_factor"], 2)) {
            $step = 3; // Move to password reset step
        } else {
            $error = "2FA kód sa nezhoduje.";
            $step = 2;
        }
    }


    // Step 3: Change Password
    if (isset($_POST["new_password"])) {
        $newPassword = password_hash($_POST["new_password"], PASSWORD_ARGON2ID);
        $stmt = $pdo->prepare("UPDATE users SET password = :password WHERE id = :id");
        $stmt->execute(["password" => $newPassword, "id" => $_SESSION["reset_user_id"]]);

        // Clear session variables
        unset($_SESSION["reset_user_id"], $_SESSION["two_factor_code"]);

        // Success message
        echo "<p style='color:green;'>Heslo sa úspešne zmenilo. <a href='login.php'>Prihlásenie</a></p>";
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="sk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Obnova hesla</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container d-flex justify-content-center align-items-center vh-100">
    <div class="card p-4 shadow-lg" style="width: 100%; max-width: 400px;">
        <h3 class="text-center">Obnova hesla</h3>
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= $error ?></div>
        <?php endif; ?>

        <?php if ($step == 1): ?>
            <form method="post">
                <div class="mb-3">
                    <label class="form-label">E-mail:</label>
                    <input type="email" name="email" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-primary w-100">Pokračovať</button>
            </form>

        <?php elseif ($step == 2): ?>
            <form method="post">
                <div class="mb-3">
                    <label class="form-label">Zadajte 2FA kód:</label>
                    <input type="text" name="two_factor" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-success w-100">Overiť</button>
            </form>

        <?php elseif ($step == 3): ?>
            <form method="post">
                <div class="mb-3">
                    <label class="form-label">Nové heslo:</label>
                    <input type="password" name="new_password" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-danger w-100">Resetovať heslo</button>
            </form>
        <?php endif; ?>
    </div>
</div>

</body>
</html>
