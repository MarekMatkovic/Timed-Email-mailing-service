<?php

require_once('../../../config.php');
require_once('Laureate.class.php');

header('Content-type: application/json');
header('Access-Control-Allow-Origin: *');

//https://node81.wente.fei.stuba.sk/Z1/cv2/api/v0/
$laureate = new Laureate($pdo);
$method = $_SERVER['REQUEST_METHOD'];
error_log("HTTP method: " . $_SERVER['REQUEST_METHOD']);

$route= explode('/', $_GET['route']);

switch ($method) {
    case 'GET':
        if ($route[0] === 'laureates' && count($route) == 1) {
            // Ak sú prítomné GET filtre (napr. gender, birth, organization), odovzdáme ich
            $filters = [];
            if (isset($_GET['gender'])) {
                $filters['gender'] = $_GET['gender'];
            }
            if (isset($_GET['birth'])) {
                $filters['birth'] = $_GET['birth'];
            }
            if (isset($_GET['organization'])) {
                $filters['organization'] = $_GET['organization'];
            }
            http_response_code(200);
            echo json_encode($laureate->index($filters));  // index() by mala podporovať filtre
            break;
        } elseif ($route[0] === 'laureates' && count($route) == 2 && is_numeric($route[1])) {
            $id = $route[1];
            $data = $laureate->show($id);
            if ($data) {
                http_response_code(200);
                echo json_encode($data);
                break;
            }
        }
        http_response_code(404);
        echo json_encode(['message' => 'Not found']);
        break;

    case 'POST':
        if ($route[0] === 'laureates' && count($route) == 1) {
            $data = json_decode(file_get_contents('php://input'), true);
            if (!$data) {
                http_response_code(400);
                echo json_encode(['message' => 'Neplatný JSON vstup']);
                break;
            }

            // Overenie povinného poľa fullname
            if (empty($data['fullname'])) {
                http_response_code(400);
                echo json_encode(['message' => 'Meno (fullname) je povinné']);
                break;
            }

            // Overenie duplicity
            if ($laureate->exists($data['fullname'])) {
                http_response_code(400);
                echo json_encode(['message' => 'Táto osoba už existuje v databáze']);
                break;
            }

            // Konverzia prázdnych hodnôt na null
            $sex          = isset($data['sex']) && $data['sex'] !== '' ? $data['sex'] : null;
            $birth_year   = isset($data['birth_year']) && $data['birth_year'] !== '' ? $data['birth_year'] : null;
            $death_year   = isset($data['death_year']) && $data['death_year'] !== '' ? $data['death_year'] : null;
            $fullname     = $data['fullname'];
            $organization = isset($data['organization']) && $data['organization'] !== '' ? $data['organization'] : null;

            // Vloženie osoby do DB
            $newID = $laureate->store($sex, $birth_year, $death_year, $fullname, $organization);
            if (!$newID) {
                http_response_code(400);
                echo json_encode(['message' => 'Chyba pri vkladaní osoby do databázy']);
                break;
            }

            // Spracovanie ocenení, ak sú prítomné
            $prizesAdded = [];
            if (isset($data['prizes']) && is_array($data['prizes'])) {
                foreach ($data['prizes'] as $prize) {
                    // Overenie povinných údajov pre ocenenie: year a category
                    if (!isset($prize['year']) || !isset($prize['category'])) {
                        continue;
                    }
                    $prizeYear = $prize['year'];
                    $prizeCategory = $prize['category'];
                    $contribution_sk = isset($prize['contribution_sk']) && $prize['contribution_sk'] !== '' ? $prize['contribution_sk'] : null;
                    $contribution_en = isset($prize['contribution_en']) && $prize['contribution_en'] !== '' ? $prize['contribution_en'] : null;

                    // Ak je kategória Literatúra, očakávame dodatočné údaje
                    if (strtolower($prizeCategory) === 'literatúra' || strtolower($prizeCategory) === 'literatura') {
                        $language_sk = isset($prize['language_sk']) && $prize['language_sk'] !== '' ? $prize['language_sk'] : null;
                        $language_en = isset($prize['language_en']) && $prize['language_en'] !== '' ? $prize['language_en'] : null;
                        $genre_sk    = isset($prize['genre_sk']) && $prize['genre_sk'] !== '' ? $prize['genre_sk'] : null;
                        $genre_en    = isset($prize['genre_en']) && $prize['genre_en'] !== '' ? $prize['genre_en'] : null;
                    } else {
                        $language_sk = $language_en = $genre_sk = $genre_en = null;
                    }

                    $prizeID = $laureate->addPrize($newID, $prizeYear, $prizeCategory, $contribution_sk, $contribution_en, $language_sk, $language_en, $genre_sk, $genre_en);
                    if ($prizeID) {
                        $prizesAdded[] = $prizeID;
                    }
                }
            }

            $new_laureate = $laureate->show($newID);
            http_response_code(201);
            echo json_encode([
                'message' => 'Osoba úspešne pridaná',
                'data' => $new_laureate,
                'prizes' => $prizesAdded
            ]);
            break;
        }
        http_response_code(400);
        echo json_encode(['message' => 'Bad request']);
        break;

    case 'PUT':
        if ($route[0] === 'laureates' && count($route) == 2 && is_numeric($route[1])) {
            $id = $route[1];
            $currentData = $laureate->show($id);
            if (!$currentData) {
                http_response_code(404);
                echo json_encode(['message' => 'Not found']);
                break;
            }

            $updatedData = json_decode(file_get_contents('php://input'), true);
            if (!$updatedData) {
                http_response_code(400);
                echo json_encode(['message' => 'Neplatný JSON vstup']);
                break;
            }

            // Ak niektoré polia neprídu, použijeme pôvodné hodnoty
            $fullname     = $updatedData['fullname']     ?? $currentData['fullname'];
            $organization = $updatedData['organization'] ?? $currentData['organization'];
            $sex          = $updatedData['sex']          ?? $currentData['sex'];
            $birth_year   = $updatedData['birth_year']   ?? $currentData['birth_year'];
            $death_year   = $updatedData['death_year']   ?? $currentData['death_year'];

            // Voláme metódu update
            $status = $laureate->update($id, $sex, $birth_year, $death_year, $fullname, $organization);
            // Ak sa vráti iné než 0, považujeme to za chybu
            if ($status !== 0) {
                http_response_code(400);
                echo json_encode(['message' => "Chyba pri aktualizácii"]);
                break;
            }

            // Úspešné dokončenie
            http_response_code(200);
            echo json_encode([
                'message' => "Aktualizované úspešne",
                'data' => [
                    'id'           => $id,
                    'fullname'     => $fullname,
                    'organization' => $organization,
                    'sex'          => $sex,
                    'birth_year'   => $birth_year,
                    'death_year'   => $death_year
                ]
            ]);
            break;
        }
        http_response_code(404);
        echo json_encode(['message' => 'Not found']);
        break;

    case 'DELETE':
        if ($route[0] === 'laureates' && count($route) == 2 && is_numeric($route[1])) {
            $id = $route[1];
            $exist = $laureate->show($id);
            if (!$exist) {
                http_response_code(404);
                echo json_encode(['message' => 'Not found']);
                break;
            }
            $status = $laureate->destroy($id);
            if ($status != 0) {
                http_response_code(400);
                echo json_encode(['message' => "Chyba pri mazaní"]);
                break;
            }
            http_response_code(200);
            echo json_encode(['message' => "Vymazané úspešne"]);
            break;
        }
        http_response_code(404);
        echo json_encode(['message' => 'Not found']);
        break;

    default:
        http_response_code(405);
        echo json_encode(['error' => 'Method Not Allowed']);
        break;
}
