<?php
/**
 * ============================================
 * MEAL MAFIA - Join Room (Redirect Handler)
 * ============================================
 * This file handles direct join room requests.
 * Main logic is in create_room.php, this redirects there.
 */

session_start();

if (!isset($_SESSION['user_name'])) {
    header('Location: index.html');
    exit;
}

// If a room code is passed via GET, redirect to room
if (isset($_GET['code'])) {
    $code = strtoupper(trim($_GET['code']));
    require_once 'db.php';

    $userName = $_SESSION['user_name'];

    // Find the room
    $stmt = $conn->prepare("SELECT id FROM rooms WHERE room_code = ?");
    $stmt->bind_param("s", $code);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $room = $result->fetch_assoc();
        $roomId = $room['id'];

        // Check if user already in room
        $check = $conn->prepare("SELECT id FROM room_users WHERE room_id = ? AND user_name = ?");
        $check->bind_param("is", $roomId, $userName);
        $check->execute();

        if ($check->get_result()->num_rows === 0) {
            // Add user to room
            $insert = $conn->prepare("INSERT INTO room_users (room_id, user_name) VALUES (?, ?)");
            $insert->bind_param("is", $roomId, $userName);
            $insert->execute();
            $insert->close();
        }
        $check->close();

        header("Location: room.php?code=" . $code);
        exit;
    }
    $stmt->close();
}

// Default: redirect to create_room page
header('Location: create_room.php');
exit;
?>
