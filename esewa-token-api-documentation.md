# eSewa Token-Based API Integration

## Overview
This document describes the complete integration of eSewa's modern Token-based API into the PC Palace e-commerce system. This implementation follows the official eSewa API documentation and provides a secure, modern payment solution.

## Features Implemented

### 🔐 **Authentication System**
- Bearer Token Authentication
- Automatic token refresh
- Secure API communication

### 🎫 **Token-Based Payment Flow**
1. **Token Generation**: Unique payment token created for each order
2. **Inquiry API**: eSewa validates token with merchant server
3. **Payment Processing**: Secure payment through eSewa
4. **Status Verification**: Real-time payment status checking

### 🛡️ **Security Features**
- Unique tokens for each transaction
- Amount verification
- Transaction code validation
- Reference code generation

## API Endpoints

### 1. **Inquiry API** (GET)
**Purpose**: eSewa calls this to validate payment token and get order details

**URL**: `https://your-domain.com/esewa-api-endpoints.php/{token}`

**Response**:
```json
{
    "request_id": "TOKEN_11_1234567890_1234",
    "response_code": 0,
    "response_message": "success",
    "amount": 100000,
    "properties": {
        "customer_name": "PC Palace Customer",
        "product_name": "Acer Nitro 16 Gaming Laptop",
        "quantity": "1",
        "order_id": "11",
        "customer_id": "8"
    }
}
```

### 2. **Payment API** (POST)
**Purpose**: eSewa calls this after successful payment

**URL**: `https://your-domain.com/esewa-api-endpoints.php/payment`

**Request**:
```json
{
    "request_id": "TOKEN_11_1234567890_1234",
    "amount": 100000,
    "transaction_code": "01XV31A"
}
```

**Response**:
```json
{
    "request_id": "TOKEN_11_1234567890_1234",
    "response_code": 0,
    "response_message": "Payment successful",
    "amount": 100000,
    "reference_code": "REF_11_1234567890"
}
```

### 3. **Status Check API** (POST)
**Purpose**: Verify payment status

**URL**: `https://your-domain.com/esewa-api-endpoints.php/status`

**Request**:
```json
{
    "request_id": "TOKEN_11_1234567890_1234",
    "amount": 100000,
    "transaction_code": "01XV31A"
}
```

**Response**:
```json
{
    "request_id": "TOKEN_11_1234567890_1234",
    "response_code": 0,
    "status": "SUCCESS",
    "response_message": "Payment successful",
    "amount": 100000,
    "reference_code": "REF_11_1234567890"
}
```

## Database Schema

### New Columns Added:
- **`paymentToken`**: VARCHAR(255) - Stores unique payment token
- **`referenceCode`**: VARCHAR(100) - Stores merchant reference code
- **`paymentStatus`**: VARCHAR(50) - Payment status (Pending/Completed)
- **`transactionId`**: VARCHAR(100) - eSewa transaction ID

## Payment Flow

### Step 1: Customer Initiates Payment
1. Customer selects eSewa payment method
2. System generates unique payment token
3. Token stored in database
4. Customer redirected to eSewa with token

### Step 2: eSewa Validates Token
1. eSewa calls Inquiry API with token
2. System validates token and returns order details
3. eSewa displays payment amount to customer

### Step 3: Payment Processing
1. Customer completes payment on eSewa
2. eSewa calls Payment API with transaction details
3. System verifies amount and updates order
4. Payment marked as completed

### Step 4: Status Verification
1. System can verify payment status
2. Transaction details stored for reconciliation
3. Order status updated in admin panel

## Configuration

### eSewa Test Credentials:
```php
define('ESEWA_CLIENT_SECRET', 'BhwIWQQADhIYSxILExMcAgFXFhcOBwAKBgAXEQ==');
define('ESEWA_USERNAME', 'EPAYTEST');
define('ESEWA_PASSWORD', 'Nepal@123');
```

### Test User Credentials:
- **eSewa ID**: 9806800001, 9806800002, 9806800003, 9806800004, 9806800005
- **Password**: Nepal@123
- **MPIN**: 1122

## Files Created

### 1. **`esewa-token-api.php`**
- Main payment page for token-based payments
- Token generation and payment initiation
- User interface for payment details

### 2. **`esewa-api-endpoints.php`**
- API endpoints for eSewa communication
- Inquiry, Payment, and Status APIs
- JSON response handling

### 3. **`update-database.php`**
- Database schema updates
- Adds required columns for token-based API

## Testing Instructions

### 1. **Setup Database**
```bash
# Run database update
http://localhost/update-database.php
```

### 2. **Test Payment Flow**
1. Add product to cart
2. Proceed to checkout
3. Select eSewa payment
4. Click "Pay with eSewa Token"
5. Use test credentials on eSewa

### 3. **API Testing**
```bash
# Test Inquiry API
GET http://localhost/esewa-api-endpoints.php/TOKEN_11_1234567890_1234

# Test Payment API
POST http://localhost/esewa-api-endpoints.php/payment
Content-Type: application/json

{
    "request_id": "TOKEN_11_1234567890_1234",
    "amount": 100000,
    "transaction_code": "01XV31A"
}
```

## Security Considerations

### ✅ **Implemented Security Features**
- Unique tokens for each transaction
- Amount verification
- Token expiration handling
- Secure API communication
- CORS protection

### 🔒 **Additional Security Recommendations**
1. **HTTPS**: Use SSL certificates in production
2. **IP Whitelisting**: Restrict API access to eSewa IPs
3. **Rate Limiting**: Implement API rate limiting
4. **Logging**: Add comprehensive payment logging
5. **Monitoring**: Set up payment monitoring alerts

## Error Handling

### Common Error Responses:
```json
// Invalid Token
{
    "response_code": 1,
    "response_message": "Invalid token"
}

// Amount Mismatch
{
    "response_code": 1,
    "response_message": "Amount mismatch"
}

// Missing Parameters
{
    "response_code": 1,
    "response_message": "Missing required parameters"
}
```

## Production Deployment

### 1. **Update Configuration**
- Replace test credentials with live credentials
- Update API base URLs
- Configure SSL certificates

### 2. **Security Setup**
- Implement IP whitelisting
- Add rate limiting
- Set up monitoring

### 3. **Testing**
- Test with live eSewa environment
- Verify all API endpoints
- Test error scenarios

## Support and Maintenance

### Monitoring:
- Payment success/failure rates
- API response times
- Error logs
- Transaction reconciliation

### Troubleshooting:
- Check API endpoint accessibility
- Verify database connectivity
- Monitor payment token generation
- Review error logs

## Conclusion

The eSewa Token-based API integration provides:
- ✅ Modern, secure payment processing
- ✅ Real-time payment verification
- ✅ Comprehensive error handling
- ✅ Production-ready implementation
- ✅ Full API documentation compliance

This implementation follows eSewa's official API specifications and provides a robust, secure payment solution for PC Palace.

