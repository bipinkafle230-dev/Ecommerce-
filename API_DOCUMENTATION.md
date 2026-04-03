# NEON-X E-Commerce API Documentation

## Base URL
```
http://localhost/api/
```

## Authentication
All endpoints (except auth/register and auth/login) require a Bearer token in the Authorization header:
```
Authorization: Bearer YOUR_JWT_TOKEN
```

---

## 1. Authentication Endpoints

### Register
- **POST** `/api/auth.php/register`
- **Request Body:**
```json
{
    "email": "user@example.com",
    "password": "password123",
    "first_name": "John",
    "last_name": "Doe",
    "phone": "9800000000"
}
```
- **Response:**
```json
{
    "success": true,
    "message": "Registration successful",
    "user": { "id": 1, "email": "user@example.com", ... },
    "token": "eyJ..."
}
```

### Login
- **POST** `/api/auth.php/login`
- **Request Body:**
```json
{
    "email": "user@example.com",
    "password": "password123"
}
```
- **Response:**
```json
{
    "success": true,
    "message": "Login successful",
    "user": { "id": 1, "email": "user@example.com", ... },
    "token": "eyJ...",
    "expires_in": 86400
}
```

### Get Current User
- **GET** `/api/auth.php/me`
- **Headers:** Authorization required
- **Response:**
```json
{
    "success": true,
    "user": { "id": 1, "email": "user@example.com", ... }
}
```

### Change Password
- **POST** `/api/auth.php/change-password`
- **Headers:** Authorization required
- **Request Body:**
```json
{
    "current_password": "old_password",
    "new_password": "new_password123"
}
```

### Forgot Password
- **POST** `/api/auth.php/forgot-password`
- **Request Body:**
```json
{
    "email": "user@example.com"
}
```

### Reset Password
- **POST** `/api/auth.php/reset-password`
- **Request Body:**
```json
{
    "token": "reset_token",
    "new_password": "new_password123"
}
```

---

## 2. Products Endpoints

### Get All Products
- **GET** `/api/products.php`
- **Query Parameters:**
  - `category_id` - Filter by category
  - `search` - Search products
  - `min_price` - Minimum price
  - `max_price` - Maximum price
  - `sort_by` - Sort field (default: created_at)
  - `sort_order` - ASC or DESC
  - `page` - Page number
  - `limit` - Items per page
- **Response:**
```json
{
    "success": true,
    "products": [...],
    "page": 1,
    "limit": 12
}
```

### Get Featured Products
- **GET** `/api/products.php/featured`
- **Query Parameters:**
  - `limit` - Number of products (default: 8)

### Get Product by ID
- **GET** `/api/products.php/{id}`
- **Query Parameters:**
  - `include_reviews` - Include reviews (0 or 1)
  - `include_related` - Include related products (0 or 1)
- **Response:**
```json
{
    "success": true,
    "product": {
        "id": 1,
        "name": "Product Name",
        "price": 99.99,
        "description": "...",
        "gallery_images": [...],
        "tags": [...],
        "reviews": [...],
        "related": [...]
    }
}
```

### Get Products by Category
- **GET** `/api/products.php/category/{category_id}`
- **Query Parameters:**
  - `limit` - Items limit

### Search Products
- **GET** `/api/products.php/search/{query}`
- **Query Parameters:**
  - `limit` - Items limit

### Get Related Products
- **GET** `/api/products.php/related/{product_id}`
- **Query Parameters:**
  - `limit` - Number of related products (default: 4)

### Create Product (Admin)
- **POST** `/api/products.php`
- **Headers:** Authorization required (Admin)
- **Request Body:**
```json
{
    "name": "New Product",
    "price": 99.99,
    "category_id": 1,
    "description": "Product description",
    "image_url": "...",
    "gallery_images": [...],
    "tags": [...],
    "specifications": {...},
    "is_active": 1,
    "is_featured": 0
}
```

### Update Product (Admin)
- **PUT** `/api/products.php/{id}`
- **Headers:** Authorization required (Admin)
- **Request Body:** Same as Create

### Delete Product (Admin)
- **DELETE** `/api/products.php/{id}`
- **Headers:** Authorization required (Admin)

### Add Product Review
- **POST** `/api/products.php/review/{product_id}`
- **Headers:** Authorization required
- **Request Body:**
```json
{
    "rating": 5,
    "title": "Great product!",
    "comment": "Very satisfied with this purchase"
}
```

### Update Inventory (Admin)
- **PUT** `/api/products.php/{id}/inventory`
- **Headers:** Authorization required (Admin)
- **Request Body:**
```json
{
    "quantity": 10,
    "reason": "restock"
}
```

---

## 3. Cart Endpoints

### Get Cart
- **GET** `/api/cart.php`
- **Headers:** Authorization required
- **Response:**
```json
{
    "success": true,
    "items": [...],
    "count": 3,
    "summary": {
        "subtotal": 299.97,
        "discount": 0,
        "tax": 29.99,
        "shipping": 10.00,
        "total": 339.96
    }
}
```

### Get Cart Count
- **GET** `/api/cart.php/count`
- **Headers:** Authorization required

### Get Cart Summary
- **GET** `/api/cart.php/summary`
- **Headers:** Authorization required
- **Query Parameters:**
  - `shipping` - Shipping method (default: standard)
  - `coupon` - Coupon code

### Add Item to Cart
- **POST** `/api/cart.php/add`
- **Headers:** Authorization required
- **Request Body:**
```json
{
    "product_id": 1,
    "quantity": 2,
    "selected_options": {
        "size": "M",
        "color": "Red"
    }
}
```

