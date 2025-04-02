<?php
require_once "../../../config.php";
require_once "Laureate.class.php";
session_start();

$isLoggedIn = (isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === true);
$username = $_SESSION['fullname'] ?? '';

$yearFilter = !empty($_GET['year']) ? $_GET['year'] : null;
$categoryFilter = !empty($_GET['category']) ? $_GET['category'] : null;

$ajaxUrl = "index.php?ajax=1";
if ($yearFilter) {
    $ajaxUrl .= "&year=" . urlencode($yearFilter);
}
if ($categoryFilter) {
    $ajaxUrl .= "&category=" . urlencode($categoryFilter);
}

// Vytvoríme inštanciu triedy Laureate
$laureateObj = new Laureate($pdo);

// Ak je požiadavka cez AJAX, vrátime JSON priamo z databázy
if (isset($_GET['ajax']) && $_GET['ajax'] == '1') {
    header('Content-Type: application/json');
    $laureates = $laureateObj->getLaureatesWithDetails($yearFilter, $categoryFilter);
    echo json_encode($laureates);
    exit();
}

// Získanie možností filtrovania pre formulár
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
    <script src="https://unpkg.com/vue@3/dist/vue.global.js"></script>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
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
            margin-bottom: 100px;
        }
        .content {
            padding: 1em 2em;
        }
        #text {
            padding: 10px;
        }
    </style>
</head>
<body>
<nav class="navbar navbar-light" style="background-color: #e3f2fd;">
    <div class="container-fluid">
        <a class="navbar-brand">Nobelove ceny</a>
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
    <!-- Tlačidlo "Pridať osobu" - zobrazí sa len prihláseným používateľom -->
    <form method="GET">
        <label for="year">Rok:</label>
        <select name="year" id="year">
            <option value="">Všetky</option>
            <?php foreach ($years as $year): ?>
                <option value="<?= htmlspecialchars($year) ?>" <?= ($year == $yearFilter ? 'selected' : '') ?>>
                    <?= htmlspecialchars($year) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label for="category">Kategória:</label>
        <select name="category" id="category">
            <option value="">Všetky</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?= htmlspecialchars($cat) ?>" <?= ($cat == $categoryFilter ? 'selected' : '') ?>>
                    <?= htmlspecialchars($cat) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <button type="submit">Filtrovať</button>
    </form>

    <!-- Tabuľka Laureátov -->
    <table id="laureates" class="display">
        <thead>
        <tr>
            <th>Meno</th>
            <?php if (!$yearFilter): ?>
                <th>Rok</th>
            <?php endif; ?>
            <th>Krajina</th>
            <?php if (!$categoryFilter): ?>
                <th>Kategória</th>
            <?php endif; ?>
        </tr>
        </thead>
        <tbody>
        <!-- Údaje budú načítané cez JavaScript -->
        </tbody>
    </table>
</div>


<!-- Modal s detailami laureátov -->
<div class="modal fade" id="detailModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Detail laureáta</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <!-- Formulár pre úpravu (editovateľný, skrytý na začiatku) -->
                <form id="editForm">
                    <input type="hidden" id="laureateId" name="id">
                    <div class="mb-3">
                        <label for="fullname" class="form-label">Meno</label>
                        <input type="text" class="form-control" id="fullname" name="fullname" required>
                    </div>
                    <div class="mb-3">
                        <label for="organization" class="form-label">Organizácia</label>
                        <input type="text" class="form-control" id="organization" name="organization">
                    </div>
                    <div class="mb-3">
                        <label for="sex" class="form-label">Pohlavie</label>
                        <input type="text" class="form-control" id="sex" name="sex" placeholder="M/F">
                    </div>
                    <div class="mb-3">
                        <label for="birth_year" class="form-label">Rok narodenia</label>
                        <input type="number" class="form-control" id="birth_year" name="birth_year">
                    </div>
                    <div class="mb-3">
                        <label for="death_year" class="form-label">Rok úmrtia</label>
                        <input type="number" class="form-control" id="death_year" name="death_year">
                    </div>
                </form>
                <!-- Read-only detail -->
                <div id="detailView"></div>
            </div>
            <div class="modal-footer">
                <?php if ($isLoggedIn): ?>
                    <button type="button" class="btn btn-warning" id="editBtn">Upraviť</button>
                    <button type="button" class="btn btn-success" id="saveBtn" style="display: none;">Uložiť zmeny</button>
                    <button type="button" class="btn btn-danger" id="deleteBtn">Zmazať</button>
                <?php endif; ?>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Zavrieť</button>
            </div>
        </div>
    </div>
