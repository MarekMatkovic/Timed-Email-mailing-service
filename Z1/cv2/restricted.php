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
$client->setAuthConfig('../../../client_secret.json');

if (isset($_SESSION['access_token']) && $_SESSION['access_token']) {
    $client->setAccessToken($_SESSION['access_token']);
    $oauth = new Google\Service\Oauth2($client);
    $account_info = $oauth->userinfo->get();

    $_SESSION['fullname'] = $account_info->name;
    $_SESSION['gid'] = $account_info->id;
    $_SESSION['email'] = $account_info->email;
}

$user_email = $_SESSION['email'];
$sql = "SELECT u.id, u.fullname, u.email, u.password, u.`2fa_code`, ul.login_type, ul.login_time 
        FROM users u 
        LEFT JOIN users_login ul ON u.id = ul.user_id 
        WHERE u.email = :user_email";

$stmt = $pdo->prepare($sql);
$stmt->execute([':user_email' => $user_email]);
$result = $stmt->fetchAll(PDO::FETCH_ASSOC);
$password_empty = false;
$user_id = null;

foreach ($result as &$row) {
    $parts = explode(' ', $row['fullname']);
    $row['meno'] = htmlspecialchars($parts[0]);
    $row['priezvisko'] = htmlspecialchars(implode(' ', array_slice($parts, 1)));
    if (empty($row['password'])) {
        $password_empty = true;
    }
    $user_id = $row['id'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_name'])) {
    $new_firstname = trim($_POST['firstname']);
    $new_lastname = trim($_POST['lastname']);
    $new_fullname = $new_firstname . ' ' . $new_lastname;

    $update_sql = "UPDATE users SET fullname = :fullname WHERE id = :id";
    $update_stmt = $pdo->prepare($update_sql);
    $update_stmt->execute([':fullname' => $new_fullname, ':id' => $user_id]);

    $_SESSION['fullname'] = $new_fullname;

    // Set success message in session
    $_SESSION['success_message'] = 'Meno sa úspešne zmenilo!';
    header("Location: restricted.php");
    exit;
}

$logins = [];
if (!empty($result)) {
    $userId = $result[0]['id'];
    $sqlLogins = "SELECT user_id, login_type, login_time FROM users_login WHERE user_id = :id ORDER BY login_time DESC LIMIT 10";
    $stmtLogins = $pdo->prepare($sqlLogins);
    $stmtLogins->execute([':id' => $userId]);
    $logins = $stmtLogins->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!doctype html>
<html lang="sk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Zabezpečená stránka</title>
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: auto;
            background-color: #f9f9f9;
        }
        .container {
            max-width: 800px;
            background: #ffffff;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
        }
        .navbar {
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
<nav class="navbar navbar-light" style="background-color: #e3f2fd;">
    <div class="container-fluid">
        <a class="navbar-brand" href="index.php">Nobelove Ceny</a>
        <div class="d-flex">
            <span class="me-2">Vitaj, <a href="restricted.php" class="text-decoration-none"><?php echo htmlspecialchars($_SESSION['fullname']); ?></a>!</span>
            <a class="btn btn-outline-danger" href="logout.php">Odhlásiť</a>
        </div>
    </div>
</nav>
<div class="container">
    <h1>Zabezpečená stránka</h1>

    <!-- Display success message if it is set in the session -->
    <?php if (isset($_SESSION['success_message'])): ?>
        <div class="alert alert-success">
            <?php echo $_SESSION['success_message']; ?>
        </div>
        <?php unset($_SESSION['success_message']); // Clear the message after displaying it ?>
    <?php endif; ?>

    <form action="" method="post" class="mb-3">
        <label for="firstname">Nové meno:</label>
        <input type="text" class="form-control" id="firstname" name="firstname" value="<?php echo htmlspecialchars($result[0]['meno'] ?? ''); ?>">
        <label for="lastname" class="mt-2">Nové priezvisko:</label>
        <input type="text" class="form-control" id="lastname" name="lastname" value="<?php echo htmlspecialchars($result[0]['priezvisko'] ?? ''); ?>">
        <button type="submit" class="btn btn-primary mt-3" name="change_name">Zmeniť meno</button>
        <?php if (!$password_empty): ?>
            <a class="btn btn-primary mt-3" href="forgot_password.php">Zmeniť Heslo</a>
        <?php endif; ?>
    </form>
    <h4>História prihlásení:</h4>
    <ul class="list-group">
        <?php if (!empty($logins)) {
            foreach ($logins as $login) {
                echo '<li class="list-group-item">' . htmlspecialchars($login['login_time']) . '</li>';
            }
        } else {
            echo '<li class="list-group-item">Zatiaľ žiadna história prihlásení.</li>';
        } ?>
    </ul>
</div>
</body>
</html>
