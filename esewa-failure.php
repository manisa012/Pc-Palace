<?php
session_start();
include('includes/config.php');

if(strlen($_SESSION['login'])==0) {
    header('location:login.php');
    exit();
}

$message = "Payment was cancelled or failed. Please try again.";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
    <title>PC Palace | Payment Failed</title>
    <link rel="stylesheet" href="assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/css/main.css">
    <link rel="stylesheet" href="assets/css/red.css">
    <link rel="stylesheet" href="assets/css/font-awesome.min.css">
    <link href='http://fonts.googleapis.com/css?family=Roboto:300,400,500,700' rel='stylesheet' type='text/css'>
    <link rel="shortcut icon" href="assets/images/favicon.ico">
    
    <style>
        .failure-container {
            max-width: 600px;
            margin: 50px auto;
            padding: 40px;
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .failure-icon {
            width: 80px;
            height: 80px;
            background: #dc3545;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            color: white;
            font-size: 40px;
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
                <li class='active'>Payment Failed</li>
            </ul>
        </div>
    </div>
</div>

<div class="body-content outer-top-bd">
    <div class="container">
        <div class="failure-container">
            <div class="failure-icon">
                <i class="fa fa-times"></i>
            </div>
            
            <h2 style="color: #dc3545;">Payment Failed</h2>
            <p><?php echo $message; ?></p>
            
            <div class="alert alert-warning">
                <h4><i class="fa fa-exclamation-triangle"></i> What happened?</h4>
                <p>The payment process was interrupted or cancelled. This could be due to:</p>
                <ul style="text-align: left; margin: 10px 0;">
                    <li>Payment was cancelled by you</li>
                    <li>Insufficient balance in eSewa account</li>
                    <li>Network connectivity issues</li>
                    <li>Invalid payment credentials</li>
                </ul>
            </div>
            
            <div class="alert alert-info">
                <h5><i class="fa fa-info-circle"></i> Test Credentials Reminder</h5>
                <p><strong>eSewa ID:</strong> 9806800001, 9806800002, 9806800003, 9806800004, 9806800005</p>
                <p><strong>Password:</strong> Nepal@123</p>
                <p><strong>MPIN:</strong> 1122</p>
            </div>
            
            <div class="text-center">
                <a href="esewa-payment.php" class="btn btn-primary">
                    <i class="fa fa-credit-card"></i> Try Again with eSewa
                </a>
                <a href="payment-method.php" class="btn btn-default">
                    <i class="fa fa-arrow-left"></i> Choose Different Payment
                </a>
                <a href="index.php" class="btn btn-default">
                    <i class="fa fa-home"></i> Back to Home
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