### Update Cart Item Quantity
- **PUT** `/api/cart.php/{cart_item_id}/quantity`
- **Headers:** Authorization required
- **Request Body:**
```json
{
    "quantity": 3
}
```

### Remove Cart Item
- **DELETE** `/api/cart.php/{cart_item_id}`
- **Headers:** Authorization required

### Save Item for Later
- **POST** `/api/cart.php/save`
- **Headers:** Authorization required
- **Request Body:**
```json
{
    "cart_item_id": 1
}
```

### Get Saved Items
- **GET** `/api/cart.php/saved`
- **Headers:** Authorization required

### Move Saved Item to Cart
- **PUT** `/api/cart.php/{cart_item_id}/move-to-cart`
- **Headers:** Authorization required

### Validate Coupon
- **POST** `/api/cart.php/validate-coupon`
- **Headers:** Authorization required
- **Request Body:**
```json
{
    "coupon_code": "SAVE10"
}
```

---

## 4. Orders Endpoints

### Get User Orders
- **GET** `/api/orders.php`
- **Headers:** Authorization required
- **Query Parameters:**
  - `page` - Page number
  - `limit` - Items per page

### Get Order Details
- **GET** `/api/orders.php/{order_id}`
- **Headers:** Authorization required
- **Response:**
```json
{
    "success": true,
    "order": {
        "id": 1,
        "order_number": "ORD20240101ABC",
        "status": "confirmed",
        "total_amount": 339.96,
        "items": [...],
        "shipping_address": {...},
        "payment": {...}
    }
}
```

### Create Order
- **POST** `/api/orders.php/create`
- **Headers:** Authorization required
- **Request Body:**
```json
{
    "shipping_address": {
        "first_name": "John",
        "last_name": "Doe",
        "street": "123 Main St",
        "city": "Kathmandu",
        "state": "Kathmandu",
        "zip": "44600",
        "country": "Nepal",
        "phone": "9800000000"
    },
    "billing_address": {...},
    "shipping_method": "standard",
    "payment_method": "stripe",
    "coupon_code": "SAVE10"
}
```
- **Response:**
```json
{
    "success": true,
    "order_id": 1,
    "order_number": "ORD20240101ABC",
    "total": 339.96
}
```

### Cancel Order
- **DELETE** `/api/orders.php/{order_id}`
- **Headers:** Authorization required

### Initiate Return
- **POST** `/api/orders.php/return/{order_id}`
- **Headers:** Authorization required
- **Request Body:**
```json
{
    "reason": "product_defective",
    "items": [1, 2]
}
```

### Update Order Status (Admin)
- **PUT** `/api/orders.php/{order_id}/status`
- **Headers:** Authorization required (Admin)
- **Request Body:**
```json
{
    "status": "shipped"
}
```

---

## 5. Payment Endpoints

### Initiate eSewa Payment
- **POST** `/api/payment.php/esewa`
- **Headers:** Authorization required
- **Request Body:**
```json
{
    "order_id": 1,
    "return_url": "https://example.com/verify"
}
```

### Initiate Khalti Payment
- **POST** `/api/payment.php/khalti`
- **Headers:** Authorization required
- **Request Body:**
```json
{
    "order_id": 1,
    "return_url": "https://example.com/verify"
}
```

### Initiate Google Pay Payment
- **POST** `/api/payment.php/google-pay`
- **Headers:** Authorization required
- **Request Body:**
```json
{
    "order_id": 1
}
```

### Initiate Stripe Payment
- **POST** `/api/payment.php/stripe`
- **Headers:** Authorization required
- **Request Body:**
```json
{
    "order_id": 1
}
```

### Verify eSewa Payment
- **POST** `/api/payment.php/verify/esewa`
- **Request Body:**
```json
{
    "transaction_id": "esa_1234567890"
}
```

### Verify Khalti Payment
- **POST** `/api/payment.php/verify/khalti`
- **Request Body:**
```json
{
    "transaction_id": "khalti_1234567890",
    "token": "khalti_token"
}
```

### Verify Google Pay
- **POST** `/api/payment.php/verify/google-pay`
- **Request Body:**
```json
{
    "token": "google_pay_token",
    "order_id": 1
}
```

### Get Transaction
- **GET** `/api/payment.php/transaction/{order_id}`
- **Headers:** Authorization required

### Process Refund
- **POST** `/api/payment.php/refund`
- **Headers:** Authorization required
- **Request Body:**
```json
{
    "order_id": 1
}
```

---

## Error Responses

All errors follow this format:
```json
{
    "success": false,
    "message": "Error message",
    "status": 400
}
```

### Common Status Codes:
- `200` - OK
- `201` - Created
- `400` - Bad Request
- `401` - Unauthorized
- `403` - Forbidden
- `404` - Not Found
- `405` - Method Not Allowed
- `500` - Server Error

---

## Setup Instructions

1. **Database Setup**
   - Import `config/database.sql` to your MySQL database
   - Update database credentials in `config/config.php`

2. **Configure Payment Gateways**
   - Update payment gateway credentials in `config/config.php`
   - eSewa, Khalti, Google Pay, and Stripe keys

3. **API Base URL**
   - Update API base URL in frontend configuration
   - Ensure CORS is properly configured

4. **Testing**
   - Use Postman or similar tool to test endpoints
   - Create test user account first
   - Get JWT token from login endpoint
   - Use token in Authorization header for authenticated requests

---

## Rate Limiting
Not currently implemented. Consider adding for production.

## Pagination
Default items per page: 12
Max items per page: 100

## Filtering
- Product filters: category, price range, search
- Order filters: status, date range
- Support for multiple filters combined

---

*Last Updated: 2024*
*API Version: 1.0*
