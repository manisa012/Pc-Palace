<?php
session_start();
include('includes/config.php');

if(strlen($_SESSION['login'])==0) {
    header('location:login.php');
    exit();
}

// eSewa Test Configuration
define('ESEWA_MERCHANT_ID', 'EPAYTEST');
define('ESEWA_TEST_VERIFY_URL', 'https://esewa.com.np/epay/transrec');

$success = false;
$message = '';
$transaction_id = '';
$order_details = array();

if(isset($_POST['oid']) && isset($_POST['amt']) && isset($_POST['refId'])) {
    $order_id = $_POST['oid'];
    $amount = $_POST['amt'];
    $ref_id = $_POST['refId'];
    
    // Verify payment with eSewa
    $verification_result = verifyEsewaPayment($order_id, $amount, $ref_id);
    
    if($verification_result) {
        $success = true;
        $transaction_id = $ref_id;
        
        // Update order in database
        if(isset($_SESSION['esewa_order_details'])) {
            $order = $_SESSION['esewa_order_details'];
            $db_order_id = $order['id'];
            
            mysqli_query($con, "UPDATE orders SET paymentMethod='eSewa', paymentStatus='Completed', transactionId='$ref_id' WHERE id='$db_order_id'");
            
            $order_details = array(
                'order_id' => $order_id,
                'amount' => $amount,
                'transaction_id' => $ref_id,
                'product_name' => $_SESSION['esewa_product_details']['productName'],
                'quantity' => $order['quantity'],
                'date' => date('Y-m-d H:i:s')
            );
            
            // Clear session
            unset($_SESSION['esewa_payment_data']);
            unset($_SESSION['esewa_order_details']);
            unset($_SESSION['esewa_product_details']);
            unset($_SESSION['esewa_user_details']);
        }
    } else {
        $message = "Payment verification failed. Please contact support.";
    }
} else {
    $message = "Invalid payment response.";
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
    <title>PC Palace | Payment Success</title>
    <link rel="stylesheet" href="assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/css/main.css">
    <link rel="stylesheet" href="assets/css/red.css">
    <link rel="stylesheet" href="assets/css/font-awesome.min.css">
    <link href='http://fonts.googleapis.com/css?family=Roboto:300,400,500,700' rel='stylesheet' type='text/css'>
    <link rel="shortcut icon" href="assets/images/favicon.ico">
    
    <style>
        .success-container {
            max-width: 600px;
            margin: 50px auto;
            padding: 40px;
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .success-icon {
            width: 80px;
            height: 80px;
            background: #28a745;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            color: white;
            font-size: 40px;
        }
        
        .order-details {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
            text-align: left;
        }
        
        .transaction-info {
            background: #d4edda;
            border: 1px solid #c3e6cb;
            padding: 15px;
            border-radius: 5px;
            margin: 20px 0;
        }
        
        .esewa-logo {
            width: 60px;
            height: auto;
            margin: 10px;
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
                <li class='active'>Payment Success</li>
            </ul>
        </div>
    </div>
</div>

<div class="body-content outer-top-bd">
    <div class="container">
        <div class="success-container">
            <?php if($success): ?>
                <div class="success-icon">
                    <i class="fa fa-check"></i>
                </div>
                
                <h2 style="color: #28a745;">Payment Successful!</h2>
                <p>Your payment has been processed successfully through eSewa.</p>
                
                <div class="transaction-info">
                    <h4><i class="fa fa-credit-card"></i> Transaction Details</h4>
                    <p><strong>Transaction ID:</strong> <?php echo $transaction_id; ?></p>
                    <p><strong>Payment Method:</strong> 
                        <img src="https://tse3.mm.bing.net/th/id/OIP.fN2-tKH3zajr_XyM520I7wHaE5?rs=1&pid=ImgDetMain&o=7&rm=3" alt="eSewa" class="esewa-logo">
                        eSewa Digital Wallet
                    </p>
                </div>
                
                <div class="order-details">
                    <h4><i class="fa fa-shopping-cart"></i> Order Details</h4>
                    <p><strong>Order ID:</strong> <?php echo $order_details['order_id']; ?></p>
                    <p><strong>Product:</strong> <?php echo $order_details['product_name']; ?></p>
                    <p><strong>Quantity:</strong> <?php echo $order_details['quantity']; ?></p>
                    <p><strong>Amount:</strong> NPR <?php echo number_format($order_details['amount'], 2); ?></p>
                    <p><strong>Date:</strong> <?php echo $order_details['date']; ?></p>
                </div>
                
                <div class="alert alert-success">
                    <strong>Thank you for your purchase!</strong><br>
                    You will receive an email confirmation shortly. Your order will be processed and shipped as soon as possible.
                </div>
                
                <div class="text-center">
                    <a href="order-history.php" class="btn btn-primary">
                        <i class="fa fa-list"></i> View Order History
                    </a>
                    <a href="index.php" class="btn btn-default">
                        <i class="fa fa-home"></i> Continue Shopping
                    </a>
                </div>
                
            <?php else: ?>
                <div class="success-icon" style="background: #dc3545;">
                    <i class="fa fa-times"></i>
                </div>
                
                <h2 style="color: #dc3545;">Payment Failed</h2>
                <p><?php echo $message; ?></p>
                
                <div class="alert alert-danger">
                    <strong>Payment Verification Failed</strong><br>
                    Please contact our support team if you believe this is an error.
                </div>
                
                <div class="text-center">
                    <a href="payment-method.php" class="btn btn-primary">
                        <i class="fa fa-credit-card"></i> Try Again
                    </a>
                    <a href="index.php" class="btn btn-default">
                        <i class="fa fa-home"></i> Back to Home
                    </a>
                </div>
            <?php endif; ?>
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
