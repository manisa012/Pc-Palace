<?php
session_start();
include('includes/config.php');

echo "<h2>eSewa Connection Test</h2>";

// Test 1: Check if we can reach eSewa
echo "<h3>1. Testing eSewa Connectivity</h3>";

$esewa_url = "https://esewa.com.np/epay/main";
$curl = curl_init();
curl_setopt($curl, CURLOPT_URL, $esewa_url);
curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($curl, CURLOPT_TIMEOUT, 10);
curl_setopt($curl, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36');

$response = curl_exec($curl);
$http_code = curl_getinfo($curl, CURLINFO_HTTP_CODE);
$error = curl_error($curl);
curl_close($curl);

if ($http_code == 200) {
    echo "<p style='color: green;'>✅ eSewa is reachable (HTTP Code: $http_code)</p>";
} else {
    echo "<p style='color: red;'>❌ eSewa connection failed (HTTP Code: $http_code)</p>";
    if ($error) {
        echo "<p style='color: red;'>Error: $error</p>";
    }
}

// Test 2: Check current configuration
echo "<h3>2. Current Configuration</h3>";
echo "<ul>";
echo "<li><strong>Merchant ID:</strong> EPAYTEST</li>";
echo "<li><strong>Test URL:</strong> https://esewa.com.np/epay/main</li>";
echo "<li><strong>Verify URL:</strong> https://esewa.com.np/epay/transrec</li>";
echo "</ul>";

// Test 3: Test with different parameters
echo "<h3>3. Testing Different Parameter Combinations</h3>";

$test_cases = [
    [
        'name' => 'Basic Test',
        'params' => [
            'amt' => 100,
            'pid' => 'TEST_ORDER_001',
            'scd' => 'EPAYTEST'
        ]
    ],
    [
        'name' => 'With Success/Failure URLs',
        'params' => [
            'amt' => 100,
            'pid' => 'TEST_ORDER_002',
            'scd' => 'EPAYTEST',
            'su' => 'http://localhost/success.php',
            'fu' => 'http://localhost/failure.php'
        ]
    ],
    [
        'name' => 'With All Parameters',
        'params' => [
            'amt' => 100,
            'pdc' => 0,
            'psc' => 0,
            'txAmt' => 0,
            'tAmt' => 100,
            'pid' => 'TEST_ORDER_003',
            'scd' => 'EPAYTEST',
            'su' => 'http://localhost/success.php',
            'fu' => 'http://localhost/failure.php'
        ]
    ]
];

foreach ($test_cases as $test) {
    echo "<h4>{$test['name']}</h4>";
    
    $curl = curl_init();
    curl_setopt($curl, CURLOPT_URL, $esewa_url);
    curl_setopt($curl, CURLOPT_POST, true);
    curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($test['params']));
    curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($curl, CURLOPT_TIMEOUT, 10);
    curl_setopt($curl, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($curl, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36');
    
    $response = curl_exec($curl);
    $http_code = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $final_url = curl_getinfo($curl, CURLINFO_EFFECTIVE_URL);
    curl_close($curl);
    
    echo "<p><strong>HTTP Code:</strong> $http_code</p>";
    echo "<p><strong>Final URL:</strong> $final_url</p>";
    
    if (strpos($response, 'Service unavailable') !== false) {
        echo "<p style='color: red;'>❌ Service unavailable error</p>";
    } elseif (strpos($response, 'error') !== false) {
        echo "<p style='color: orange;'>⚠️ Error in response</p>";
        echo "<pre>" . htmlentities(substr($response, 0, 500)) . "</pre>";
    } else {
        echo "<p style='color: green;'>✅ Response received</p>";
        echo "<pre>" . htmlentities(substr($response, 0, 500)) . "</pre>";
    }
}

// Test 4: Alternative eSewa URLs
echo "<h3>4. Testing Alternative eSewa URLs</h3>";

$alternative_urls = [
    'https://esewa.com.np/epay/main',
    'https://esewa.com.np/epay/test',
    'https://test.esewa.com.np/epay/main',
    'https://epay.esewa.com.np/main'
];

foreach ($alternative_urls as $url) {
    $curl = curl_init();
    curl_setopt($curl, CURLOPT_URL, $url);
    curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($curl, CURLOPT_TIMEOUT, 5);
    curl_setopt($curl, CURLOPT_NOBODY, true);
    
    $response = curl_exec($curl);
    $http_code = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);
    
    if ($http_code == 200) {
        echo "<p style='color: green;'>✅ $url (HTTP Code: $http_code)</p>";
    } else {
        echo "<p style='color: red;'>❌ $url (HTTP Code: $http_code)</p>";
    }
}

// Test 5: Check if we have a pending order
echo "<h3>5. Current Order Status</h3>";

if(strlen($_SESSION['login']) > 0) {
    $user_id = $_SESSION['id'];
    $query = mysqli_query($con, "SELECT orders.*, products.productName, products.productPrice FROM orders 
                               JOIN products ON orders.productId = products.id 
                               WHERE orders.userId='$user_id' AND orders.paymentMethod IS NULL 
                               ORDER BY orders.id DESC LIMIT 1");
    
    if($row = mysqli_fetch_array($query)) {
        $shipping_charge = isset($row['shippingCharge']) ? $row['shippingCharge'] : 0;
        $amount = $row['quantity'] * $row['productPrice'] + $shipping_charge;
        echo "<p style='color: green;'>✅ Pending order found:</p>";
        echo "<ul>";
        echo "<li><strong>Order ID:</strong> " . $row['id'] . "</li>";
        echo "<li><strong>Product:</strong> " . htmlentities($row['productName']) . "</li>";
        echo "<li><strong>Amount:</strong> NPR " . number_format($amount, 2) . "</li>";
        echo "</ul>";
    } else {
        echo "<p style='color: orange;'>⚠️ No pending orders found</p>";
    }
} else {
    echo "<p style='color: red;'>❌ User not logged in</p>";
}

echo "<h3>6. Recommendations</h3>";
echo "<div style='background: #f8f9fa; padding: 15px; border-radius: 5px;'>";
echo "<h4>If eSewa is unavailable:</h4>";
echo "<ol>";
echo "<li><strong>Wait and retry:</strong> eSewa test environment might be temporarily down</li>";
echo "<li><strong>Check eSewa status:</strong> Visit eSewa's official website for updates</li>";
echo "<li><strong>Contact eSewa support:</strong> For test environment issues</li>";
echo "<li><strong>Use alternative payment:</strong> Test with COD or other payment methods</li>";
echo "</ol>";

echo "<h4>Alternative Testing:</h4>";
echo "<ul>";
echo "<li><a href='payment-method.php'>Test other payment methods</a></li>";
echo "<li><a href='debug-orders.php'>Check order details</a></li>";
echo "<li><a href='test-esewa.php'>Run full eSewa test</a></li>";
echo "</ul>";
echo "</div>";

echo "<h3>7. Next Steps</h3>";
echo "<p>If eSewa test environment is down, you can:</p>";
echo "<ul>";
echo "<li>Test the payment flow with other payment methods (COD, Internet Banking, etc.)</li>";
echo "<li>Verify that the order processing works correctly</li>";
echo "<li>Check that the admin panel shows orders properly</li>";
echo "<li>Wait for eSewa test environment to come back online</li>";
echo "</ul>";
?>

