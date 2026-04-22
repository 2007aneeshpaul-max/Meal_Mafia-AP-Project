<?php
/**
 * ============================================
 * MEAL MAFIA - Home Page
 * ============================================
 * Displayed after user logs in from landing page.
 * Shows welcome message and two main options.
 */

session_start();

// Handle form submission from login page
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');

    // Basic server-side validation
    if ($name === '' || $phone === '') {
        header('Location: index.html');
        exit;
    }

    // Store user info in session
    $_SESSION['user_name']  = htmlspecialchars($name);
    $_SESSION['user_phone'] = htmlspecialchars($phone);
}

// If no session data, redirect to login
if (!isset($_SESSION['user_name'])) {
    header('Location: index.html');
    exit;
}

$userName = $_SESSION['user_name'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Home - Meal Mafia</title>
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
        </div>
        <div class="navbar-user">
            Hello, <span><?php echo $userName; ?></span>
        </div>
    </nav>

    <!-- ========== MAIN CONTENT ========== -->
    <div class="page-container">
        <h1 class="page-title">Welcome, <span><?php echo $userName; ?></span> 👋</h1>
        <p class="page-subtitle">What would you like to do today?</p>

        <!-- Two main option cards -->
        <div class="home-options">

            <!-- Option 1: Order Food -->
            <a href="order.php" class="option-card" id="orderOption">
                <span class="icon">🍽️</span>
                <h3>Order Food</h3>
                <p>Browse meals within your budget and pick your favorites.</p>
            </a>

            <!-- Option 2: Create / Join Room -->
            <a href="create_room.php" class="option-card" id="roomOption">
                <span class="icon">👥</span>
                <h3>Create / Join Room</h3>
                <p>Team up with friends and place a group order together.</p>
            </a>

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
            <img src="images/pasta.jpg" alt="Pasta">
            <img src="images/fries.jpg" alt="Fries">
        </marquee>
    </div>

    <!-- ========== FOOTER ========== -->
    <footer class="footer">
        <p>&copy; 2026 <span>Meal Mafia</span> &mdash; Built with ❤️ for College Project</p>
    </footer>

    <script src="script.js"></script>
</body>
</html>
