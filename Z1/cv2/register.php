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

    // Validate name and surname
    if (isEmpty($_POST['firstname']) === true) {
        $errors .= "Nevyplnené meno.\n";
    }
    if (isEmpty($_POST['lastname']) === true) {
        $errors .= "Nevyplnené priezvisko.\n";
    }

    if (strlen($_POST['firstname']) > 64) {
        $errors .= "Meno môže obsahovať maximálne 64 znakov.\n";
    }

    if (strlen($_POST['lastname']) > 64) {
        $errors .= "Priezvisko môže obsahovať maximálne 64 znakov.\n";
    }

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

    if (isEmpty($_POST['password_repeat'])) {
        $errors .= "Nevyplnili ste opakované heslo.\n";
    } elseif ($_POST['password'] !== $_POST['password_repeat']) {
        $errors .= "Heslá sa nezhodujú.\n";
    }

    // Sanitize and validate all user inputs.
    $_POST['firstname'] = htmlspecialchars(trim($_POST['firstname']), ENT_QUOTES, 'UTF-8');
    $_POST['lastname'] = htmlspecialchars(trim($_POST['lastname']), ENT_QUOTES, 'UTF-8');
    $_POST['email'] = filter_var(trim($_POST['email']), FILTER_SANITIZE_EMAIL);

    if (empty($errors)) {
        $sql = "INSERT INTO users (fullname, email, password, 2fa_code) VALUES (:fullname, :email, :password, :2fa_code)";

        $fullname = $_POST['firstname'] . ' ' . $_POST['lastname'];
        $email = $_POST['email'];
        $pw_hash = password_hash($_POST['password'], PASSWORD_ARGON2ID);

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
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Registrácia</title>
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
                <div class="card-body" id="registration-form">
                    <?php if (isset($reg_status)) { echo "<div class='alert alert-info'>$reg_status</div>"; } ?>
                    <form action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" method="post">
                        <div class="mb-3">
                            <label for="firstname" class="form-label">Meno</label>
                            <input type="text" name="firstname" id="firstname" v-model="state.firstname" class="form-control" placeholder="napr. John">
                            <div class="text-danger" v-if="state.errors.firstname">{{ state.errors.firstname }}</div>
                        </div>
                        <div class="mb-3">
                            <label for="lastname" class="form-label">Priezvisko</label>
                            <input type="text" name="lastname" id="lastname" v-model="state.lastname" class="form-control" placeholder="napr. Doe">
                            <div class="text-danger" v-if="state.errors.lastname">{{ state.errors.lastname }}</div>
                        </div>
                        <div class="mb-3">
                            <label for="email" class="form-label">E-mail</label>
                            <input type="email" name="email" id="email" v-model="state.email" class="form-control" placeholder="johndoe@example.com">
                            <div class="text-danger" v-if="state.errors.email">{{ state.errors.email }}</div>
                        </div>
                        <div class="mb-3">
                            <label for="password" class="form-label">Heslo</label>
                            <input type="password" name="password" id="password" v-model="state.password" class="form-control">
                            <div class="text-danger" v-if="state.errors.password">{{ state.errors.password }}</div>
                        </div>
                        <div class="mb-3">
                            <label for="password_repeat" class="form-label">Zopakujte Heslo</label>
                            <input type="password" name="password_repeat" id="password_repeat" v-model="state.password_repeat" class="form-control">
                            <div class="text-danger" v-if="state.errors.password_repeat">{{ state.errors.password_repeat }}</div>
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

<script src="https://cdn.jsdelivr.net/npm/vue@3/dist/vue.global.js"></script>
<script>
    const { createApp, reactive, computed, watch } = Vue;

    const app = createApp({
        setup() {
            const state = reactive({
                firstname: '',
                lastname: '',
                email: '',
                password: '',
                password_repeat: '',
                errors: {}
            });

            const hasErrors = computed(() => Object.keys(state.errors).length > 0);

            watch(() => state.firstname, (value) => {
                state.errors.firstname = value ? (!/^[a-zA-ZáéíóúýčďľňšžÁÉÍÓÚÝČĎĽŇŠŽ\-' ]+$/u.test(value) ? 'Meno obsahuje nepovolené znaky' : '') : 'Meno je povinné.';
            });
            watch(() => state.lastname, (value) => {
                state.errors.lastname = value ? (!/^[a-zA-ZáéíóúýčďľňšžÁÉÍÓÚÝČĎĽŇŠŽ\-' ]+$/u.test(value) ? 'Priezvisko obsahuje nepovolené znaky' : '') : 'Priezvisko je povinné.';
            });
            watch(() => state.email, (value) => {
                state.errors.email = value ? (!/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/.test(value) ? 'Neplatný formát e-mailu.' : '') : 'E-mail je povinný.';
            });
            watch(() => state.password, (value) => {
                state.errors.password = value ? (value.length < 8 ? 'Heslo musí mať aspoň 8 znakov.' : '') : 'Heslo je povinné.';
            });
            watch(() => state.password_repeat, (value) => {
                state.errors.password_repeat = value !== state.password ? 'Heslá sa nezhodujú.' : '';
            });

            return { state, hasErrors };
        }
    });

    app.mount('#registration-form');
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
