<?php
session_start();
include('includes/config.php');

if(strlen($_SESSION['login'])==0) {
    header('location:login.php');
    exit();
}

// eSewa Token API Configuration
define('ESEWA_BASE_URL', 'https://esewa.com.np/epay/api/v1'); // Update with actual base URL
define('ESEWA_CLIENT_SECRET', 'BhwIWQQADhIYSxILExMcAgFXFhcOBwAKBgAXEQ==');
define('ESEWA_USERNAME', 'EPAYTEST');
define('ESEWA_PASSWORD', 'Nepal@123');

class EsewaTokenAPI {
    private $access_token = null;
    private $refresh_token = null;
    private $token_expires = 0;
    
    public function __construct() {
        $this->authenticate();
    }
    
    // Step 1: Authentication
    private function authenticate() {
        $url = ESEWA_BASE_URL . '/access-token';
        
        $data = array(
            'grant_type' => 'password',
            'client_secret' => base64_encode(ESEWA_CLIENT_SECRET),
            'username' => ESEWA_USERNAME,
            'password' => base64_encode(ESEWA_PASSWORD)
        );
        
        $response = $this->makeRequest($url, 'POST', $data);
        
        if (isset($response['access_token'])) {
            $this->access_token = $response['access_token'];
            $this->refresh_token = $response['refresh_token'];
            $this->token_expires = time() + $response['expires_in'];
            return true;
        }
        
        return false;
    }
    
    // Step 2: Generate Token for Payment
    public function generatePaymentToken($order_id, $amount, $product_name) {
        // Generate a unique token for this payment
        $token = 'TOKEN_' . $order_id . '_' . time() . '_' . rand(1000, 9999);
        
        // Store token in database for later verification
        global $con;
        $user_id = $_SESSION['id'];
        mysqli_query($con, "UPDATE orders SET paymentToken='$token' WHERE id='$order_id' AND userId='$user_id'");
        
        return $token;
    }
    
    // Step 3: Inquiry API (called by eSewa to validate token)
    public function handleInquiry($request_id) {
        global $con;
        
        // Find order by token
        $query = mysqli_query($con, "SELECT orders.*, products.productName, products.productPrice 
                                   FROM orders 
                                   JOIN products ON orders.productId = products.id 
                                   WHERE orders.paymentToken='$request_id' AND orders.paymentMethod IS NULL");
        
        if ($row = mysqli_fetch_array($query)) {
            $shipping_charge = isset($row['shippingCharge']) ? $row['shippingCharge'] : 0;
            $amount = $row['quantity'] * $row['productPrice'] + $shipping_charge;
            
            return array(
                'request_id' => $request_id,
                'response_code' => 0,
                'response_message' => 'success',
                'amount' => $amount,
                'properties' => array(
                    'customer_name' => $_SESSION['name'] ?? 'Customer',
                    'product_name' => $row['productName'],
                    'quantity' => $row['quantity'],
                    'order_id' => $row['id'],
                    'customer_id' => $_SESSION['id']
                )
            );
        } else {
            return array(
                'response_code' => 1,
                'response_message' => 'Invalid token'
            );
        }
    }
    
    // Step 4: Payment API (called by eSewa after successful payment)
    public function handlePayment($request_id, $amount, $transaction_code) {
        global $con;
        
        // Find order by token
        $query = mysqli_query($con, "SELECT * FROM orders WHERE paymentToken='$request_id' AND paymentMethod IS NULL");
        
        if ($row = mysqli_fetch_array($query)) {
            $shipping_charge = isset($row['shippingCharge']) ? $row['shippingCharge'] : 0;
            $order_amount = $row['quantity'] * $row['productPrice'] + $shipping_charge;
            
            // Verify amount matches
            if ($amount == $order_amount) {
                // Update order with payment details
                $reference_code = 'REF_' . $row['id'] . '_' . time();
                mysqli_query($con, "UPDATE orders SET 
                                   paymentMethod='eSewa', 
                                   paymentStatus='Completed', 
                                   transactionId='$transaction_code',
                                   referenceCode='$reference_code',
                                   paymentToken=NULL 
                                   WHERE id='".$row['id']."'");
                
                return array(
                    'request_id' => $request_id,
                    'response_code' => 0,
                    'response_message' => 'Payment successful',
                    'amount' => $amount,
                    'reference_code' => $reference_code
                );
            } else {
                return array(
                    'response_code' => 1,
                    'response_message' => 'Amount mismatch'
                );
            }
        } else {
            return array(
                'response_code' => 1,
                'response_message' => 'Invalid token'
            );
        }
    }
    
    // Step 5: Status Check API
    public function checkStatus($request_id, $amount, $transaction_code) {
        global $con;
        
        // Find order by transaction code
        $query = mysqli_query($con, "SELECT * FROM orders WHERE transactionId='$transaction_code'");
        
        if ($row = mysqli_fetch_array($query)) {
            return array(
                'request_id' => $request_id,
                'response_code' => 0,
                'status' => 'SUCCESS',
                'response_message' => 'Payment successful',
                'amount' => $amount,
                'reference_code' => $row['referenceCode'] ?? ''
            );
        } else {
            return array(
                'response_code' => 1,
                'status' => 'FAILED',
                'response_message' => 'Payment not found',
                'amount' => $amount,
                'reference_code' => ''
            );
        }
    }
    
    private function makeRequest($url, $method = 'GET', $data = null, $headers = array()) {
        $curl = curl_init();
        
        $default_headers = array(
            'Content-Type: application/json',
            'Accept: application/json'
        );
        
        if ($this->access_token) {
            $default_headers[] = 'Authorization: Bearer ' . $this->access_token;
        }
        
        $headers = array_merge($default_headers, $headers);
        
        curl_setopt($curl, CURLOPT_URL, $url);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
        
        if ($method === 'POST') {
            curl_setopt($curl, CURLOPT_POST, true);
            if ($data) {
                curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($data));
            }
        }
        
        $response = curl_exec($curl);
        $http_code = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);
        
        if ($http_code === 200) {
            return json_decode($response, true);
        }
        
        return false;
    }
}

