<?php
session_start();
include('includes/config.php');

if(strlen($_SESSION['login'])==0) {
    header('location:login.php');
    exit();
}

$message = '';
$order_details = array();

// Get order details
$user_id = $_SESSION['id'];
$query = mysqli_query($con, "SELECT orders.*, products.productName, products.productPrice FROM orders 
                           JOIN products ON orders.productId = products.id 
                           WHERE orders.userId='$user_id' AND orders.paymentMethod IS NULL 
                           ORDER BY orders.id DESC LIMIT 1");

if($row = mysqli_fetch_array($query)) {
    $shipping_charge = isset($row['shippingCharge']) ? $row['shippingCharge'] : 0;
    $order_details = array(
        'order_id' => $row['id'],
        'product_name' => $row['productName'],
        'quantity' => $row['quantity'],
        'product_price' => $row['productPrice'],
        'shipping_charge' => $shipping_charge,
        'total_amount' => $row['quantity'] * $row['productPrice'] + $shipping_charge
    );
}

// Handle mock payment
if(isset($_POST['process_mock_payment'])) {
    $payment_status = $_POST['payment_status'];
    $transaction_id = 'MOCK_' . time() . '_' . rand(1000, 9999);
    
    if($payment_status == 'success') {
        // Update order as successful
        mysqli_query($con, "UPDATE orders SET 
                           paymentMethod='eSewa (Mock)', 
                           paymentStatus='Completed', 
                           transactionId='$transaction_id' 
                           WHERE id='".$order_details['order_id']."'");
        
        header("Location: esewa-mock-success.php?ref_id=" . $transaction_id);
        exit();
    } else {
        // Update order as failed
        mysqli_query($con, "UPDATE orders SET 
                           paymentMethod='eSewa (Mock)', 
                           paymentStatus='Failed', 
                           transactionId='$transaction_id' 
                           WHERE id='".$order_details['order_id']."'");
        
        header("Location: esewa-mock-failure.php?ref_id=" . $transaction_id);
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
    <title>PC Palace | Mock eSewa Payment</title>
    <link rel="stylesheet" href="assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/css/main.css">
    <link rel="stylesheet" href="assets/css/red.css">
    <link rel="stylesheet" href="assets/css/font-awesome.min.css">
    <link href='http://fonts.googleapis.com/css?family=Roboto:300,400,500,700' rel='stylesheet' type='text/css'>
    <link rel="shortcut icon" href="assets/images/favicon.ico">
    
    <style>
        .mock-payment-container {
            max-width: 600px;
            margin: 50px auto;
            padding: 30px;
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
        }
        
        .esewa-logo {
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
        
        .mock-info {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            padding: 15px;
            border-radius: 5px;
            margin: 20px 0;
        }
        
        .test-credentials {
            background: #e3f2fd;
            border: 1px solid #2196f3;
            padding: 15px;
            border-radius: 5px;
            margin: 20px 0;
        }
        
        .payment-buttons {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin: 20px 0;
        }
        
        .btn-success {
            background-color: #28a745;
            border-color: #28a745;
        }
        
        .btn-danger {
            background-color: #dc3545;
            border-color: #dc3545;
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
                <li class='active'>Mock eSewa Payment</li>
            </ul>
        </div>
    </div>
</div>

<div class="body-content outer-top-bd">
    <div class="container">
        <div class="mock-payment-container">
            <img src="https://tse3.mm.bing.net/th/id/OIP.fN2-tKH3zajr_XyM520I7wHaE5?rs=1&pid=ImgDetMain&o=7&rm=3" alt="eSewa" class="esewa-logo">
            
            <h2 class="text-center">Mock eSewa Payment Gateway</h2>
            
            <div class="mock-info">
                <h5><i class="fa fa-info-circle"></i> Mock Payment System</h5>
                <p>This is a mock eSewa payment system for testing purposes when the real eSewa test environment is unavailable.</p>
                <p><strong>Note:</strong> This simulates the eSewa payment flow for development and testing.</p>
            </div>
            
            <?php if(!empty($order_details)): ?>
                <div class="payment-details">
                    <h4>Payment Details</h4>
                    <p><strong>Order ID:</strong> <?php echo $order_details['order_id']; ?></p>
                    <p><strong>Product:</strong> <?php echo htmlentities($order_details['product_name']); ?></p>
                    <p><strong>Quantity:</strong> <?php echo $order_details['quantity']; ?></p>
                    <p><strong>Product Price:</strong> NPR <?php echo number_format($order_details['product_price'], 2); ?></p>
                    <p><strong>Shipping Charge:</strong> NPR <?php echo number_format($order_details['shipping_charge'], 2); ?></p>
                    <p><strong>Total Amount:</strong> NPR <?php echo number_format($order_details['total_amount'], 2); ?></p>
                </div>
                
                <div class="test-credentials">
                    <h5>🔑 Mock Test Credentials</h5>
                    <p><strong>eSewa ID:</strong> 9806800001</p>
                    <p><strong>Password:</strong> Nepal@123</p>
                    <p><strong>MPIN:</strong> 1122</p>
                    <p><strong>Merchant ID:</strong> EPAYTEST</p>
                </div>
                
                <form method="post" class="text-center">
                    <div class="payment-buttons">
                        <button type="submit" name="process_mock_payment" value="success" class="btn btn-success btn-lg">
                            <i class="fa fa-check"></i> Simulate Successful Payment
                        </button>
                        <button type="submit" name="process_mock_payment" value="failed" class="btn btn-danger btn-lg">
                            <i class="fa fa-times"></i> Simulate Failed Payment
                        </button>
                    </div>
                </form>
                
            <?php else: ?>
                <div class="alert alert-warning">
                    <strong>No pending orders found.</strong>
                    <p>Please add items to cart and proceed to checkout first.</p>
                </div>
            <?php endif; ?>
            
            <div class="text-center" style="margin-top: 20px;">
                <a href="payment-method.php" class="btn btn-default">
                    <i class="fa fa-arrow-left"></i> Back to Payment Methods
                </a>
                <a href="test-esewa-connection.php" class="btn btn-info">
                    <i class="fa fa-wifi"></i> Test eSewa Connection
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

