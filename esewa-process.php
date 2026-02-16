<?php
session_start();
include('includes/config.php');

if(strlen($_SESSION['login'])==0) {
    header('location:login.php');
    exit();
}

// eSewa Test Configuration
define('ESEWA_MERCHANT_ID', 'EPAYTEST');
define('ESEWA_TEST_URL', 'https://esewa.com.np/epay/main');

if(isset($_GET['order_id']) && isset($_GET['amount'])) {
    $order_id = $_GET['order_id'];
    $amount = $_GET['amount'];
    
    // Get user details
    $user_id = $_SESSION['id'];
    $user_query = mysqli_query($con, "SELECT * FROM users WHERE id='$user_id'");
    $user = mysqli_fetch_array($user_query);
    
    // Get product details
    $order_query = mysqli_query($con, "SELECT * FROM orders WHERE userId='$user_id' AND paymentMethod IS NULL ORDER BY id DESC LIMIT 1");
    $order = mysqli_fetch_array($order_query);
    
    if($order) {
        $product_query = mysqli_query($con, "SELECT * FROM products WHERE id='".$order['productId']."'");
        $product = mysqli_fetch_array($product_query);
        
        // Get current domain and path
        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'];
        $path = dirname($_SERVER['REQUEST_URI']);
        $base_url = $protocol . '://' . $host . ($path === '/' ? '' : $path);
        
        // Prepare eSewa payment data
        $esewa_data = array(
            'amt' => $amount,
            'pdc' => 0,
            'psc' => 0,
            'txAmt' => 0,
            'tAmt' => $amount,
            'pid' => $order_id,
            'scd' => ESEWA_MERCHANT_ID,
            'su' => $base_url . '/esewa-success.php',
            'fu' => $base_url . '/esewa-failure.php'
        );
        
        // Store order details in session for verification
        $_SESSION['esewa_payment_data'] = $esewa_data;
        $_SESSION['esewa_order_details'] = $order;
        $_SESSION['esewa_product_details'] = $product;
        $_SESSION['esewa_user_details'] = $user;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
    <title>PC Palace | Redirecting to eSewa</title>
    <link rel="stylesheet" href="assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/css/main.css">
    <link rel="stylesheet" href="assets/css/red.css">
    <link rel="stylesheet" href="assets/css/font-awesome.min.css">
    <link href='http://fonts.googleapis.com/css?family=Roboto:300,400,500,700' rel='stylesheet' type='text/css'>
    <link rel="shortcut icon" href="assets/images/favicon.ico">
    
    <style>
        .redirect-container {
            max-width: 500px;
            margin: 100px auto;
            text-align: center;
            padding: 40px;
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
        }
        
        .loading-spinner {
            border: 4px solid #f3f3f3;
            border-top: 4px solid #3498db;
            border-radius: 50%;
            width: 50px;
            height: 50px;
            animation: spin 1s linear infinite;
            margin: 20px auto;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        .esewa-logo {
            width: 80px;
            height: auto;
            margin: 20px auto;
            display: block;
        }
    </style>
</head>
<body class="cnt-home">

<div class="redirect-container">
    <img src="https://tse3.mm.bing.net/th/id/OIP.fN2-tKH3zajr_XyM520I7wHaE5?rs=1&pid=ImgDetMain&o=7&rm=3" alt="eSewa" class="esewa-logo">
    
    <h3>Redirecting to eSewa Payment Gateway</h3>
    <p>Please wait while we redirect you to eSewa for secure payment processing...</p>
    
    <div class="loading-spinner"></div>
    
    <div class="payment-info">
        <p><strong>Order ID:</strong> <?php echo $order_id; ?></p>
        <p><strong>Amount:</strong> NPR <?php echo number_format($amount, 2); ?></p>
        <p><strong>Merchant:</strong> PC Palace</p>
    </div>
    
    <div class="alert alert-info">
        <strong>Test Mode:</strong> You will be redirected to eSewa's test environment.
        <br>Use the test credentials provided on the previous page.
    </div>
</div>

<form id="esewa-form" method="post" action="<?php echo ESEWA_TEST_URL; ?>" style="display: none;">
    <input type="hidden" name="amt" value="<?php echo $amount; ?>">
    <input type="hidden" name="pdc" value="0">
    <input type="hidden" name="psc" value="0">
    <input type="hidden" name="txAmt" value="0">
    <input type="hidden" name="tAmt" value="<?php echo $amount; ?>">
    <input type="hidden" name="pid" value="<?php echo $order_id; ?>">
    <input type="hidden" name="scd" value="<?php echo ESEWA_MERCHANT_ID; ?>">
    <input type="hidden" name="su" value="<?php echo $base_url; ?>/esewa-success.php">
    <input type="hidden" name="fu" value="<?php echo $base_url; ?>/esewa-failure.php">
</form>

<script>
    // Auto-submit form after 3 seconds
    setTimeout(function() {
        document.getElementById('esewa-form').submit();
    }, 3000);
</script>

</body>
</html>
