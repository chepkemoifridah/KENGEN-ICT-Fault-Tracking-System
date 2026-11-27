<?php

session_start();

header("Content-Type: application/json");
header("Cache-Control: no-store, no-cache, must-revalidate");

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "technician") {
    http_response_code(403);
    echo json_encode(["error" => "Unauthorized"]);
    exit;
}

require_once "../config/database.php";

$technician_id = $_SESSION["user_id"];

// Find the latest unread notification.
$sql = "SELECT
            notifications.id,
            notifications.fault_id,
            notifications.message,
            faults.fault_number,
            faults.title
        FROM notifications
        LEFT JOIN faults
            ON notifications.fault_id = faults.id
        WHERE notifications.user_id = :user_id
        AND notifications.is_read = 0
        ORDER BY notifications.id DESC
        LIMIT 1";

$stmt = $pdo->prepare($sql);
$stmt->execute([
    ":user_id" => $technician_id
]);

$notification = $stmt->fetch(PDO::FETCH_ASSOC);

// Do not mark the notification as read here.
// It should remain unread until the technician opens it.


// Get the remaining unread count.
$countSql = "SELECT COUNT(*)
             FROM notifications
             WHERE user_id = :user_id
             AND is_read = 0";

$countStmt = $pdo->prepare($countSql);
$countStmt->execute([
    ":user_id" => $technician_id
]);

echo json_encode([
    "notification" => $notification ?: null,
    "unread_count" => (int) $countStmt->fetchColumn()
]);
