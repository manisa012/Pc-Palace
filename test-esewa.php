<?php
session_start();
include('includes/config.php');

echo "<h2>eSewa Integration Test</h2>";

// Test 1: Check if user is logged in
if(strlen($_SESSION['login'])==0) {
    echo "<p style='color: red;'>❌ User not logged in</p>";
    echo "<p><a href='login.php'>Login here</a></p>";
    exit();
} else {
    echo "<p style='color: green;'>✅ User logged in (ID: " . $_SESSION['id'] . ")</p>";
}

// Test 2: Check database connection
if($con) {
    echo "<p style='color: green;'>✅ Database connection successful</p>";
} else {
    echo "<p style='color: red;'>❌ Database connection failed</p>";
    exit();
}

// Test 3: Check if required columns exist
$check_payment_status = mysqli_query($con, "SHOW COLUMNS FROM orders LIKE 'paymentStatus'");
$check_transaction_id = mysqli_query($con, "SHOW COLUMNS FROM orders LIKE 'transactionId'");

if(mysqli_num_rows($check_payment_status) > 0) {
    echo "<p style='color: green;'>✅ paymentStatus column exists</p>";
} else {
    echo "<p style='color: red;'>❌ paymentStatus column missing - run update-database.php</p>";
}

if(mysqli_num_rows($check_transaction_id) > 0) {
    echo "<p style='color: green;'>✅ transactionId column exists</p>";
} else {
    echo "<p style='color: red;'>❌ transactionId column missing - run update-database.php</p>";
}

// Test 4: Check for pending orders
$user_id = $_SESSION['id'];
$pending_query = mysqli_query($con, "SELECT orders.*, products.productName, products.productPrice FROM orders 
                                   JOIN products ON orders.productId = products.id 
                                   WHERE orders.userId='$user_id' AND orders.paymentMethod IS NULL 
                                   ORDER BY orders.id DESC LIMIT 1");

if(mysqli_num_rows($pending_query) > 0) {
    $order = mysqli_fetch_array($pending_query);
    $amount = $order['quantity'] * $order['productPrice'] + $order['shippingCharge'];
    echo "<p style='color: green;'>✅ Pending order found:</p>";
    echo "<ul>";
    echo "<li>Order ID: " . $order['id'] . "</li>";
    echo "<li>Product: " . htmlentities($order['productName']) . "</li>";
    echo "<li>Quantity: " . $order['quantity'] . "</li>";
    echo "<li>Product Price: NPR " . number_format($order['productPrice'], 2) . "</li>";
    echo "<li>Shipping Charge: NPR " . number_format($order['shippingCharge'], 2) . "</li>";
    echo "<li>Total Amount: NPR " . number_format($amount, 2) . "</li>";
    echo "</ul>";
} else {
    echo "<p style='color: orange;'>⚠️ No pending orders found</p>";
    echo "<p>You need to add items to cart and proceed to checkout first.</p>";
}

// Test 5: Check eSewa configuration
echo "<h3>eSewa Configuration:</h3>";
echo "<ul>";
echo "<li>Merchant ID: EPAYTEST</li>";
echo "<li>Test URL: https://esewa.com.np/epay/main</li>";
echo "<li>Verify URL: https://esewa.com.np/epay/transrec</li>";
echo "</ul>";

// Test 6: Check current URL configuration
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'];
$path = dirname($_SERVER['REQUEST_URI']);
$base_url = $protocol . '://' . $host . $path;

echo "<h3>Current URL Configuration:</h3>";
echo "<ul>";
echo "<li>Protocol: " . $protocol . "</li>";
echo "<li>Host: " . $host . "</li>";
echo "<li>Path: " . $path . "</li>";
echo "<li>Base URL: " . $base_url . "</li>";
echo "<li>Success URL: " . $base_url . "/esewa-success.php</li>";
echo "<li>Failure URL: " . $base_url . "/esewa-failure.php</li>";
echo "</ul>";

// Test 7: Check if required files exist
$required_files = [
    'esewa-payment.php',
    'esewa-process.php', 
    'esewa-success.php',
    'esewa-failure.php',
    'update-database.php'
];

echo "<h3>Required Files Check:</h3>";
foreach($required_files as $file) {
    if(file_exists($file)) {
        echo "<p style='color: green;'>✅ $file exists</p>";
    } else {
        echo "<p style='color: red;'>❌ $file missing</p>";
    }
}

echo "<h3>Next Steps:</h3>";
echo "<ol>";
echo "<li>If any database columns are missing, run: <a href='update-database.php'>update-database.php</a></li>";
echo "<li>If no pending orders, add items to cart and proceed to checkout</li>";
echo "<li>Test the eSewa payment flow: <a href='esewa-payment.php'>esewa-payment.php</a></li>";
echo "<li>Check order details: <a href='debug-orders.php'>debug-orders.php</a></li>";
echo "</ol>";
?>
