<?php

session_start();
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("Location: login.php");
    exit;
}

require_once '../../../config.php';
require_once 'vendor/autoload.php';


use Google\Client;

$client = new Client();
// Required, call the setAuthConfig function to load authorization credentials from
// client_secret.json file. The file can be downloaded from Google Cloud Console.
$client->setAuthConfig('../../../client_secret.json');


// User granted permission as an access token is in the session.
if (isset($_SESSION['access_token']) && $_SESSION['access_token']) {
    $client->setAccessToken($_SESSION['access_token']);

    // Get the user profile info from Google OAuth 2.0.
    $oauth = new Google\Service\Oauth2($client);
    $account_info = $oauth->userinfo->get();


    $_SESSION['fullname'] = $account_info->name;
    $_SESSION['gid'] = $account_info->id;
    $_SESSION['email'] = $account_info->email;

}
$user_email = $_SESSION['email'];
$id = 0;
$sql = "SELECT u.id, u.fullname, u.email, u.`2fa_code`, ul.login_type, ul.login_time 
        FROM users u 
        LEFT JOIN users_login ul ON u.id = ul.user_id 
        WHERE u.email = :user_email";
$stmt = $pdo->prepare($sql);
$stmt->execute([':user_email' => $user_email]);
$result = $stmt->fetchAll(PDO::FETCH_ASSOC);
$loginTimes = [];
foreach ($result as &$row) {
    $parts = explode(' ', $row['fullname']);

    // Získanie mena
    $row['meno'] = htmlspecialchars($parts[0]);

    // Získanie priezviska
    $row['priezvisko'] = htmlspecialchars(implode(' ', array_slice($parts, 1)));
}
$logins = [];
if (!empty($result)) {
    $userId = $result[0]['id'];

    $sqlLogins = "SELECT user_id, login_type, login_time 
                  FROM users_login 
                  WHERE user_id = :id";

    $stmtLogins = $pdo->prepare($sqlLogins);
    $stmtLogins->execute([':id' => $userId]);
    $logins = $stmtLogins->fetchAll(PDO::FETCH_ASSOC);
}


// TODO: Provide the user with the option to temporarily disable or reset 2FA.

// TODO: Provide the user with the option to reset the password.
?>
<!doctype html>
<html lang="sk">

<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, user-scalable=no, initial-scale=1.0, maximum-scale=1.0, minimum-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <title>Zabezpečená stránka</title>

    <style>
        html {
            padding-top: 0;
            margin: auto;
            line-height: 1.75;
            font-size: 1.25em;
        }

        h1, h2, h3, h4, h5, h6 {
            margin: 3em 0 1em;
        }

        p, ul, ol {
            margin-bottom: 2em;
            color: #1d1d1d;
            font-family: sans-serif;
        }

        nav {
            margin-bottom: 20px;
        }

        .content {
            padding: 1em 2em;
        }
    </style>
</head>

<body>
<nav class="navbar navbar-light" style="background-color: #e3f2fd;">
    <div class="container-fluid">
        <a class="navbar-brand">Nobelove Ceny</a>
        <div class="d-flex">
            <span class="me-2">Vitaj, <a href="restricted.php"
                                         class="text-decoration-none"><?= htmlspecialchars($_SESSION['fullname']) ?></a>!</span>
            <a class="btn btn-outline-danger" href="logout.php">Odhlásiť</a>
        </div>
    </div>
</nav>
<div class="content">
    <header>
        <hgroup>
            <h1>Zabezpečená stránka</h1>
        </hgroup>
    </header>
    <!-- Dočasné vypnutie 2FA-->
    <form action="" method="post">
        <button type="submit" name="disable_2fa">Dočasne vypnúť 2FA</button>
    </form>
    <?php
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['disable_2fa'])) {
        // Logika pre dočasné vypnutie 2FA
        $_SESSION['2fa_enabled'] = false;
        echo '<p>Dvojfaktorová autentifikácia bola dočasne vypnutá.</p>';
    }
    ?>
    <main>
        <form action="" method="post">
            <label for="firstname">Nové meno:</label>
            <input type="text" id="firstname" name="firstname"
                   value="<?php echo htmlspecialchars($result[0]['meno'] ?? ''); ?>">
            <label for="lastname"></label>
            <input type="text" id="lastname" name="lastname"
                   value="<?php echo htmlspecialchars($result[0]['priezvisko'] ?? ''); ?>">

            <button type="submit" name="change_name">Zmeniť meno</button>
        </form>

        <h4>História prihlásení:</h4>

        <ul>
            <?php
            if (!empty($logins)) {
                foreach ($logins as $login) {
                    echo '<li>' . htmlspecialchars($login['login_time']) . '</li>';
                }
            } else {
                echo '<li>Zatiaľ žiadna história prihlásení.</li>';
            }
            ?>
        </ul>

        <!-- TODO: This is just a demo. This information will be displayed usually in header. -->
        <p><strong>e-mail:</strong> <?php echo $_SESSION['email']; ?></p>

        <?php if (isset($_SESSION['gid'])) : ?>
            <p><strong>Si prihlásený cez Google účet, ID:</strong> <?php echo $_SESSION['gid']; ?></p>
        <?php else : ?>
            <p><strong>Si prihlásený cez lokálne údaje.</strong></p>
            <p><strong>Dátum vytvonia konta:</strong> <?php echo $_SESSION['created_at'] ?></p>
        <?php endif; ?>
    </main>
</div>
</body>

</html>