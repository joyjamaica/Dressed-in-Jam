<?php
    session_start();

    if (!isset($_SESSION['logged-in']) || $_SESSION['logged-in'] !== true
        || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
        http_response_code(403);
        exit('Access denied.');
    }

    include('dbcon.php');

    if(isset($_GET['id'])){
        $id = $_GET['id'];

    }

    $status = "Approved";
    $query = "UPDATE customer_table set status = '$status' where id = '$id'";
    $result = mysqli_query($connection, $query);

    header("Location: manage_user.php");
    exit();
?>