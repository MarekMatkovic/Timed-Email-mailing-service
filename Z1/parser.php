<?php
require_once ("config.php");
function parseCSV($filename){
    $handle = fopen($filename, "r");
    $data=array();
    while(($row = fgetcsv($handle, 0, ";")) !== FALSE){
        $data[]=array_filter($row); // push non-empty values
    }
    fclose($handle);
    unset($data[0]);
    return $data;
}
$laureates= parseCSV("nobel_v5.2_FYZ.csv");
echo "<pre>";
print_r($laureates);
echo "</pre>";