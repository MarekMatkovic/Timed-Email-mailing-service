<?php

session_start();

// Check if the user is already logged in, if yes then redirect him to welcome page
if (isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true) {
    header("location: index.php");
    exit;
}

require_once '../../../config.php';
require_once 'vendor/autoload.php';
require_once 'utilities.php';

use RobThree\Auth\Providers\Qr\EndroidQrCodeProvider;
use RobThree\Auth\TwoFactorAuth;

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $errors = "";

    // Validate email
    if (isEmpty($_POST['email']) === true) {
        $errors .= "Nevyplnený e-mail.\n";
    }

    // TODO: validate if user entered correct e-mail format
    if (!filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
        $errors .= "Nesprávny formát e-mailu.\n";
    }


    // Validate user existence
    if (userExist($pdo, $_POST['email']) === true) {
        $errors .= "Používateľ s týmto e-mailom už existuje.\n";
    }

    // Vaidate name and surname
    if (isEmpty($_POST['firstname']) === true) {
        $errors .= "Nevyplnené meno.\n";
    }
    if (isEmpty($_POST['lastname']) === true) {
        $errors .= "Nevyplnené priezvisko.\n";
    }

    // TODO: Implement name and surname length validation based on the database column length.
    if (strlen($_POST['firstname']) > 64) { // Predpokladám maximálne 50 znakov v databáze
        $errors .= "Meno môže obsahovať maximálne 64 znakov.\n";
    }

    if (strlen($_POST['lastname']) > 64) { // Predpokladám maximálne 50 znakov v databáze
        $errors .= "Priezvisko môže obsahovať maximálne 64 znakov.\n";
    }
    // TODO: Implement name and surname allowed characters validation.
    if (!preg_match('/^[a-zA-ZáéíóúýčďľňšžÁÉÍÓÚÝČĎĽŇŠŽ\-\' ]+$/u', $_POST['firstname'])) {
        $errors .= "Meno obsahuje nepovolené znaky.\n";
    }

    if (!preg_match('/^[a-zA-ZáéíóúýčďľňšžÁÉÍÓÚÝČĎĽŇŠŽ\-\' ]+$/u', $_POST['lastname'])) {
        $errors .= "Priezvisko obsahuje nepovolené znaky.\n";
    }


    // Validate password
    if (isEmpty($_POST['password']) === true) {
        $errors .= "Nevyplnené heslo.\n";
    }

    // TODO: Implement repeat password validation.
    if (isEmpty($_POST['password_repeat'])) {
        $errors .= "Nevyplnili ste opakované heslo.\n";
    } elseif ($_POST['password'] !== $_POST['password_repeat']) {
        $errors .= "Heslá sa nezhodujú.\n";
    }
    // TODO: Sanitize and validate all user inputs.
    $_POST['firstname'] = htmlspecialchars(trim($_POST['firstname']), ENT_QUOTES, 'UTF-8');
    $_POST['lastname'] = htmlspecialchars(trim($_POST['lastname']), ENT_QUOTES, 'UTF-8');
    $_POST['email'] = filter_var(trim($_POST['email']), FILTER_SANITIZE_EMAIL);

    if (empty($errors)) {
        $sql = "INSERT INTO users (fullname, email, password, 2fa_code) VALUES (:fullname, :email, :password, :2fa_code)";

        $fullname = $_POST['firstname'] . ' ' . $_POST['lastname'];
        $email = $_POST['email'];
        $pw_hash = password_hash($_POST['password'], PASSWORD_ARGON2ID);

        // $tfa = new TwoFactorAuth(new BaconQrCodeProvider(4, '#ffffff', '#000000', 'svg'));
        $tfa = new TwoFactorAuth(new EndroidQrCodeProvider());
        $user_secret = $tfa->createSecret();
        $qr_code = $tfa->getQRCodeImageAsDataUri('Nobel Prizes', $user_secret);

        // Bind parameters to SQL
        $stmt = $pdo->prepare($sql);

        $stmt->bindParam(":fullname", $fullname, PDO::PARAM_STR);
        $stmt->bindParam(":email", $email, PDO::PARAM_STR);
        $stmt->bindParam(":password", $pw_hash, PDO::PARAM_STR);
        $stmt->bindParam(":2fa_code", $user_secret, PDO::PARAM_STR);

        if ($stmt->execute()) {
            $reg_status = "Registracia prebehla uspesne.";
        } else {
            $reg_status = "Ups. Nieco sa pokazilo...";
        }

        unset($stmt);
    }
    unset($pdo);
}