</div>


<div id="addPersonApp">
    <!-- Tlačidlo "Pridať osobu" zobrazujeme len ak je používateľ prihlásený -->
    <button v-if="isLoggedIn" class="btn btn-primary mb-3" @click="openModal">Pridať osobu</button>

    <!-- Modal pre pridanie osoby -->
    <div class="modal fade" id="addPersonModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Pridať nového nositeľa Nobelovej ceny</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" @click="resetForm"></button>
                </div>
                <div class="modal-body">
                    <form @submit.prevent="submitForm">
                        <div class="mb-3">
                            <label for="newFullname" class="form-label">Meno</label>
                            <input type="text" class="form-control" id="newFullname" v-model="person.fullname" required>
                            <div class="text-danger" v-if="errors.fullname">{{ errors.fullname }}</div>
                        </div>
                        <div class="mb-3">
                            <label for="newSex" class="form-label">Pohlavie (M/F)</label>
                            <input type="text" class="form-control" id="newSex" v-model="person.sex">
                            <div class="text-danger" v-if="errors.sex">{{ errors.sex }}</div>
                        </div>
                        <div class="mb-3">
                            <label for="newBirthYear" class="form-label">Rok narodenia</label>
                            <input type="number" class="form-control" id="newBirthYear" v-model="person.birth_year">
                            <div class="text-danger" v-if="errors.birth_year">{{ errors.birth_year }}</div>
                        </div>
                        <div class="mb-3">
                            <label for="newDeathYear" class="form-label">Rok úmrtia</label>
                            <input type="number" class="form-control" id="newDeathYear" v-model="person.death_year">
                            <div class="text-danger" v-if="errors.death_year">{{ errors.death_year }}</div>
                        </div>
                        <div class="mb-3">
                            <label for="newOrganization" class="form-label">Organizácia</label>
                            <input type="text" class="form-control" id="newOrganization" v-model="person.organization">
                        </div>
                        <!-- Príklad sekcie pre ocenenia (voliteľné) -->
                        <div class="mb-3">
                            <label class="form-label">Ocenenia (voliteľné)</label>
                            <div v-for="(prize, index) in person.prizes" :key="index" class="border p-2 mb-2">
                                <div class="mb-1">
                                    <label class="form-label">Rok ocenenia</label>
                                    <input type="number" class="form-control" v-model="prize.year" required>
                                </div>
                                <div class="mb-1">
                                    <label class="form-label">Kategória</label>
                                    <input type="text" class="form-control" v-model="prize.category" required>
                                </div>
                                <!-- Extra polia pre literatúru -->
                                <div v-if="prize.category.toLowerCase() === 'literatúra' || prize.category.toLowerCase() === 'literatura'">
                                    <div class="mb-1">
                                        <label class="form-label">Jazyk (SK)</label>
                                        <input type="text" class="form-control" v-model="prize.language_sk">
                                    </div>
                                    <div class="mb-1">
                                        <label class="form-label">Jazyk (EN)</label>
                                        <input type="text" class="form-control" v-model="prize.language_en">
                                    </div>
                                    <div class="mb-1">
                                        <label class="form-label">Žáner (SK)</label>
                                        <input type="text" class="form-control" v-model="prize.genre_sk">
                                    </div>
                                    <div class="mb-1">
                                        <label class="form-label">Žáner (EN)</label>
                                        <input type="text" class="form-control" v-model="prize.genre_en">
                                    </div>
                                </div>
                                <div class="mb-1">
                                    <label class="form-label">Príspevok (SK)</label>
                                    <input type="text" class="form-control" v-model="prize.contribution_sk">
                                </div>
                                <div class="mb-1">
                                    <label class="form-label">Príspevok (EN)</label>
                                    <input type="text" class="form-control" v-model="prize.contribution_en">
                                </div>
                                <button type="button" class="btn btn-danger btn-sm" @click="removePrize(index)">Odstrániť ocenenie</button>
                            </div>
                            <button type="button" class="btn btn-secondary btn-sm" @click="addPrize">Pridať ocenenie</button>
                        </div>
                        <button type="submit" class="btn btn-primary">Odoslať</button>
                    </form>
                    <div class="mt-2 text-danger" v-if="submitError">{{ submitError }}</div>
                    <div class="mt-2 text-success" v-if="submitSuccess">{{ submitSuccess }}</div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" @click="resetForm">Zavrieť</button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        $.getJSON("<?= $ajaxUrl ?>", function(data) {
            const tableBody = $('#laureates tbody');
            data.forEach(function(row) {
                let cells = [];
                cells.push($('<td>').text(row.fullname || row.organization));
                <?php if (!$yearFilter): ?>
                cells.push($('<td>').text(row.year || ''));
                <?php endif; ?>
                cells.push($('<td>').text(row.country_name || ''));
                <?php if (!$categoryFilter): ?>
                cells.push($('<td>').text(row.category || ''));
                <?php endif; ?>
                const tr = $('<tr>').data('details', row);
                cells.forEach(function(cell) {
                    tr.append(cell);
                });
                tableBody.append(tr);
            });

            $('#laureates').DataTable({
                language: { url: "//cdn.datatables.net/plug-ins/1.13.8/i18n/sk.json" },
                pageLength: 10
            });

            // Po kliknutí na riadok zobrazíme modal s detailmi
            $('#laureates tbody').on('click', 'tr', function() {
                const details = $(this).data('details');
                // Predvyplníme read-only detail
                let content = 'Meno: ' + (details.fullname || '-') + '<br>' +
                    'Organizácia: ' + (details.organization || '-') + '<br>' +
                    'Pohlavie: ' + (details.sex || '-') + '<br>' +
                    'Rok narodenia: ' + (details.birth_year || '-') + '<br>' +
                    'Rok úmrtia: ' + (details.death_year || '-') + '<br>' +
                    'Krajina: ' + (details.country_name || '-') + '<br>' +
                    'Rok ocenenia: ' + (details.year || '-') + '<br>' +
                    'Kategória: ' + (details.category || '-') + '<br>' +
                    'Príspevok (SK): ' + (details.contribution_sk || '-') + '<br>' +
                    'Príspevok (EN): ' + (details.contribution_en || '-');
                if (details.category === 'Literatúra') {
                    content += '<br>Jazyk (SK): ' + (details.language_sk || '-') + '<br>' +
                        'Jazyk (EN): ' + (details.language_en || '-') + '<br>' +
                        'Žáner (SK): ' + (details.genre_sk || '-') + '<br>' +
                        'Žáner (EN): ' + (details.genre_en || '-');
                }
                $('#detailView').html(content);

                // Predvyplníme editačný formulár
                $('#laureateId').val(details.id);
                $('#fullname').val(details.fullname || '');
                $('#organization').val(details.organization || '');
                $('#sex').val(details.sex || '');
                $('#birth_year').val(details.birth_year || '');
                $('#death_year').val(details.death_year || '');

                // Zobrazíme najprv len detail (read-only)
                $('#editForm').hide();
                $('#detailView').show();
                <?php if ($isLoggedIn): ?>
                $('#editBtn').show();
                $('#saveBtn').hide();
                <?php endif; ?>
                new bootstrap.Modal($('#detailModal')).show();
            });
        });



        // Prepnutie modalu do editačného režimu
        $('#editBtn').on('click', function() {
            $('#detailView').hide();
            $('#editForm').show();
            $('#editBtn').hide();
            $('#saveBtn').show();
        });

        // Uloženie zmien – AJAX PUT požiadavka
        $('#saveBtn').on('click', function() {
            const id = $('#laureateId').val();
            const updatedData = {
                fullname:     $('#fullname').val(),
                organization: $('#organization').val(),
                sex:          $('#sex').val(),
                birth_year:   $('#birth_year').val(),
                death_year:   $('#death_year').val()
            };
            $.ajax({
                url: "api.php?route=laureates/" + id,
                method: "PUT",
                data: JSON.stringify(updatedData),
                contentType: "application/json",
                success: function(resp) {
                    showToast("Úprava úspešná", "Zmeny boli uložené", "bg-success");
                    // Voliteľne: aktualizujte zobrazenie bez reloadu, alebo použite setTimeout pre reload
                    setTimeout(() => location.reload(), 1500);
                },
                error: function(xhr) {
                    showToast("Chyba pri úprave", xhr.responseText, "bg-danger");
                }
            });
        });

        // Vymazanie záznamu – AJAX DELETE požiadavka
        $('#deleteBtn').on('click', function() {
            const id = $('#laureateId').val();
            // Namiesto confirm() môžete použiť vlastný modal, ale pre jednoduchosť tu priamo vyvoláme DELETE
            $.ajax({
                url: "api.php?route=laureates/" + id,
                method: "DELETE",
                success: function(resp) {
                    showToast("Vymazanie úspešné", "Záznam bol vymazaný", "bg-success");
                    setTimeout(() => location.reload(), 1500);
                },
                error: function(xhr) {
                    showToast("Chyba pri mazaní", xhr.responseText, "bg-danger");
                }
            });
        });
        $('#addPersonBtn').on('click', function() {
            $('#addPersonForm')[0].reset();
            $('#prizesContainer').empty();
            $('#addPersonError').text('');
            new bootstrap.Modal($('#addPersonModal')).show();
        });

        // Pridanie dynamických polí pre ocenenie
        $('#addPrizeBtn').on('click', function() {
            const prizeIndex = $('#prizesContainer .prizeItem').length;
            const prizeHtml = `
            <div class="prizeItem mb-2" data-index="${prizeIndex}">
                <div class="mb-1">
                    <label class="form-label">Rok ocenenia</label>
                    <input type="number" class="form-control prizeYear" name="prizes[${prizeIndex}][year]" required>
                </div>
                <div class="mb-1">
                    <label class="form-label">Kategória</label>
                    <input type="text" class="form-control prizeCategory" name="prizes[${prizeIndex}][category]" required>
                </div>
                <div class="mb-1">
                    <label class="form-label">Príspevok (SK)</label>
                    <input type="text" class="form-control prizeContributionSk" name="prizes[${prizeIndex}][contribution_sk]">
                </div>
                <div class="mb-1">
                    <label class="form-label">Príspevok (EN)</label>
                    <input type="text" class="form-control prizeContributionEn" name="prizes[${prizeIndex}][contribution_en]">
                </div>
                <!-- Tieto polia sa zobrazia len pre kategóriu Literatúra -->
                <div class="literatureFields" style="display: none;">
                    <div class="mb-1">
                        <label class="form-label">Jazyk (SK)</label>
                        <input type="text" class="form-control prizeLanguageSk" name="prizes[${prizeIndex}][language_sk]">
                    </div>
                    <div class="mb-1">
                        <label class="form-label">Jazyk (EN)</label>
                        <input type="text" class="form-control prizeLanguageEn" name="prizes[${prizeIndex}][language_en]">
                    </div>
                    <div class="mb-1">
                        <label class="form-label">Žáner (SK)</label>
                        <input type="text" class="form-control prizeGenreSk" name="prizes[${prizeIndex}][genre_sk]">
                    </div>
                    <div class="mb-1">
                        <label class="form-label">Žáner (EN)</label>
                        <input type="text" class="form-control prizeGenreEn" name="prizes[${prizeIndex}][genre_en]">
                    </div>
                </div>
                <button type="button" class="btn btn-danger btn-sm removePrizeBtn">Odstrániť ocenenie</button>
                <hr>
            </div>`;
            $('#prizesContainer').append(prizeHtml);
        });

        // Dynamicky zobraziť extra polia pre ocenenia, ak kategória je Literatúra
        $(document).on('input', '.prizeCategory', function() {
            const value = $(this).val().toLowerCase();
            const container = $(this).closest('.prizeItem').find('.literatureFields');
            if (value === 'literatúra' || value === 'literatura') {
                container.show();
            } else {
                container.hide();
            }
        });

        // Odstránenie ocenenia
        $(document).on('click', '.removePrizeBtn', function() {
            $(this).closest('.prizeItem').remove();
        });

        // Uloženie novej osoby s oceneniami
        $('#saveNewPersonBtn').on('click', function() {
            // Získame údaje z formulára
            const formData = $('#addPersonForm').serializeArray();
            let dataObj = {};
            formData.forEach(function(item) {
                if (item.name.indexOf('prizes') !== -1) {
                    const match = item.name.match(/prizes\[(\d+)\]\[(\w+)\]/);
                    if (match) {
                        const index = match[1];
                        const key = match[2];
                        if (!dataObj.prizes) {
                            dataObj.prizes = [];
                        }
                        if (!dataObj.prizes[index]) {
                            dataObj.prizes[index] = {};
                        }
                        dataObj.prizes[index][key] = item.value;
                    }
                } else {
                    dataObj[item.name] = item.value;
                }
            });

            $.ajax({
                url: "api.php?route=laureates",
                method: "POST",
                data: JSON.stringify(dataObj),
                contentType: "application/json",
                success: function(resp) {
                    if (resp.data) {
                        alert("Osoba úspešne pridaná!");
                        location.reload();
                    } else {
                        alert(resp.message || "Osoba úspešne pridaná");
                        location.reload();
                    }
                },
                error: function(xhr) {
                    let msg = "Chyba pri pridávaní osoby";
                    try {
                        const errObj = JSON.parse(xhr.responseText);
                        if (errObj.message) {
                            msg = errObj.message;
                        }
                    } catch(e) {}
                    $('#addPersonError').text(msg);
                }
            });
        });


    });
