<?php
/**
 * ============================================
 * MEAL MAFIA - Create / Join Room Page
 * ============================================
 * Users can create a new room or join an existing one.
 * This serves as the room hub page.
 */

session_start();

if (!isset($_SESSION['user_name'])) {
    header('Location: index.html');
    exit;
}

$userName = $_SESSION['user_name'];
require_once 'db.php';

$error   = '';
$success = '';

// ---------- Handle CREATE ROOM ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create') {
    $roomName = trim($_POST['room_name'] ?? '');

    if ($roomName === '' || strlen($roomName) < 3) {
        $error = 'Room name must be at least 3 characters.';
    } else {
        // Generate a unique 6-character room code
        $roomCode = strtoupper(substr(md5(uniqid(rand(), true)), 0, 6));

        // Insert room into database
        $stmt = $conn->prepare("INSERT INTO rooms (room_name, room_code) VALUES (?, ?)");
        $stmt->bind_param("ss", $roomName, $roomCode);

        if ($stmt->execute()) {
            $roomId = $stmt->insert_id;

            // Add creator as first participant
            $stmt2 = $conn->prepare("INSERT INTO room_users (room_id, user_name) VALUES (?, ?)");
            $stmt2->bind_param("is", $roomId, $userName);
            $stmt2->execute();
            $stmt2->close();

            // Redirect to the room page
            header("Location: room.php?code=" . $roomCode);
            exit;
        } else {
            $error = 'Failed to create room. Please try again.';
        }
        $stmt->close();
    }
}

// ---------- Handle JOIN ROOM ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'join') {
    $roomCode = strtoupper(trim($_POST['room_code'] ?? ''));

    if ($roomCode === '') {
        $error = 'Please enter a room code.';
    } else {
        // Find the room
        $stmt = $conn->prepare("SELECT id FROM rooms WHERE room_code = ?");
        $stmt->bind_param("s", $roomCode);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $room = $result->fetch_assoc();
            $roomId = $room['id'];

            // Check if user is already in the room
            $check = $conn->prepare("SELECT id FROM room_users WHERE room_id = ? AND user_name = ?");
            $check->bind_param("is", $roomId, $userName);
            $check->execute();
            $checkResult = $check->get_result();

            if ($checkResult->num_rows === 0) {
                // Add user to room
                $insert = $conn->prepare("INSERT INTO room_users (room_id, user_name) VALUES (?, ?)");
                $insert->bind_param("is", $roomId, $userName);
                $insert->execute();
                $insert->close();
            }
            $check->close();

            // Redirect to room page
            header("Location: room.php?code=" . $roomCode);
            exit;
        } else {
            $error = 'Room not found. Please check the code.';
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rooms - Meal Mafia</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <div class="bg-animated"></div>

    <!-- ========== NAVBAR ========== -->
    <nav class="navbar">
        <a href="home.php" class="navbar-brand">🍕 Meal Mafia</a>
        <div class="navbar-links">
            <a href="order.php">Order Food</a>
            <a href="create_room.php">Rooms</a>
            <a href="home.php">Home</a>
        </div>
        <div class="navbar-user">
            Hello, <span><?php echo $userName; ?></span>
        </div>
    </nav>

    <!-- ========== MAIN CONTENT ========== -->
    <div class="page-container">
        <h1 class="page-title">👥 <span>Group Ordering</span></h1>
        <p class="page-subtitle">Create a room or join your friends to order together!</p>

        <!-- Error / Success Messages -->
        <?php if ($error): ?>
            <div class="msg msg-error"><?php echo $error; ?></div>
        <?php endif; ?>

        <!-- Room Actions: Create & Join side by side -->
        <div class="room-actions">

            <!-- CREATE ROOM -->
            <div class="room-card" id="createRoomCard">
                <h3>🏠 Create a Room</h3>
                <form method="POST" action="create_room.php" onsubmit="return validateCreateRoom(this);">
                    <input type="hidden" name="action" value="create">
                    <div class="form-group">
                        <label for="room_name">Room Name</label>
                        <input type="text" name="room_name" id="room_name" class="form-input"
                               placeholder="e.g. Hostel 5 Gang">
                    </div>
                    <button type="submit" class="btn btn-primary btn-full" id="createRoomBtn">
                        ✨ Create Room
                    </button>
                </form>
            </div>

            <!-- JOIN ROOM -->
            <div class="room-card" id="joinRoomCard">
                <h3>🔗 Join a Room</h3>
                <form method="POST" action="create_room.php" onsubmit="return validateJoinRoom(this);">
                    <input type="hidden" name="action" value="join">
                    <div class="form-group">
                        <label for="room_code">Room Code</label>
                        <input type="text" name="room_code" id="room_code" class="form-input"
                               placeholder="e.g. AB12CD" maxlength="6"
                               style="text-transform: uppercase; letter-spacing: 3px; text-align: center; font-weight: 700;">
                    </div>
                    <button type="submit" class="btn btn-accent btn-full" id="joinRoomBtn">
                        🚪 Join Room
                    </button>
                </form>
            </div>

        </div>
    </div>

    <!-- ========== MARQUEE ========== -->
    <div class="marquee-section">
        <marquee behavior="scroll" direction="left" scrollamount="4">
            <img src="images/butter_chicken.jpg" alt="Butter Chicken">
            <img src="images/biryani.jpg" alt="Biryani">
            <img src="images/burger.jpg" alt="Burger">
            <img src="images/pizza.jpg" alt="Pizza">
            <img src="images/dosa.jpg" alt="Dosa">
            <img src="images/coffee.jpg" alt="Coffee">
        </marquee>
    </div>

    <footer class="footer">
        <p>&copy; 2026 <span>Meal Mafia</span> &mdash; Built with ❤️ for College Project</p>
    </footer>

    <script src="script.js"></script>
</body>
</html>