// Handle API requests from eSewa
if (isset($_GET['action'])) {
    $esewa = new EsewaTokenAPI();
    
    switch ($_GET['action']) {
        case 'inquiry':
            $request_id = $_GET['request_id'] ?? $_POST['request_id'] ?? '';
            $response = $esewa->handleInquiry($request_id);
            header('Content-Type: application/json');
            echo json_encode($response);
            exit();
            
        case 'payment':
            $input = json_decode(file_get_contents('php://input'), true);
            $response = $esewa->handlePayment(
                $input['request_id'] ?? '',
                $input['amount'] ?? 0,
                $input['transaction_code'] ?? ''
            );
            header('Content-Type: application/json');
            echo json_encode($response);
            exit();
            
        case 'status':
            $input = json_decode(file_get_contents('php://input'), true);
            $response = $esewa->checkStatus(
                $input['request_id'] ?? '',
                $input['amount'] ?? 0,
                $input['transaction_code'] ?? ''
            );
            header('Content-Type: application/json');
            echo json_encode($response);
            exit();
    }
}

// Handle payment initiation
if (isset($_POST['initiate_payment'])) {
    $user_id = $_SESSION['id'];
    $query = mysqli_query($con, "SELECT orders.*, products.productName, products.productPrice FROM orders 
                               JOIN products ON orders.productId = products.id 
                               WHERE orders.userId='$user_id' AND orders.paymentMethod IS NULL 
                               ORDER BY orders.id DESC LIMIT 1");
    
    if ($row = mysqli_fetch_array($query)) {
        $esewa = new EsewaTokenAPI();
        $shipping_charge = isset($row['shippingCharge']) ? $row['shippingCharge'] : 0;
        $token = $esewa->generatePaymentToken($row['id'], $row['quantity'] * $row['productPrice'] + $shipping_charge, $row['productName']);
        
        // Redirect to eSewa with token and required parameters
        $amount = $row['quantity'] * $row['productPrice'] + $shipping_charge;
        $esewa_url = "https://esewa.com.np/epay/main?token=" . $token . "&amt=" . $amount . "&pid=" . $row['id'];
        header("Location: " . $esewa_url);
        exit();
    } else {
        $message = "No pending orders found.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
    <title>PC Palace | eSewa Token Payment</title>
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
        
        .api-info {
            background: #e3f2fd;
            border: 1px solid #2196f3;
            padding: 15px;
            border-radius: 5px;
            margin: 20px 0;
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
                <li class='active'>eSewa Token Payment</li>
            </ul>
        </div>
    </div>
</div>

<div class="body-content outer-top-bd">
    <div class="container">
        <div class="esewa-payment-container">
            <img src="https://tse3.mm.bing.net/th/id/OIP.fN2-tKH3zajr_XyM520I7wHaE5?rs=1&pid=ImgDetMain&o=7&rm=3" alt="eSewa" class="esewa-logo-large">
            
            <h2 class="text-center">eSewa Token-Based Payment</h2>
            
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
                <p><strong>Order ID:</strong> <?php echo $row['id']; ?></p>
                <p><strong>Amount:</strong> NPR <?php echo number_format($amount, 2); ?></p>
                <p><strong>Product:</strong> <?php echo htmlentities($row['productName']); ?></p>
                <p><strong>Quantity:</strong> <?php echo $row['quantity']; ?></p>
                <p><strong>Product Price:</strong> NPR <?php echo number_format($row['productPrice'], 2); ?></p>
                <p><strong>Shipping Charge:</strong> NPR <?php echo number_format($shipping_charge, 2); ?></p>
                <?php else: ?>
                <p><strong>No pending orders found.</strong></p>
                <?php endif; ?>
            </div>
            
            <div class="api-info">
                <h5><i class="fa fa-info-circle"></i> Token-Based Payment</h5>
                <p>This uses eSewa's modern Token-based API for secure payments.</p>
                <ul>
                    <li>Unique token generated for each payment</li>
                    <li>Secure API communication</li>
                    <li>Real-time payment verification</li>
                    <li>Enhanced security features</li>
                </ul>
            </div>
            
            <form method="post" class="text-center">
                <button type="submit" name="initiate_payment" class="btn btn-success btn-lg">
                    <i class="fa fa-credit-card"></i> Pay with eSewa Token
                </button>
            </form>
            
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
