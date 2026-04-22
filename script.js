/* ============================================
   MEAL MAFIA - Main JavaScript
   Handles client-side validation & interactions
   ============================================ */

/**
 * Validate the login form on the landing page.
 * Checks that name and phone are filled, and phone is 10 digits.
 */
function validateLogin(form) {
    var name = form.name.value.trim();
    var phone = form.phone.value.trim();

    // Check empty fields
    if (name === '' || phone === '') {
        showAlert('Please fill in all fields.');
        return false;
    }

    // Check name length
    if (name.length < 2) {
        showAlert('Name must be at least 2 characters.');
        return false;
    }

    // Check phone is 10 digits
    if (!/^\d{10}$/.test(phone)) {
        showAlert('Please enter a valid 10-digit phone number.');
        return false;
    }

    return true; // Allow form submission
}

/**
 * Validate the budget input.
 * Ensures budget is a positive number.
 */
function validateBudget(form) {
    var budget = form.budget.value.trim();

    if (budget === '') {
        showAlert('Please enter your budget.');
        return false;
    }

    if (isNaN(budget) || Number(budget) <= 0) {
        showAlert('Please enter a valid positive number.');
        return false;
    }

    return true;
}

/**
 * Validate room creation form.
 */
function validateCreateRoom(form) {
    var roomName = form.room_name.value.trim();

    if (roomName === '') {
        showAlert('Please enter a room name.');
        return false;
    }

    if (roomName.length < 3) {
        showAlert('Room name must be at least 3 characters.');
        return false;
    }

    return true;
}

/**
 * Validate join room form.
 */
function validateJoinRoom(form) {
    var roomCode = form.room_code.value.trim();

    if (roomCode === '') {
        showAlert('Please enter a room code.');
        return false;
    }

    return true;
}

/**
 * Show a styled alert message.
 * Creates a temporary notification at the top of the page.
 */
function showAlert(message) {
    // Remove any existing alert
    var existing = document.getElementById('custom-alert');
    if (existing) existing.remove();

    // Create alert element
    var alert = document.createElement('div');
    alert.id = 'custom-alert';
    alert.style.cssText =
        'position:fixed; top:20px; left:50%; transform:translateX(-50%);' +
        'background:rgba(196,30,58,0.95); color:#fff; padding:14px 28px;' +
        'border-radius:12px; font-size:0.95rem; font-weight:600; z-index:9999;' +
        'box-shadow:0 8px 30px rgba(0,0,0,0.4); animation:fadeInDown 0.3s ease-out;' +
        'max-width:90%; text-align:center;';
    alert.textContent = message;

    document.body.appendChild(alert);

    // Auto-remove after 3 seconds
    setTimeout(function () {
        alert.style.opacity = '0';
        alert.style.transform = 'translateX(-50%) translateY(-10px)';
        alert.style.transition = 'all 0.3s ease';
        setTimeout(function () { alert.remove(); }, 300);
    }, 3000);
}

/**
 * Copy room code to clipboard.
 */
function copyRoomCode(code) {
    // Use modern clipboard API if available
    if (navigator.clipboard) {
        navigator.clipboard.writeText(code).then(function () {
            showSuccess('Room code copied!');
        });
    } else {
        // Fallback for older browsers
        var temp = document.createElement('input');
        temp.value = code;
        document.body.appendChild(temp);
        temp.select();
        document.execCommand('copy');
        document.body.removeChild(temp);
        showSuccess('Room code copied!');
    }
}

/**
 * Show a success notification.
 */
function showSuccess(message) {
    var existing = document.getElementById('custom-alert');
    if (existing) existing.remove();

    var alert = document.createElement('div');
    alert.id = 'custom-alert';
    alert.style.cssText =
        'position:fixed; top:20px; left:50%; transform:translateX(-50%);' +
        'background:rgba(76,175,80,0.95); color:#fff; padding:14px 28px;' +
        'border-radius:12px; font-size:0.95rem; font-weight:600; z-index:9999;' +
        'box-shadow:0 8px 30px rgba(0,0,0,0.4); animation:fadeInDown 0.3s ease-out;';
    alert.textContent = message;

    document.body.appendChild(alert);

    setTimeout(function () {
        alert.style.opacity = '0';
        alert.style.transition = 'all 0.3s ease';
        setTimeout(function () { alert.remove(); }, 300);
    }, 2000);
}

/**
 * Add entrance animations to food cards as they appear.
 */
function animateCards() {
    var cards = document.querySelectorAll('.food-card');
    cards.forEach(function (card, index) {
        card.style.opacity = '0';
        card.style.transform = 'translateY(20px)';
        setTimeout(function () {
            card.style.transition = 'all 0.4s ease-out';
            card.style.opacity = '1';
            card.style.transform = 'translateY(0)';
        }, index * 80);
    });
}

// Run card animation on page load if food cards exist
document.addEventListener('DOMContentLoaded', function () {
    if (document.querySelectorAll('.food-card').length > 0) {
        animateCards();
    }
});