?>

<!doctype html>
<html lang="sk">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, user-scalable=no, initial-scale=1.0, maximum-scale=1.0, minimum-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">    <title>Registrácia</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body>
<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header bg-primary text-white text-center">
                    <h3>Registrácia</h3>
                </div>
                <div class="card-body" id = 'registration-form'>
                    <?php if (isset($reg_status)) { echo "<div class='alert alert-info'>$reg_status</div>"; } ?>
                    <form action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" method="post">
                        <div class="mb-3">
                            <label for="firstname" class="form-label">Meno</label>
                            <input type="text" name="firstname" id="firstname" vmodel="firstname" class="form-control" placeholder="napr. John">
                            <div class="text-danger" v-if="errors.firstname">{{ errors.firstname }}</div>
                        </div>
                        <div class="mb-3">
                            <label for="lastname" class="form-label">Priezvisko</label>
                            <input type="text" name="lastname" id="lastname" class="form-control" vmodel="lastname" placeholder="napr. Doe">
                            <div class="text-danger">{{ errors.lastname }}</div>
                        </div>
                        <div class="mb-3">
                            <label for="email" class="form-label">E-mail</label>
                            <input type="email" name="email" id="email" class="form-control" placeholder="johndoe@example.com">
                            <div class="text-danger">{{ errors.email }}</div>
                        </div>
                        <div class="mb-3">
                            <label for="password" class="form-label">Heslo</label>
                            <input type="password" name="password" id="password" class="form-control">
                            <div class="text-danger">{{ errors.password }}</div>
                        </div>
                        <div class="mb-3">
                            <label for="password_repeat" class="form-label">Zopakujte Heslo</label>
                            <input type="password" name="password_repeat" id="password_repeat" class="form-control">
                            <div class="text-danger">{{ errors.password_repeat }}</div>
                        </div>
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary">Vytvoriť konto</button>
                        </div>
                    </form>
                    <?php if (!empty($errors)) { echo "<div class='alert alert-danger mt-3'>" . nl2br($errors) . "</div>"; } ?>
                    <?php if (isset($qr_code)) { echo "<div class='alert alert-success mt-3'>Zadajte kód: $user_secret do aplikácie pre 2FA alebo naskenujte QR kód:<br><img src='$qr_code' alt='qr kod'></div>"; } ?>
                </div>
                <div class="card-footer text-center">
                    <p>Už máte účet? <a href="login.php">Prihláste sa tu.</a></p>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/vue@2/dist/vue.js"></script>
<script>
    new Vue({
        el: '#registration-form',
        data: {
            errors: <?php echo json_encode(isset($errors) ? parseErrors($errors) : []); ?>
        }
    });
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <?php
    function parseErrors($errors) {
        $parsedErrors = [];
        foreach (explode("\n", trim($errors)) as $error) {
            if (str_contains($error, 'meno')) $parsedErrors['firstname'] = $error;
            if (str_contains($error, 'priezvisko')) $parsedErrors['lastname'] = $error;
            if (str_contains($error, 'e-mail')) $parsedErrors['email'] = $error;
            if (str_contains($error, 'heslo') && !str_contains($error, 'opakované')) $parsedErrors['password'] = $error;
            if (str_contains($error, 'opakované heslo') || str_contains($error, 'nezhodujú')) $parsedErrors['password_repeat'] = $error;
        }
        return $parsedErrors;
    }
    ?>
</main>
</body>

</html>