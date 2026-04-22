<?php
/**
 * ============================================
 * MEAL MAFIA - Cart Page
 * ============================================
 * Shows all items added to cart, quantities,
 * total price, and a fake QR code for payment.
 */

session_start();

// Redirect if not logged in
if (!isset($_SESSION['user_name'])) {
    header('Location: index.html');
    exit;
}

$userName = $_SESSION['user_name'];
require_once 'db.php';

// Initialize cart if not set
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// ---------- Handle REMOVE item from cart ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {

    if ($_POST['action'] === 'remove') {
        $foodId = intval($_POST['food_id'] ?? 0);
        foreach ($_SESSION['cart'] as $key => $item) {
            if ($item['food_id'] === $foodId) {
                unset($_SESSION['cart'][$key]);
                break;
            }
        }
        $_SESSION['cart'] = array_values($_SESSION['cart']); // Re-index
        header('Location: cart.php');
        exit;
    }

    // Decrease quantity by 1
    if ($_POST['action'] === 'decrease') {
        $foodId = intval($_POST['food_id'] ?? 0);
        foreach ($_SESSION['cart'] as &$item) {
            if ($item['food_id'] === $foodId) {
                $item['qty'] -= 1;
                if ($item['qty'] <= 0) {
                    // Remove item if qty reaches 0
                    $item = null;
                }
                break;
            }
        }
        unset($item);
        // Remove null entries
        $_SESSION['cart'] = array_values(array_filter($_SESSION['cart']));
        header('Location: cart.php');
        exit;
    }

    // Increase quantity by 1
    if ($_POST['action'] === 'increase') {
        $foodId = intval($_POST['food_id'] ?? 0);
        foreach ($_SESSION['cart'] as &$item) {
            if ($item['food_id'] === $foodId) {
                $item['qty'] += 1;
                break;
            }
        }
        unset($item);
        header('Location: cart.php');
        exit;
    }

    // Clear entire cart
    if ($_POST['action'] === 'clear') {
        $_SESSION['cart'] = [];
        header('Location: cart.php');
        exit;
    }
}

// ---------- Fetch food details for cart items ----------
$cartItems = [];
$totalPrice = 0;

if (count($_SESSION['cart']) > 0) {
    // Build list of food IDs in cart
    $ids = array_map(function($item) { return $item['food_id']; }, $_SESSION['cart']);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $types = str_repeat('i', count($ids));

    $stmt = $conn->prepare("SELECT id, name, price, image_url FROM foods WHERE id IN ($placeholders)");
    $stmt->bind_param($types, ...$ids);
    $stmt->execute();
    $result = $stmt->get_result();

    $foodData = [];
    while ($row = $result->fetch_assoc()) {
        $foodData[$row['id']] = $row;
    }
    $stmt->close();

    // Build cart items with quantities
    foreach ($_SESSION['cart'] as $ci) {
        if (isset($foodData[$ci['food_id']])) {
            $food = $foodData[$ci['food_id']];
            $subtotal = $food['price'] * $ci['qty'];
            $cartItems[] = [
                'id'        => $food['id'],
                'name'      => $food['name'],
                'price'     => $food['price'],
                'image_url' => $food['image_url'],
                'qty'       => $ci['qty'],
                'subtotal'  => $subtotal
            ];
            $totalPrice += $subtotal;
        }
    }
}

