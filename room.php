<?php
/**
 * ============================================
 * MEAL MAFIA - Room Page
 * ============================================
 * Shows room details: participants, food menu,
 * and combined order list for group ordering.
 */

session_start();

if (!isset($_SESSION['user_name'])) {
    header('Location: index.html');
    exit;
}

$userName = $_SESSION['user_name'];
require_once 'db.php';

// Get room code from URL
$roomCode = strtoupper(trim($_GET['code'] ?? ''));

if ($roomCode === '') {
    header('Location: create_room.php');
    exit;
}

// Fetch room details
$stmt = $conn->prepare("SELECT id, room_name, room_code FROM rooms WHERE room_code = ?");
$stmt->bind_param("s", $roomCode);
$stmt->execute();
$roomResult = $stmt->get_result();

if ($roomResult->num_rows === 0) {
    header('Location: create_room.php');
    exit;
}

$room   = $roomResult->fetch_assoc();
$roomId = $room['id'];
$stmt->close();

// ---------- Handle ADD FOOD to order ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {

    if ($_POST['action'] === 'add_food') {
        $foodId = intval($_POST['food_id'] ?? 0);

        if ($foodId > 0) {
            $ins = $conn->prepare("INSERT INTO orders (room_id, user_name, food_id) VALUES (?, ?, ?)");
            $ins->bind_param("isi", $roomId, $userName, $foodId);
            $ins->execute();
            $ins->close();
        }

        // Redirect to prevent form resubmission
        header("Location: room.php?code=" . $roomCode);
        exit;
    }

    if ($_POST['action'] === 'remove_order') {
        $orderId = intval($_POST['order_id'] ?? 0);

        if ($orderId > 0) {
            // Only allow removing own orders
            $del = $conn->prepare("DELETE FROM orders WHERE id = ? AND user_name = ? AND room_id = ?");
            $del->bind_param("isi", $orderId, $userName, $roomId);
            $del->execute();
            $del->close();
        }

        header("Location: room.php?code=" . $roomCode);
        exit;
    }
}

// ---------- Fetch Participants ----------
$partStmt = $conn->prepare("SELECT user_name FROM room_users WHERE room_id = ?");
$partStmt->bind_param("i", $roomId);
$partStmt->execute();
$participants = $partStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$partStmt->close();

// ---------- Fetch All Foods ----------
$foodsResult = $conn->query("SELECT id, name, price, image_url FROM foods ORDER BY price ASC");
$allFoods = $foodsResult->fetch_all(MYSQLI_ASSOC);

// ---------- Fetch Orders for this Room ----------
$orderStmt = $conn->prepare(
    "SELECT o.id AS order_id, o.user_name, f.name AS food_name, f.price
     FROM orders o
     JOIN foods f ON o.food_id = f.id
     WHERE o.room_id = ?
     ORDER BY o.id DESC"
);
$orderStmt->bind_param("i", $roomId);
$orderStmt->execute();
$orders = $orderStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$orderStmt->close();

// Calculate total
$totalPrice = 0;
foreach ($orders as $o) {
    $totalPrice += $o['price'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($room['room_name']); ?> - Meal Mafia</title>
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

        <!-- Room Header with name and code -->
        <div class="room-header">
            <div>
                <h2>🏠 <?php echo htmlspecialchars($room['room_name']); ?></h2>
                <p style="color: var(--text-muted); font-size: 0.9rem; margin-top: 4px;">
                    Share the code with friends to invite them!
                </p>
            </div>
            <div style="text-align: center;">
                <div class="room-code-badge" onclick="copyRoomCode('<?php echo $roomCode; ?>')"
                     style="cursor: pointer;" title="Click to copy">
                    <?php echo $roomCode; ?>
                </div>
                <p style="color: var(--text-muted); font-size: 0.75rem; margin-top: 6px;">Click to copy</p>
            </div>
        </div>

        <!-- Room Layout: Sidebar + Main -->
        <div class="room-layout">

            <!-- LEFT: Participants Panel -->
            <div>
                <div class="participants-panel">
                    <h3>👥 Participants (<?php echo count($participants); ?>)</h3>
                    <?php foreach ($participants as $p): ?>
                        <div class="participant-item">
                            <div class="participant-avatar">
                                <?php echo strtoupper(substr($p['user_name'], 0, 1)); ?>
                            </div>
                            <span class="participant-name">
                                <?php echo htmlspecialchars($p['user_name']); ?>
                                <?php if ($p['user_name'] === $userName): ?>
                                    <span style="color: var(--primary); font-size: 0.8rem;">(You)</span>
                                <?php endif; ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Combined Order List -->
                <div class="order-list" style="margin-top: 20px;">
                    <h3>📋 Combined Orders</h3>
                    <?php if (count($orders) > 0): ?>
                        <?php foreach ($orders as $o): ?>
                            <div class="order-item">
                                <div>
                                    <div class="order-item-food"><?php echo htmlspecialchars($o['food_name']); ?></div>
                                    <div class="order-item-user">by <?php echo htmlspecialchars($o['user_name']); ?></div>
                                </div>
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <span class="order-item-price">₹<?php echo number_format($o['price'], 2); ?></span>
                                    <?php if ($o['user_name'] === $userName): ?>
                                        <form method="POST" style="display:inline;">
                                            <input type="hidden" name="action" value="remove_order">
                                            <input type="hidden" name="order_id" value="<?php echo $o['order_id']; ?>">
                                            <button type="submit" class="btn" title="Remove"
                                                    style="padding:4px 8px; background:rgba(196,30,58,0.2); color:#FF6B7A;
                                                           border-radius:6px; font-size:0.8rem; border:none; cursor:pointer;">
                                                ✕
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>

                        <!-- Total -->
                        <div class="order-total">
                            <span>Total</span>
                            <span class="price">₹<?php echo number_format($totalPrice, 2); ?></span>
                        </div>
                    <?php else: ?>
                        <p style="color: var(--text-muted); text-align: center; padding: 20px;">
                            No orders yet. Pick items from the menu! →
                        </p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- RIGHT: Food Menu for Selection -->
            <div>
                <h3 style="font-size: 1.2rem; margin-bottom: 16px; color: var(--text-white);
                           animation: fadeIn 0.5s ease-out;">
                    🍽️ Pick Your Food
                </h3>
                <div class="food-grid">
                    <?php foreach ($allFoods as $food): ?>
                        <div class="food-card">
                            <div class="food-card-img-wrapper">
                                <img src="<?php echo htmlspecialchars($food['image_url']); ?>"
                                     alt="<?php echo htmlspecialchars($food['name']); ?>"
                                     class="food-card-img"
                                     onerror="this.src='images/placeholder.jpg';">
                            </div>
                            <div class="food-card-body">
                                <div class="food-card-name"><?php echo htmlspecialchars($food['name']); ?></div>
                                <div class="food-card-price"><?php echo number_format($food['price'], 2); ?></div>
                                <form method="POST">
                                    <input type="hidden" name="action" value="add_food">
                                    <input type="hidden" name="food_id" value="<?php echo $food['id']; ?>">
                                    <button type="submit" class="btn btn-primary btn-full">
                                        + Add to Order
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

        </div>
    </div>

    <!-- ========== FOOTER ========== -->
    <footer class="footer" style="margin-top: 40px;">
        <p>&copy; 2026 <span>Meal Mafia</span> &mdash; Built with ❤️ for College Project</p>
    </footer>

    <script src="script.js"></script>
</body>
</html>
