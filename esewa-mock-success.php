<?php
session_start();
include('includes/config.php');

if(strlen($_SESSION['login'])==0) {
    header('location:login.php');
    exit();
}

$transaction_id = $_GET['ref_id'] ?? 'MOCK_' . time();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
    <title>PC Palace | Mock Payment Success</title>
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
        
        .mock-badge {
            background: #ffc107;
            color: #856404;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            display: inline-block;
            margin-bottom: 20px;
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
                <li class='active'>Mock Payment Success</li>
            </ul>
        </div>
    </div>
</div>

<div class="body-content outer-top-bd">
    <div class="container">
        <div class="success-container">
            <div class="mock-badge">MOCK PAYMENT</div>
            
            <div class="success-icon">
                <i class="fa fa-check"></i>
            </div>
            
            <h2 style="color: #28a745;">Mock Payment Successful!</h2>
            <p>This is a simulated successful payment for testing purposes.</p>
            
            <div class="alert alert-success">
                <h4><i class="fa fa-credit-card"></i> Mock Transaction Details</h4>
                <p><strong>Transaction ID:</strong> <?php echo $transaction_id; ?></p>
                <p><strong>Payment Method:</strong> eSewa (Mock)</p>
                <p><strong>Status:</strong> Completed</p>
            </div>
            
            <div class="alert alert-info">
                <h5><i class="fa fa-info-circle"></i> Important Note</h5>
                <p>This is a <strong>mock payment simulation</strong> for testing purposes.</p>
                <p>In a real scenario, this would be an actual eSewa payment.</p>
            </div>
            
            <div class="text-center">
                <a href="order-history.php" class="btn btn-primary">
                    <i class="fa fa-list"></i> View Order History
                </a>
                <a href="index.php" class="btn btn-default">
                    <i class="fa fa-home"></i> Continue Shopping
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

