<?php
require 'config.php';
header('Content-Type: application/json');

$db = getDB();
$result = $db->query("SELECT * FROM simulations ORDER BY created_at DESC LIMIT 20");

$simulations = [];
while ($row = $result->fetch_assoc()) {
    $simulations[] = $row;
}

echo json_encode($simulations);
$db->close();
?>