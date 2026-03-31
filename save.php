<?php
require 'config.php';
header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);

$db = getDB();
$stmt = $db->prepare("INSERT INTO simulations 
    (title, initial_amount, monthly_contribution, annual_return, years, currency, final_amount, total_invested, total_interest)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");

$stmt->bind_param("sdddiiddd",
    $data['title'],
    $data['initial_amount'],
    $data['monthly_contribution'],
    $data['annual_return'],
    $data['years'],
    $data['currency'],
    $data['final_amount'],
    $data['total_invested'],
    $data['total_interest']
);

$stmt->execute();
echo json_encode(['success' => true, 'id' => $db->insert_id]);
$db->close();
?>