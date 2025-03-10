<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);


$hostname = "localhost";
$username = "xmatkovic";
$password = "ManukyKelly1";
$database = "nobel_prizes";

//Pripojenie pomocou PDO
function connectDB($hostname, $database, $username, $password){
    try{
        $conn = new PDO("mysql:host=$hostname;dbname=$database", $username, $password);
        $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        return $conn;
    } catch(PDOException $e){
        echo "Connection failed: " . $e->getMessage();
        return null;
    }
}
//Pripojenie pomocou MySQLi Object-oriented
function connectMysqli($hostname, $database, $username, $password){
    $conn= new mysqli($hostname, $username, $password, $database);
    if($conn->connect_error){
        return null;
    }
    echo "Connected successfully";
    return $conn;
}

