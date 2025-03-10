<?php

require_once ("config.php");

$db= connectDB($hostname, $database, $username, $password);

function processStatement($stmt){
    if($stmt->execute()){
        return "New record created successfully";
    } else {
        return "Error: "  . $stmt->errorInfo();
    }
}
function insertLaureate($db, $firstname,$lastname,$organization,$sex, $birth_year, $death_year)
{
    $stmt= $db->prepare("INSERT INTO laureates (fullname, organization, sex, birth_year, death_year) VALUES (:fullname,:organization,:sex, :birth_year, :death_year)");

    $fullname = $firstname." ".$lastname;

    $stmt->bindParam(":fullname",$fullname,PDO::PARAM_STR);
    $stmt->bindParam(":organization",$organization,PDO::PARAM_STR);
    $stmt->bindParam(":sex", $sex, PDO::PARAM_STR);
    $stmt->bindParam(":birth_year", $birth_year, PDO::PARAM_INT);
    $stmt->bindParam(":death_year", $death_year, PDO::PARAM_INT);

    return processStatement($stmt);

}
function insertCountry($db, $country_name){
    $stmt= $db->prepare("INSERT INTO countries (country_name) VALUES (:country_name)");
    $stmt->bindParam(":country_name",$country_name,PDO::PARAM_STR);
    return processStatement($stmt);
}
function boundCountry($db, $country_id, $laureate_id){
    $stmt= $db->prepare("INSERT INTO laureates_countries (laureate_id, country_id) VALUES (:laureate_id,:country_id)");
    $stmt->bindParam(":laureate_id",$laureate_id,PDO::PARAM_INT);
    $stmt->bindParam(":country_id",$country_id,PDO::PARAM_INT);
    return processStatement($stmt);
}
function insertLaureateWithCountry($db, $first_name, $last_name,$organization, $sex, $birth_year, $death_year,$country_name){
    $db-> beginTransaction();
    $status= insertLaureate($db, $first_name, $last_name, $organization, $sex, $birth_year, $death_year);
    if(strpos($status,"Error") !== false){
        $db->rollBack();
        return $status;
    }
    $laureate_id = $db->lastInsertId();
    $status=insertCountry($db, $country_name);
    if(strpos($status,"Error") !== false){
        $db->rollBack();
        return $status;
    }
    $country_id = $db->lastInsertId();
    $status=boundCountry($db, $country_id, $laureate_id);
    if(strpos($status,"Error") !== false){
        $db->rollBack();
        return $status;
    }
    $db->commit();
    return $status;
}
function getLaureateWithCountry($db){
    $stmt= $db->prepare("SELECT laureates.fullname, laureates.sex, laureates.birth_year, laureates.death_year, countries.country_name FROM laureates 
    LEFT JOIN laureates_countries
        INNER JOIN countries ON laureates_countries.country_id=countries.id
        ON laureates.id=laureates_countries.laureate_id");
$stmt->execute();
$result = $stmt->fetchAll(PDO::FETCH_ASSOC);
return $result;
}
$status= insertLaureateWithCountry($db,"Peter","Doe",NULL, "M", "2003",NULL, "Slovakia" );
$result= getLaureateWithCountry($db);
echo "<pre>";
print_r($result);
echo "</pre>";
//$status= boundCountry($db,2,1);
//$status= insertLaureate($db, "Jane", "Doe", NULL, "M", "1900", NULL);
//$status = insertCountry($db, "Norway");
//echo $status;