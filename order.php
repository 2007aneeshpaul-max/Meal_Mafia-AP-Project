<?php
/**
 * ============================================
 * MEAL MAFIA - Order Food Page
 * ============================================
 * Users enter their budget and see food items
 * priced within that budget from the database.
 * They can add items to a session-based cart.
 */

session_start();

// Redirect if not logged in
if (!isset($_SESSION['user_name'])) {
    header('Location: index.html');
    exit;
}

$userName = $_SESSION['user_name'];

// Include database connection
require_once 'db.php';

// Initialize cart in session if not set
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// ---------- Handle ADD TO CART ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_to_cart') {
    $foodId = intval($_POST['food_id'] ?? 0);

    if ($foodId > 0) {
        // Check if item already in cart — if yes, increase quantity
        $found = false;
        foreach ($_SESSION['cart'] as &$item) {
            if ($item['food_id'] === $foodId) {
                $item['qty'] += 1;
                $found = true;
                break;
            }
        }
        unset($item);

        // If not found, add new entry
        if (!$found) {
            $_SESSION['cart'][] = ['food_id' => $foodId, 'qty' => 1];
        }
    }

    // Redirect back with budget preserved
    $budgetParam = isset($_POST['budget']) ? '?budget=' . urlencode($_POST['budget']) : '';
    header("Location: order.php" . $budgetParam);
    exit;
}

// Handle budget — accept from GET (redirect) or POST (form)
$budget = null;
$foods  = [];
$searched = false;

if (isset($_GET['budget']) && $_GET['budget'] !== '') {
    $budget = floatval($_GET['budget']);
    $searched = true;
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['budget']) && $_POST['budget'] !== '') {
    $budget = floatval($_POST['budget']);
    $searched = true;
}

if ($searched && $budget > 0) {
    // Fetch foods within budget using prepared statement
    $stmt = $conn->prepare("SELECT id, name, price, image_url FROM foods WHERE price <= ? ORDER BY price ASC");
    $stmt->bind_param("d", $budget);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $foods[] = $row;
    }
    $stmt->close();
}

// Count total items in cart for badge
$cartCount = 0;
foreach ($_SESSION['cart'] as $ci) {
    $cartCount += $ci['qty'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Food - Meal Mafia</title>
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
        <h1 class="page-title">🍽️ <span>Order Food</span></h1>
        <p class="page-subtitle">Enter your budget and we'll show you what's available!</p>

        <!-- Budget Input Form -->
        <div class="budget-section">
            <form method="POST" action="order.php" onsubmit="return validateBudget(this);" id="budgetForm">
                <div class="budget-form">
                    <input type="number" name="budget" class="form-input" id="budgetInput"
                           placeholder="Enter your budget (₹)"
                           value="<?php echo $budget ? $budget : ''; ?>"
                           min="1" step="1">
                    <button type="submit" class="btn btn-primary" id="showMealsBtn">
                        🔍 Show Meals
                    </button>
                </div>
            </form>
        </div>

        <!-- Food Results -->
        <?php if ($searched): ?>
            <?php if (count($foods) > 0): ?>
                <p style="color: var(--text-light); margin-bottom: 20px; animation: fadeIn 0.3s ease-out;">
                    Found <strong style="color: var(--secondary);"><?php echo count($foods); ?></strong> items within ₹<?php echo $budget; ?>
                </p>

                <div class="food-grid">
                    <?php foreach ($foods as $food): ?>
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
                                <!-- Add to Cart Button -->
                                <form method="POST" action="order.php">
                                    <input type="hidden" name="action" value="add_to_cart">
                                    <input type="hidden" name="food_id" value="<?php echo $food['id']; ?>">
                                    <input type="hidden" name="budget" value="<?php echo $budget; ?>">
                                    <button type="submit" class="btn btn-primary btn-full" id="addCart_<?php echo $food['id']; ?>">
                                        🛒 Add to Cart
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <!-- No results found -->
                <div class="empty-state">
                    <span class="icon">😔</span>
                    <p>No food items found within ₹<?php echo $budget; ?>.</p>
                    <p style="margin-top: 8px; font-size: 0.9rem;">Try increasing your budget!</p>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <!-- Initial state before search -->
            <div class="empty-state">
                <span class="icon">👆</span>
                <p>Enter your budget above to discover meals!</p>
            </div>
        <?php endif; ?>
    </div>

    <!-- ========== FLOATING CART BUTTON ========== -->
    <a href="cart.php" class="floating-cart-btn" id="viewCartBtn">
        🛒 View Cart
        <?php if ($cartCount > 0): ?>
            <span class="cart-badge"><?php echo $cartCount; ?></span>
        <?php endif; ?>
    </a>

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