</script>
<script>
    const { createApp, ref, reactive } = Vue;

    createApp({
        data() {
            return {
                isLoggedIn: <?= json_encode($isLoggedIn) ?>,
                person: {
                    fullname: '',
                    sex: '',
                    birth_year: '',
                    death_year: '',
                    organization: '',
                    prizes: [] // pole ocenenií
                },
                errors: {},
                submitError: '',
                submitSuccess: ''
            }
        },
        methods: {
            openModal() {
                // Reset formulára
                this.resetForm();
                // Otvorí modal cez Bootstrap (predpokladáme, že Bootstrap JS už je načítaný)
                const modalEl = document.getElementById('addPersonModal');
                const modal = new bootstrap.Modal(modalEl);
                modal.show();
            },
            resetForm() {
                this.person = {
                    fullname: '',
                    sex: '',
                    birth_year: '',
                    death_year: '',
                    organization: '',
                    prizes: []
                };
                this.errors = {};
                this.submitError = '';
                this.submitSuccess = '';
            },
            addPrize() {
                this.person.prizes.push({
                    year: '',
                    category: '',
                    contribution_sk: '',
                    contribution_en: '',
                    language_sk: '',
                    language_en: '',
                    genre_sk: '',
                    genre_en: ''
                });
            },
            removePrize(index) {
                this.person.prizes.splice(index, 1);
            },
            validateForm() {
                this.errors = {};
                let valid = true;
                if (!this.person.fullname.trim()) {
                    this.errors.fullname = "Meno je povinné.";
                    valid = false;
                }
                if (this.person.sex && !['M', 'F'].includes(this.person.sex.toUpperCase())) {
                    this.errors.sex = "Pohlavie musí byť 'M' alebo 'F'.";
                    valid = false;
                }
                if (this.person.birth_year && isNaN(Number(this.person.birth_year))) {
                    this.errors.birth_year = "Rok narodenia musí byť číslo.";
                    valid = false;
                }
                if (this.person.death_year && isNaN(Number(this.person.death_year))) {
                    this.errors.death_year = "Rok úmrtia musí byť číslo.";
                    valid = false;
                }
                // Môžete pridať ďalšie validácie, napr. pre ocenenia
                this.person.prizes.forEach((prize, index) => {
                    if (!prize.year) {
                        this.errors["prize_year_" + index] = "Rok ocenenia je povinný.";
                        valid = false;
                    }
                    if (!prize.category.trim()) {
                        this.errors["prize_category_" + index] = "Kategória ocenenia je povinná.";
                        valid = false;
                    }
                });
                return valid;
            },
            async submitForm() {
                if (!this.validateForm()) {
                    return;
                }
                try {
                    const response = await fetch("api.php?route=laureates", {
                        method: "POST",
                        headers: {
                            "Content-Type": "application/json"
                        },
                        body: JSON.stringify(this.person)
                    });
                    const respData = await response.json();
                    if (response.ok) {
                        this.submitSuccess = "Osoba úspešne pridaná!";
                        // Možno zavolajte location.reload() alebo aktualizujte zobrazenie
                        setTimeout(() => location.reload(), 1500);
                    } else {
                        this.submitError = respData.message || "Chyba pri pridávaní osoby.";
                    }
                } catch (error) {
                    this.submitError = "Chyba pri odosielaní požiadavky.";
                }
            }
        }
    }).mount("#addPersonApp");
</script>
<div aria-live="polite" aria-atomic="true" class="position-fixed bottom-0 end-0 p-3" style="z-index: 9999">
    <div id="notificationToast" class="toast" role="alert" aria-live="assertive" aria-atomic="true">
        <div class="toast-header">
            <strong class="me-auto" id="toastTitle"></strong>
            <small>Teraz</small>
            <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
        <div class="toast-body" id="toastBody"></div>
    </div>
</div>
<script>
    function showToast(title, message, bgClass = 'bg-success') {
        // Nastavíme titul a obsah toastu
        const toastTitle = document.getElementById('toastTitle');
        const toastBody = document.getElementById('toastBody');
        toastTitle.textContent = title;
        toastBody.textContent = message;

        // Nastavíme farbu toastu
        const toastEl = document.getElementById('notificationToast');
        // Odstránime predchádzajúce triedy, ak existujú
        toastEl.classList.remove('bg-success', 'bg-danger', 'bg-warning');
        toastEl.classList.add(bgClass);

        // Vytvoríme a zobrazíme toast pomocou Bootstrap
        const toast = new bootstrap.Toast(toastEl);
        toast.show();
    }
</script>
</body>
</html>
<?php
$pdo = null;
?>
