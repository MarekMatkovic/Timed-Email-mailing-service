<?php

use OpenApi\Annotations as OA;
/**
 * @OA\Info(
 *   title="My first API",
 *   version="1.0.0",
 *   @OA\Contact(
 *     email="support@example.com"
 *   )
 * )
 */


class Laureate{
    private $db;
    public function __construct($db){
        $this->db = $db;
    }
    //Get all records
    public function index($filters = []) {
        $sql = "SELECT * FROM laureates WHERE 1";
        $params = [];

        if (isset($filters['gender']) && $filters['gender'] !== '') {
            $sql .= " AND gender = :gender";
            $params[':gender'] = $filters['gender'];
        }
        if (isset($filters['birth']) && $filters['birth'] !== '') {
            $sql .= " AND birth = :birth";
            $params[':birth'] = $filters['birth'];
        }
        if (isset($filters['organization']) && $filters['organization'] !== '') {
            $sql .= " AND organization = :organization";
            $params[':organization'] = $filters['organization'];
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    public function exists($fullname) {
        $sql = "SELECT COUNT(*) as cnt FROM laureates WHERE fullname = :fullname";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':fullname' => $fullname]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['cnt'] > 0;
    }
    // Get one record
    /**
     * Get a product.
     *
     * @OA\Get(
     *     tags={"laureates"},
     *     path="/laureates/{id}",
     *     operationId="show",
     *     @OA\PathParameter(
     *         name="id",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="successful operation",
     *         @OA\Header(
     *             header="X-Rate-Limit",
     *             description="calls per hour allowed by the user",
     *             @OA\Schema(
     *                 type="integer",
     *                 format="int32"
     *             )
     *         ),
     *         @OA\MediaType(mediaType="application/json", @OA\Schema(ref="#/components/schemas/Laureates"))
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Not Found"
     *     )
     * )
     *
     * @param ?int $id the product id
     */
    public function show($id){
        $stmt = $this->db->prepare("SELECT id, fullname, organization, sex, birth_year, death_year
FROM laureates
WHERE id = :id");
        $stmt->bindParam(":id", $id);
        try{
            $stmt->execute();
        } catch(PDOException $e){
            return "Error: " . $e->getMessage();
        }
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    //Create a new record
    /**
     * Add a product.
     *
     * @OA\Post(
     *     path="/laureates",
     *     tags={"laureates"},
     *     summary="Add products",
     *     operationId="store",
     *     @OA\Response(
     *         response=200,
     *         description="successful operation",
     *         @OA\JsonContent(ref="#/components/schemas/Product")
     *     ),
     *     @OA\RequestBody(
     *         description="New product",
     *         required=true,
     *         @OA\MediaType(
     *             mediaType="application/json",
     *             @OA\Schema(
     *                 type="array",
     *                 @OA\Items(ref="#/components/schemas/Laureates")
     *             )
     *         )
     *     )
     * )
     */
    public function store( $sex, $birth_year, $death_year,$fullname, $organization) {
        try {
            // Konvertujeme prázdne hodnoty na null a prevod na integer, ak sú zadané
            $birth_year = ($birth_year === null || $birth_year === '') ? null : (int)$birth_year;
            $death_year = ($death_year === null || $death_year === '') ? null : (int)$death_year;

            $sql = "INSERT INTO laureates (fullname, organization, sex, birth_year, death_year)
                    VALUES (:fullname, :organization, :sex, :birth_year, :death_year)";
            $stmt = $this->db->prepare($sql);

            $stmt->bindParam(':fullname', $fullname, PDO::PARAM_STR);
            $stmt->bindParam(':organization', $organization, PDO::PARAM_STR);
            $stmt->bindParam(':sex', $sex, PDO::PARAM_STR);
            $stmt->bindParam(':birth_year', $birth_year, PDO::PARAM_INT);
            $stmt->bindParam(':death_year', $death_year, PDO::PARAM_INT);

            if (!$stmt->execute()) {
                error_log("Chyba pri exekúcii INSERT do laureates: " . print_r($stmt->errorInfo(), true));
                return false;
            }

            $newId = $this->db->lastInsertId();
            error_log("lastInsertId() vrátilo: " . $newId);

            if (!$newId) {
                return false;
            }

            return $newId;
        } catch (PDOException $e) {
            error_log("PDOException v store(): " . $e->getMessage());
            return false;
        }
    }
    public function addPrize($laureateId, $year, $category, $contribution_sk, $contribution_en,
                             $language_sk = null, $language_en = null, $genre_sk = null, $genre_en = null) {
        try {
            // Konverzia roku na integer
            $year = ($year === null || $year === '') ? null : (int)$year;
            $detailsId = null;
            // Ak je kategória Literatúra, vložíme dodatočné detaily
            if (strtolower($category) === 'literatúra' || strtolower($category) === 'literatura') {
                $sqlDetails = "INSERT INTO prize_details (language_sk, language_en, genre_sk, genre_en)
                               VALUES (:language_sk, :language_en, :genre_sk, :genre_en)";
                $stmtDetails = $this->db->prepare($sqlDetails);
                $stmtDetails->bindParam(':language_sk', $language_sk, PDO::PARAM_STR);
                $stmtDetails->bindParam(':language_en', $language_en, PDO::PARAM_STR);
                $stmtDetails->bindParam(':genre_sk', $genre_sk, PDO::PARAM_STR);
                $stmtDetails->bindParam(':genre_en', $genre_en, PDO::PARAM_STR);
                if (!$stmtDetails->execute()) {
                    error_log("Chyba pri vkladaní do prize_details: " . print_r($stmtDetails->errorInfo(), true));
                    return false;
                }
                $detailsId = $this->db->lastInsertId();
            }

            // Vloženie ocenenia do tabuľky prizes
            $sql = "INSERT INTO prizes (year, category, contribution_sk, contribution_en, details_id)
                    VALUES (:year, :category, :contribution_sk, :contribution_en, :details_id)";
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':year', $year, PDO::PARAM_INT);
            $stmt->bindParam(':category', $category, PDO::PARAM_STR);
            $stmt->bindParam(':contribution_sk', $contribution_sk, PDO::PARAM_STR);
            $stmt->bindParam(':contribution_en', $contribution_en, PDO::PARAM_STR);
            // Ak nie je relevantné (napr. pre iné kategórie), môže byť null
            $stmt->bindValue(':details_id', $detailsId, PDO::PARAM_INT);

            if (!$stmt->execute()) {
                error_log("Chyba pri vkladaní do prizes: " . print_r($stmt->errorInfo(), true));
                return false;
            }

            $prizeId = $this->db->lastInsertId();
            if (!$prizeId) {
                return false;
            }

            // Vytvorenie prepojenia medzi nositeľom a ocenením
            $sql2 = "INSERT INTO laureates_prizes (laureate_id, prize_id) VALUES (:laureate_id, :prize_id)";
            $stmt2 = $this->db->prepare($sql2);
            $stmt2->bindValue(':laureate_id', $laureateId, PDO::PARAM_INT);
            $stmt2->bindValue(':prize_id', $prizeId, PDO::PARAM_INT);
            if (!$stmt2->execute()) {
                error_log("Chyba pri vkladaní do laureates_prizes: " . print_r($stmt2->errorInfo(), true));
                return false;
            }
            return $prizeId;
        } catch (PDOException $e) {
            error_log("PDOException v addPrize: " . $e->getMessage());
            return false;
        }
    }
    //Update a record
    public function update($id, $gender= null, $birthdate= null, $deathdate = null, $fullname = null, $organization = null) {

        $sql = "UPDATE laureates 
            SET fullname = :fullname,
                organization = :organization,
                sex = :sex,
                birth_year = :birth_year,
                death_year = :death_year
            WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':fullname', $fullname, PDO::PARAM_STR);
        $stmt->bindParam(':organization', $organization, PDO::PARAM_STR);
        $stmt->bindParam(':sex', $gender, PDO::PARAM_STR);
        $stmt->bindParam(':birth_year', $birthdate, PDO::PARAM_INT);
        $stmt->bindParam(':death_year', $deathdate, PDO::PARAM_INT);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);

        try {
            $stmt->execute();
        } catch (PDOException $e) {
            return "Error: " . $e->getMessage();
        }
        return 0;
    }
    //Delete a record
    public function destroy($id){

        try{
            $this->db->beginTransaction();

            // 1) Vymažeme väzby z laureates_countries
            $stmt = $this->db->prepare("DELETE FROM laureates_countries WHERE laureate_id = :id");
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            $stmt->execute();

            // 2) Vymažeme väzby z laureates_prizes
            $stmt = $this->db->prepare("DELETE FROM laureates_prizes WHERE laureate_id = :id");
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            $stmt->execute();

            // 3) Vymažeme samotného laureáta
            $stmt = $this->db->prepare("DELETE FROM laureates WHERE id = :id");
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            $stmt->execute();

            // Všetko prebehlo v poriadku, potvrdíme transakciu
            $this->db->commit();
            return 0;
        } catch(PDOException $e){
            return "Error: " . $e->getMessage();
        }
        return 0;
    }
    /**
     * Získanie zoznamu laureátov s detailmi (join medzi viacerými tabuľkami)
     * Podporuje filtrovanie podľa roku a kategórie.
     *
     * @param mixed $year - rok, alebo NULL
     * @param mixed $category - kategória, alebo NULL
     * @return array - pole záznamov s detailmi
     */
    public function getLaureatesWithDetails($year = null, $category = null) {
        $sql = "SELECT 
                l.id AS id,
                l.fullname,
                l.organization,
                l.sex,
                l.birth_year,
                l.death_year,
                c.country_name,
                p.year,
                p.category,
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
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':year' => $year, ':category' => $category]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


// TODO: Implement method inserting more than one laureate.
//// TODO: Implement method for inserting laureate with Prize.
}