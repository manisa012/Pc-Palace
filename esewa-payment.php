<?php
session_start();
include('includes/config.php');

if(strlen($_SESSION['login'])==0) {
    header('location:login.php');
    exit();
}

// eSewa Test Configuration
define('ESEWA_MERCHANT_ID', 'EPAYTEST');
define('ESEWA_CLIENT_ID', 'JB0BBQ4aD0UqIThFJwAKBgAXEUkEGQUBBAwdOgABHD4DChwUAB0R');
define('ESEWA_CLIENT_SECRET', 'BhwIWQQADhIYSxILExMcAgFXFhcOBwAKBgAXEQ==');
define('ESEWA_SECRET_KEY', '8gBm/:&EnhH.1/q');

// Test URLs
define('ESEWA_TEST_URL', 'https://esewa.com.np/epay/main');
define('ESEWA_TEST_VERIFY_URL', 'https://esewa.com.np/epay/transrec');

$message = '';
$order_id = '';

if(isset($_POST['proceed_esewa'])) {
    // Get order details
    $user_id = $_SESSION['id'];
    $query = mysqli_query($con, "SELECT orders.*, products.productName, products.productPrice FROM orders 
                               JOIN products ON orders.productId = products.id 
                               WHERE orders.userId='$user_id' AND orders.paymentMethod IS NULL 
                               ORDER BY orders.id DESC LIMIT 1");
    
    if($row = mysqli_fetch_array($query)) {
        $order_id = 'ORDER_' . $row['id'] . '_' . time();
        $shipping_charge = isset($row['shippingCharge']) ? $row['shippingCharge'] : 0;
        $amount = $row['quantity'] * $row['productPrice'] + $shipping_charge;
        
        // Store order ID for verification
        $_SESSION['esewa_order_id'] = $order_id;
        $_SESSION['esewa_amount'] = $amount;
        $_SESSION['esewa_db_order_id'] = $row['id'];
        
        // Redirect to eSewa payment
        header("Location: esewa-process.php?order_id=" . $order_id . "&amount=" . $amount);
        exit();
    } else {
        $message = "No pending orders found.";
    }
}

// Handle eSewa payment response
if(isset($_GET['oid']) && isset($_GET['amt']) && isset($_GET['refId'])) {
    $esewa_order_id = $_GET['oid'];
    $esewa_amount = $_GET['amt'];
    $esewa_ref_id = $_GET['refId'];
    
    // Verify payment with eSewa
    $verification_result = verifyEsewaPayment($esewa_order_id, $esewa_amount, $esewa_ref_id);
    
    if($verification_result) {
        // Payment successful
        $db_order_id = $_SESSION['esewa_db_order_id'];
        mysqli_query($con, "UPDATE orders SET paymentMethod='eSewa', paymentStatus='Completed', transactionId='$esewa_ref_id' WHERE id='$db_order_id'");
        
        // Clear session
        unset($_SESSION['esewa_order_id']);
        unset($_SESSION['esewa_amount']);
        unset($_SESSION['esewa_db_order_id']);
        
        header("Location: payment-success.php?ref_id=" . $esewa_ref_id);
        exit();
    } else {
        $message = "Payment verification failed. Please try again.";
    }
}

function verifyEsewaPayment($order_id, $amount, $ref_id) {
    $post_data = array(
        'amt' => $amount,
        'rid' => $ref_id,
        'pid' => $order_id,
        'scd' => ESEWA_MERCHANT_ID
    );
    
    $curl = curl_init();
    curl_setopt($curl, CURLOPT_URL, ESEWA_TEST_VERIFY_URL);
    curl_setopt($curl, CURLOPT_POST, true);
    curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($post_data));
    curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
    
    $response = curl_exec($curl);
    curl_close($curl);
    
    // Check if response contains success
    return strpos($response, 'Success') !== false;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
    <title>PC Palace | eSewa Payment</title>
    <link rel="stylesheet" href="assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/css/main.css">
    <link rel="stylesheet" href="assets/css/red.css">
    <link rel="stylesheet" href="assets/css/font-awesome.min.css">
    <link href='http://fonts.googleapis.com/css?family=Roboto:300,400,500,700' rel='stylesheet' type='text/css'>
    <link rel="shortcut icon" href="assets/images/favicon.ico">
    
    <style>
        .esewa-payment-container {
            max-width: 600px;
            margin: 50px auto;
            padding: 30px;
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
        }
        
        .esewa-logo-large {
            width: 120px;
            height: auto;
            margin: 0 auto 20px;
            display: block;
        }
        
        .payment-details {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
        }
        
        .test-credentials {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            padding: 15px;
            border-radius: 5px;
            margin: 20px 0;
        }
        
        .test-credentials h5 {
            color: #856404;
            margin-bottom: 10px;
        }
        
        .test-credentials p {
            margin: 5px 0;
            font-size: 14px;
        }
    </style>
</head>
<body class="cnt-home">

<header class="header-style-1">
    <?php include('includes/top-header.php');?>
    <?php include('includes/main-header.php');?>
    <?php include('includes/menu-bar.php');?>
</header>

<div class="breadcrumb">
    <div class="container">
        <div class="breadcrumb-inner">
            <ul class="list-inline list-unstyled">
                <li><a href="index.php">Home</a></li>
                <li class='active'>eSewa Payment</li>
            </ul>
        </div>
    </div>
</div>

<div class="body-content outer-top-bd">
    <div class="container">
        <div class="esewa-payment-container">
            <img src="https://tse3.mm.bing.net/th/id/OIP.fN2-tKH3zajr_XyM520I7wHaE5?rs=1&pid=ImgDetMain&o=7&rm=3" alt="eSewa" class="esewa-logo-large">
            
            <h2 class="text-center">eSewa Payment Gateway</h2>
            
            <?php if(!empty($message)): ?>
                <div class="alert alert-warning">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>
            
            <div class="payment-details">
                <h4>Payment Details</h4>
                <?php
                $user_id = $_SESSION['id'];
                $query = mysqli_query($con, "SELECT orders.*, products.productName, products.productPrice FROM orders 
                                           JOIN products ON orders.productId = products.id 
                                           WHERE orders.userId='$user_id' AND orders.paymentMethod IS NULL 
                                           ORDER BY orders.id DESC LIMIT 1");
                if($row = mysqli_fetch_array($query)):
                    $shipping_charge = isset($row['shippingCharge']) ? $row['shippingCharge'] : 0;
                    $amount = $row['quantity'] * $row['productPrice'] + $shipping_charge;
                ?>
                <p><strong>Order ID:</strong> ORDER_<?php echo $row['id']; ?>_<?php echo time(); ?></p>
                <p><strong>Amount:</strong> NPR <?php echo number_format($amount, 2); ?></p>
                <p><strong>Product:</strong> <?php echo htmlentities($row['productName']); ?></p>
                <p><strong>Quantity:</strong> <?php echo $row['quantity']; ?></p>
                <p><strong>Product Price:</strong> NPR <?php echo number_format($row['productPrice'], 2); ?></p>
                <p><strong>Shipping Charge:</strong> NPR <?php echo number_format($shipping_charge, 2); ?></p>
                <?php else: ?>
                <p><strong>No pending orders found.</strong></p>
                <p><em>Debug: User ID = <?php echo $user_id; ?></em></p>
                <?php endif; ?>
            </div>
            
            <div class="test-credentials">
                <h5>🔑 Test Credentials</h5>
                <p><strong>eSewa ID:</strong> 9806800001, 9806800002, 9806800003, 9806800004, 9806800005</p>
                <p><strong>Password:</strong> Nepal@123</p>
                <p><strong>MPIN:</strong> 1122</p>
                <p><strong>Merchant ID:</strong> EPAYTEST</p>
            </div>
            
            <form method="post" class="text-center">
                <button type="submit" name="proceed_esewa" class="btn btn-success btn-lg">
                    <i class="fa fa-credit-card"></i> Proceed to eSewa Payment
                </button>
            </form>
            
            <div class="text-center" style="margin-top: 15px;">
                <small class="text-muted">
                    <strong>Test Amount:</strong> NPR 100,000.00<br>
                    <strong>Test Order:</strong> ORDER_11_<?php echo time(); ?>
                </small>
            </div>
            
            <div class="text-center" style="margin-top: 20px;">
                <a href="payment-method.php" class="btn btn-default">
                    <i class="fa fa-arrow-left"></i> Back to Payment Methods
                </a>
            </div>
        </div>
    </div>
</div>

<?php include('includes/footer.php');?>

<script src="assets/js/jquery-1.11.1.min.js"></script>
<script src="assets/js/bootstrap.min.js"></script>
<script src="assets/js/bootstrap-hover-dropdown.min.js"></script>
<script src="assets/js/owl.carousel.min.js"></script>
<script src="assets/js/echo.min.js"></script>
<script src="assets/js/jquery.easing-1.3.min.js"></script>
<script src="assets/js/bootstrap-slider.min.js"></script>
<script src="assets/js/jquery.rateit.min.js"></script>
<script src="assets/js/lightbox.min.js"></script>
<script src="assets/js/bootstrap-select.min.js"></script>
<script src="assets/js/wow.min.js"></script>
<script src="assets/js/scripts.js"></script>

</body>
</html>
