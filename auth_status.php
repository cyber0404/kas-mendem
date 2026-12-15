<?php require 'config.php';header('Content-Type: application/json');header('Cache-Control: no-store');echo json_encode(['login'=>!empty($_SESSION['user']),'role'=>$_SESSION['user']['role']??null]);
