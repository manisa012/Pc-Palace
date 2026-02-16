<?php
session_start();
include('includes/config.php');

// eSewa Token API Configuration
define('ESEWA_CLIENT_SECRET', 'BhwIWQQADhIYSxILExMcAgFXFhcOBwAKBgAXEQ==');
define('ESEWA_USERNAME', 'EPAYTEST');
define('ESEWA_PASSWORD', 'Nepal@123');

// Set JSON content type for all responses
header('Content-Type: application/json');

// Handle CORS if needed
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Get the request path
$request_uri = $_SERVER['REQUEST_URI'];
$path = parse_url($request_uri, PHP_URL_PATH);
$path_parts = explode('/', trim($path, '/'));

// Extract action and parameters
$action = $path_parts[count($path_parts) - 1] ?? '';
$request_id = $path_parts[count($path_parts) - 2] ?? '';

// If no action in path, check query parameters
if (empty($action)) {
    $action = $_GET['action'] ?? '';
    $request_id = $_GET['request_id'] ?? '';
}

// Get request body for POST requests
$input = json_decode(file_get_contents('php://input'), true);

// Handle different API endpoints
switch ($action) {
    case 'inquiry':
        handleInquiry($request_id);
        break;
        
    case 'payment':
        handlePayment($input);
        break;
        
    case 'status':
        handleStatus($input);
        break;
        
    default:
        // Try to handle as inquiry with request_id as action
        if (!empty($action) && $action !== 'esewa-api-endpoints.php') {
            handleInquiry($action);
        } else {
            http_response_code(404);
            echo json_encode([
                'response_code' => 1,
                'response_message' => 'Invalid endpoint'
            ]);
        }
        break;
}

function handleInquiry($request_id) {
    global $con;
    
    if (empty($request_id)) {
        http_response_code(400);
        echo json_encode([
            'response_code' => 1,
            'response_message' => 'Request ID is required'
        ]);
        return;
    }
    
    // Find order by token
    $query = mysqli_query($con, "SELECT orders.*, products.productName, products.productPrice 
                               FROM orders 
                               JOIN products ON orders.productId = products.id 
                               WHERE orders.paymentToken='$request_id' AND orders.paymentMethod IS NULL");
    
    if ($row = mysqli_fetch_array($query)) {
        $shipping_charge = isset($row['shippingCharge']) ? $row['shippingCharge'] : 0;
        $amount = $row['quantity'] * $row['productPrice'] + $shipping_charge;
        
        $response = [
            'request_id' => $request_id,
            'response_code' => 0,
            'response_message' => 'success',
            'amount' => $amount,
            'properties' => [
                'customer_name' => 'PC Palace Customer',
                'product_name' => $row['productName'],
                'quantity' => (string)$row['quantity'],
                'order_id' => (string)$row['id'],
                'customer_id' => (string)$row['userId']
            ]
        ];
        
        echo json_encode($response);
    } else {
        http_response_code(404);
        echo json_encode([
            'response_code' => 1,
            'response_message' => 'Invalid token'
        ]);
    }
}

function handlePayment($input) {
    global $con;
    
    if (!isset($input['request_id']) || !isset($input['amount']) || !isset($input['transaction_code'])) {
        http_response_code(400);
        echo json_encode([
            'response_code' => 1,
            'response_message' => 'Missing required parameters'
        ]);
        return;
    }
    
    $request_id = $input['request_id'];
    $amount = $input['amount'];
    $transaction_code = $input['transaction_code'];
    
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
            
            $response = [
                'request_id' => $request_id,
                'response_code' => 0,
                'response_message' => 'Payment successful',
                'amount' => $amount,
                'reference_code' => $reference_code
            ];
            
            echo json_encode($response);
        } else {
            http_response_code(400);
            echo json_encode([
                'response_code' => 1,
                'response_message' => 'Amount mismatch'
            ]);
        }
    } else {
        http_response_code(404);
        echo json_encode([
            'response_code' => 1,
            'response_message' => 'Invalid token'
        ]);
    }
}

function handleStatus($input) {
    global $con;
    
    if (!isset($input['request_id']) || !isset($input['amount']) || !isset($input['transaction_code'])) {
        http_response_code(400);
        echo json_encode([
            'response_code' => 1,
            'response_message' => 'Missing required parameters'
        ]);
        return;
    }
    
    $request_id = $input['request_id'];
    $amount = $input['amount'];
    $transaction_code = $input['transaction_code'];
    
    // Find order by transaction code
    $query = mysqli_query($con, "SELECT * FROM orders WHERE transactionId='$transaction_code'");
    
    if ($row = mysqli_fetch_array($query)) {
        $response = [
            'request_id' => $request_id,
            'response_code' => 0,
            'status' => 'SUCCESS',
            'response_message' => 'Payment successful',
            'amount' => $amount,
            'reference_code' => $row['referenceCode'] ?? ''
        ];
        
        echo json_encode($response);
    } else {
        http_response_code(404);
        echo json_encode([
            'response_code' => 1,
            'status' => 'FAILED',
            'response_message' => 'Payment not found',
            'amount' => $amount,
            'reference_code' => ''
        ]);
    }
}
?>

