<?php
require_once "../../../config.php";
session_start();
if (isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === true){
    $isLoggedIn=true;
}
else{
    $isLoggedIn=false;
}
$username = $_SESSION['fullname'] ?? '';

$yearFilter = !empty($_GET['year']) ? $_GET['year'] : null;
$categoryFilter = !empty($_GET['category']) ? $_GET['category'] : null;


$sql = "SELECT 
            l.fullname,
            l.organization,
            c.country_name,
            p.category,
            p.year,
            p.contribution_sk,
            p.contribution_en,
            d.language_sk,
            d.language_en,
            d.genre_sk,
            d.genre_en
        FROM laureates_prizes lp
        JOIN laureates l ON lp.laureate_id = l.id
        JOIN prizes p ON lp.prize_id = p.id
        LEFT JOIN prize_details d ON p.details_id = d.id
        LEFT JOIN laureates_countries lc ON l.id = lc.laureate_id
        LEFT JOIN countries c ON lc.country_id = c.id
        WHERE (:year IS NULL OR p.year = :year)
          AND (:category IS NULL OR p.category = :category)";

$stmt = $pdo->prepare($sql);
$stmt->execute(['year' => $yearFilter, 'category' => $categoryFilter]);
$laureates = $stmt->fetchAll(PDO::FETCH_ASSOC);


$years = $pdo->query("SELECT DISTINCT year FROM prizes ORDER BY year DESC")->fetchAll(PDO::FETCH_COLUMN);
$categories = $pdo->query("SELECT DISTINCT category FROM prizes")->fetchAll(PDO::FETCH_COLUMN);
?>
<!doctype html>
<html lang="sk">

<head>
    <meta charset="UTF-8">
    <title>Laureáti Nobelovej ceny</title>
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <meta name="viewport"
          content="width=device-width, user-scalable=no, initial-scale=1.0, maximum-scale=1.0, minimum-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Login/register s 2FA</title>
    <style>
        html {
            padding-top: 0;
            margin: auto;
            line-height: 1.75;
            font-size: 1.25em;
        }
        h1,h2,h3,h4,h5,h6 {
            margin: 3em 0 1em;
        }
        p,ul,ol {
            margin-bottom: 2em;
            color: #1d1d1d;
            font-family: sans-serif;
        }
        nav{
            margin-bottom: 100px;
        }
        .content{
            padding: 1em 2em;
        }
        #text{
            padding: 10px;
        }
    </style>
</head>

<body>
<nav class="navbar navbar-light"style="background-color: #e3f2fd;">
    <div class="container-fluid">
        <a class="navbar-brand">Nobelove Ceny</a>
        <div class="d-flex">
            <?php if ($isLoggedIn): ?>
                <span class="me-2">Vitaj, <a href="restricted.php" class="text-decoration-none"><?= htmlspecialchars($username) ?></a>!</span>
                <a class="btn btn-outline-danger" href="logout.php">Odhlásiť</a>
            <?php else: ?>
                <a class="btn btn-outline-success" href="login.php">Prihlásiť</a>
            <?php endif; ?>
        </div>
    </div>
</nav>
<div class="content">
<form method="GET">
    <label for="year">Rok:</label>
    <select name="year" id="year">
        <option value="">Všetky</option>
        <?php foreach ($years as $year): ?>
            <option value="<?= htmlspecialchars($year) ?>" <?= ($year == $yearFilter ? 'selected' : '') ?>><?= htmlspecialchars($year) ?></option>
        <?php endforeach; ?>
    </select>

    <label for="category">Kategória:</label>
    <select name="category" id="category">
        <option value="">Všetky</option>
        <?php foreach ($categories as $cat): ?>
            <option value="<?= htmlspecialchars($cat) ?>" <?= ($cat == $categoryFilter ? 'selected' : '') ?>><?= htmlspecialchars($cat) ?></option>
        <?php endforeach; ?>
    </select>

    <button type="submit">Filtrovať</button>
</form>

<!-- Tabuľka Laureátov-->
<table id="laureates" class="display">
    <thead>
    <tr>
        <th>Meno</th>
        <?php if (!$yearFilter): ?><th>Rok</th><?php endif; ?>
        <th>Krajina</th>
        <?php if (!$categoryFilter): ?><th>Kategória</th><?php endif; ?>
    </tr>
    </thead>
    <tbody>
    <?php foreach ($laureates as $row): ?>
        <tr data-details='<?= json_encode($row) ?>'>
            <td><?= htmlspecialchars($row['fullname'] ?? $row['organization']) ?></td>
            <?php if (!$yearFilter): ?><td><?= htmlspecialchars($row['year'] ?? '') ?></td><?php endif; ?>
            <td><?= htmlspecialchars($row['country_name'] ?? '') ?></td>
            <?php if (!$categoryFilter): ?><td><?= htmlspecialchars($row['category'] ?? '') ?></td><?php endif; ?>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>

<!-- Modal pri čakaní na dáta-->
<div class="modal fade" id="detailModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Detaily laureáta</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p id="modal-content">Loading...</p>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
    $(document).ready(function() {
        $('#laureates').DataTable({
            language: {url: "//cdn.datatables.net/plug-ins/1.13.8/i18n/sk.json"},
            pageLength: 10
        });
        //Naplnenie modalu dátami
        $('#laureates tbody').on('click', 'tr', function() {
            var details = $(this).data('details');
            var content = 'Meno / Organizácia: ' + (details.fullname || details.organization) + '<br>' +
                'Krajina: ' + details.country_name + '<br>' +
                'Rok: ' + details.year + '<br>' +
                'Kategória: ' + details.category + '<br>' +
                'Príspevok (SK): ' + (details.contribution_sk || '-') + '<br>' +
                'Príspevok (EN): ' + (details.contribution_en || '-');

            if(details.category === 'Literatúra'){
                content += '<br>Jazyk (SK): ' + (details.language_sk || '-') + '<br>' +
                    'Jazyk (EN): ' + (details.language_en || '-') + '<br>' +
                    'Žáner (SK): ' + (details.genre_sk || '-') + '<br>' +
                    'Žáner (EN): ' + (details.genre_en || '-');
            }

            $('#modal-content').html(content);
            new bootstrap.Modal($('#detailModal')).show();
        });
    });
</script>

<!-- Modal s detailami laureátov-->
<div class="modal fade" id="detailModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Detail laureáta</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="modal-content" style="padding: 10px">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Zavrieť</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
<?php
$pdo = null;
?>