$cartCount = count($cartItems);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cart - Meal Mafia</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <div class="bg-animated"></div>

    <!-- ========== NAVBAR ========== -->
    <nav class="navbar">
        <a href="home.php" class="navbar-brand">🍕 Meal Mafia</a>
        <div class="navbar-links">
            <a href="order.php">Order Food</a>
            <a href="cart.php">🛒 Cart</a>
            <a href="create_room.php">Rooms</a>
            <a href="home.php">Home</a>
        </div>
        <div class="navbar-user">
            Hello, <span><?php echo $userName; ?></span>
        </div>
    </nav>

    <!-- ========== MAIN CONTENT ========== -->
    <div class="page-container">
        <h1 class="page-title">🛒 <span>Your Cart</span></h1>
        <p class="page-subtitle">Review your order before checkout</p>

        <?php if ($cartCount > 0): ?>

            <!-- Cart Layout: Items + Payment Side by Side -->
            <div class="cart-layout">

                <!-- LEFT: Cart Items -->
                <div class="cart-items-section">

                    <!-- Clear Cart Button -->
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                        <p style="color: var(--text-light);">
                            <strong style="color: var(--secondary);"><?php echo $cartCount; ?></strong> item(s) in your cart
                        </p>
                        <form method="POST">
                            <input type="hidden" name="action" value="clear">
                            <button type="submit" class="btn btn-secondary" style="padding: 8px 16px; font-size: 0.8rem;">
                                🗑️ Clear Cart
                            </button>
                        </form>
                    </div>

                    <!-- Cart Item Cards -->
                    <?php foreach ($cartItems as $item): ?>
                        <div class="cart-item-card">
                            <img src="<?php echo htmlspecialchars($item['image_url']); ?>"
                                 alt="<?php echo htmlspecialchars($item['name']); ?>"
                                 class="cart-item-img"
                                 onerror="this.src='images/placeholder.jpg';">

                            <div class="cart-item-details">
                                <div class="cart-item-name"><?php echo htmlspecialchars($item['name']); ?></div>
                                <div class="cart-item-price">₹<?php echo number_format($item['price'], 2); ?> each</div>
                            </div>

                            <!-- Quantity Controls -->
                            <div class="cart-qty-controls">
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="action" value="decrease">
                                    <input type="hidden" name="food_id" value="<?php echo $item['id']; ?>">
                                    <button type="submit" class="qty-btn">−</button>
                                </form>

                                <span class="qty-display"><?php echo $item['qty']; ?></span>

                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="action" value="increase">
                                    <input type="hidden" name="food_id" value="<?php echo $item['id']; ?>">
                                    <button type="submit" class="qty-btn">+</button>
                                </form>
                            </div>

                            <!-- Subtotal -->
                            <div class="cart-item-subtotal">
                                ₹<?php echo number_format($item['subtotal'], 2); ?>
                            </div>

                            <!-- Remove Button -->
                            <form method="POST">
                                <input type="hidden" name="action" value="remove">
                                <input type="hidden" name="food_id" value="<?php echo $item['id']; ?>">
                                <button type="submit" class="cart-remove-btn" title="Remove item">✕</button>
                            </form>
                        </div>
                    <?php endforeach; ?>

                    <!-- Total -->
                    <div class="cart-total-bar">
                        <span>Grand Total</span>
                        <span class="cart-total-price">₹<?php echo number_format($totalPrice, 2); ?></span>
                    </div>
                </div>

                <!-- RIGHT: Payment Section with QR Code -->
                <div class="payment-section">
                    <div class="payment-card">
                        <h3>💳 Payment</h3>
                        <p style="color: var(--text-muted); font-size: 0.9rem; margin-bottom: 20px;">
                            Scan the QR code below to pay
                        </p>

                        <!-- Fake QR Code -->
                        <div class="qr-code-wrapper">
                            <img src="images/fake_qr.png" alt="Payment QR Code" class="qr-code-img"
                                 onerror="this.parentElement.innerHTML='<div class=\'qr-fallback\'></div>';">
                        </div>

                        <div class="payment-amount">
                            <span>Amount to Pay</span>
                            <span class="amount">₹<?php echo number_format($totalPrice, 2); ?></span>
                        </div>

                        <p style="color: var(--text-muted); font-size: 0.8rem; text-align: center; margin-top: 12px;">
                            UPI ID: mealmafia@upi
                        </p>

                        <div style="margin-top: 20px; padding-top: 16px; border-top: 1px solid var(--border-color);">
                            <p style="color: var(--accent-light); font-size: 0.8rem; text-align: center;">
                                ⚠️ This is a demo QR code for project demonstration only. No real payment is involved.
                            </p>
                        </div>

                        <!-- Confirm Order Button -->
                        <button class="btn btn-primary btn-full btn-lg" style="margin-top: 20px;"
                                onclick="showSuccess('Order placed successfully! 🎉'); return false;" id="confirmOrderBtn">
                            ✅ Confirm Order
                        </button>
                    </div>

                    <!-- Back to Menu -->
                    <a href="order.php" class="btn btn-secondary btn-full" style="margin-top: 16px;">
                        ← Continue Shopping
                    </a>
                </div>

            </div>

        <?php else: ?>
            <!-- Empty Cart -->
            <div class="empty-state">
                <span class="icon">🛒</span>
                <p>Your cart is empty!</p>
                <p style="margin-top: 8px; font-size: 0.9rem; color: var(--text-muted);">
                    Browse the menu and add some delicious items.
                </p>
                <a href="order.php" class="btn btn-primary" style="margin-top: 20px;">
                    🍽️ Browse Menu
                </a>
            </div>
        <?php endif; ?>
    </div>

    <!-- ========== FOOTER ========== -->
    <footer class="footer" style="margin-top: 40px;">
        <p>&copy; 2026 <span>Meal Mafia</span> &mdash; Built with ❤️ for College Project</p>
    </footer>

    <script src="script.js"></script>
</body>
</html>
