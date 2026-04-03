# NEON-X E-Commerce Backend Setup Guide

## Overview
NEON-X is a full-featured e-commerce platform with a comprehensive PHP/MySQL backend, featuring JWT authentication, multiple payment gateways, and an admin panel ready for implementation.

## Technology Stack
- **Backend**: PHP 7.4+
- **Database**: MySQL 5.7+
- **Authentication**: JWT (JSON Web Tokens) with HS256
- **Payment Gateways**: eSewa, Khalti, Google Pay, Stripe (Stripe requires separate composer package)
- **Security**: Bcrypt password hashing, prepared statements, CORS enabled

## Project Structure
```
ecommerce/
├── api/                 # API endpoints
│   ├── auth.php        # Authentication APIs
│   ├── products.php    # Product management
│   ├── cart.php        # Shopping cart
│   ├── orders.php      # Order management
│   ├── payment.php     # Payment processing
│   └── user.php        # User profile management
├── classes/            # Business logic classes
│   ├── Auth.php        # Authentication
│   ├── Product.php     # Product operations
│   ├── Cart.php        # Cart management
│   ├── Order.php       # Order operations
│   ├── Payment.php     # Payment processing
│   └── User.php        # User management
├── config/             # Configuration files
│   ├── config.php      # Main config & Response helper
│   ├── Database.php    # PDO connection & queries
│   └── database.sql    # Database schema
├── lib/                # Libraries
│   └── JWT.php         # JWT token handler
├── css/                # CSS stylesheets
│   └── style.css       # Main styles
├── js/                 # JavaScript files
│   └── app.js          # Frontend scripts
└── *.html              # HTML pages
```

## Installation Steps

### 1. Database Setup

#### Option A: Using phpMyAdmin
1. Log in to phpMyAdmin
2. Create a new database: `ecommerce_db`
3. Go to Import tab
4. Upload `config/database.sql`
5. Click Import

#### Option B: Using MySQL CLI
```bash
mysql -u root -p
CREATE DATABASE ecommerce_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ecommerce_db;
SOURCE /path/to/config/database.sql;
```

### 2. Update Database Credentials

Edit `config/config.php`:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'ecommerce_db');
define('DB_USER', 'root');
define('DB_PASS', 'your_password');
```

### 3. Configure API Settings

Edit `config/config.php`:
```php
// Base URL
define('SITE_URL', 'http://localhost:8000');

// JWT Settings
define('JWT_SECRET', 'your-super-secret-key-change-in-production');
define('JWT_ALGORITHM', 'HS256');
define('JWT_EXPIRY', 86400); // 24 hours

// Payment Gateway Credentials
// eSewa
define('ESEWA_MERCHANT_CODE', 'TESTMERCHANT');
define('ESEWA_PAYMENT_URL', 'https://uat.esewa.com.np/epay/main');
define('ESEWA_VERIFY_URL', 'https://uat.esewa.com.np/epay/transrec');

// Khalti
define('KHALTI_PUBLIC_KEY', 'your_khalti_public_key');
define('KHALTI_SECRET_KEY', 'your_khalti_secret_key');
define('KHALTI_PAYMENT_URL', 'https://khalti.com');
define('KHALTI_VERIFY_URL', 'https://khalti.com/api/v2/payment/verify/');

// Google Pay
define('GOOGLE_PAY_MERCHANT_ID', 'your_google_pay_merchant_id');

// Stripe (optional)
define('STRIPE_PUBLIC_KEY', 'your_stripe_public_key');
define('STRIPE_SECRET_KEY', 'your_stripe_secret_key');
```

### 4. Set Up Web Server

#### For Apache
- Ensure `mod_rewrite` is enabled
- Place project in `htdocs` or web root
- Access via `http://localhost/ecommerce/`

#### For PHP Built-in Server
```bash
cd /path/to/ecommerce
php -S localhost:8000
```

Then access via `http://localhost:8000`

### 5. File Permissions
```bash
chmod 755 ecommerce/
chmod 644 ecommerce/*.php
chmod 755 ecommerce/config/
chmod 755 ecommerce/api/
chmod 755 ecommerce/classes/
chmod 755 ecommerce/lib/
```

## API Endpoints

### Authentication
```
POST   /api/auth.php/register       - Register new user
POST   /api/auth.php/login          - User login
GET    /api/auth.php/me             - Get current user
POST   /api/auth.php/change-password - Change password
POST   /api/auth.php/forgot-password  - Request password reset
POST   /api/auth.php/reset-password   - Reset password
```

### Products
```
GET    /api/products.php            - Get all products
GET    /api/products.php/{id}       - Get product details
GET    /api/products.php/featured   - Get featured products
GET    /api/products.php/category/{id} - Get products by category
GET    /api/products.php/search/{query} - Search products
POST   /api/products.php            - Create product (Admin)
PUT    /api/products.php/{id}       - Update product (Admin)
DELETE /api/products.php/{id}       - Delete product (Admin)
POST   /api/products.php/review/{id} - Add product review
PUT    /api/products.php/{id}/inventory - Update inventory (Admin)
```

### Cart
```
GET    /api/cart.php                - Get cart
GET    /api/cart.php/count          - Get cart item count
GET    /api/cart.php/summary        - Get cart summary
POST   /api/cart.php/add            - Add item to cart
PUT    /api/cart.php/{id}/quantity  - Update item quantity
DELETE /api/cart.php/{id}           - Remove item from cart
POST   /api/cart.php/validate-coupon - Validate coupon
POST   /api/cart.php/save           - Save item for later
GET    /api/cart.php/saved          - Get saved items
```

### Orders
```
GET    /api/orders.php              - Get user orders
GET    /api/orders.php/{id}         - Get order details
POST   /api/orders.php/create       - Create order
DELETE /api/orders.php/{id}         - Cancel order
POST   /api/orders.php/return/{id}  - Initiate return
PUT    /api/orders.php/{id}/status  - Update status (Admin)
```

### Payments
```
POST   /api/payment.php/esewa       - Initiate eSewa payment
POST   /api/payment.php/khalti      - Initiate Khalti payment
POST   /api/payment.php/google-pay  - Initiate Google Pay
POST   /api/payment.php/stripe      - Initiate Stripe payment
POST   /api/payment.php/verify/esewa    - Verify eSewa payment
POST   /api/payment.php/verify/khalti   - Verify Khalti payment
POST   /api/payment.php/verify/google-pay - Verify Google Pay
GET    /api/payment.php/transaction/{id}  - Get transaction details
POST   /api/payment.php/refund      - Process refund
```

### User Profile
```
GET    /api/user.php                - Get profile
PUT    /api/user.php/profile        - Update profile
GET    /api/user.php/addresses      - Get addresses
POST   /api/user.php/addresses/add  - Add address
PUT    /api/user.php/addresses/{id} - Update address
DELETE /api/user.php/addresses/{id} - Delete address
GET    /api/user.php/wishlist       - Get wishlist
POST   /api/user.php/wishlist/add/{id} - Add to wishlist
DELETE /api/user.php/wishlist/{id}     - Remove from wishlist
GET    /api/user.php/preferences    - Get preferences
PUT    /api/user.php/preferences    - Update preferences
GET    /api/user.php/activity       - Get activity log
GET    /api/user.php/reviews        - Get user reviews
DELETE /api/user.php/account        - Delete account
```

## Testing the API

### Using cURL
```bash
# Register
curl -X POST http://localhost:8000/api/auth.php/register \
  -H "Content-Type: application/json" \
  -d '{
    "email": "user@test.com",
    "password": "password123",
    "first_name": "John",
    "last_name": "Doe"
  }'

# Login
curl -X POST http://localhost:8000/api/auth.php/login \
  -H "Content-Type: application/json" \
  -d '{
    "email": "user@test.com",
    "password": "password123"
  }'

# Get products
curl http://localhost:8000/api/products.php
```

### Using Postman
1. Create a new Postman collection
2. Set base URL: `http://localhost:8000`
3. For authenticated requests, set Authorization header:
   - Type: Bearer Token
   - Token: JWT from login response

## Features Implemented

### ✅ Completed
- User authentication with JWT
- Product management (CRUD)
- Shopping cart with inventory check
- Order creation and management
- Payment gateway integration (eSewa, Khalti, Google Pay, Stripe)
- User profiles and preferences
- Wishlist functionality
- Product reviews and ratings
- Inventory tracking with audit trail
- Coupon/discount system
- Email notification setup (ready for implementation)

### 🔄 Ready for Enhancement
- Admin dashboard (backend ready)
- Advanced analytics
- Email templates
- SMS notifications
- Two-factor authentication
- Social login integration

## Database Schema

### Core Tables
- **users**: User accounts
- **user_addresses**: Shipping/billing addresses
- **user_preferences**: Notification preferences
- **categories**: Product categories
- **products**: Product catalog
- **product_inventory**: Stock tracking

### Transaction Tables
- **shopping_carts**: Active shopping carts
- **orders**: Customer orders
- **order_items**: Order line items
- **order_tracking**: Order status tracking

### Additional Tables
- **reviews**: Product reviews
- **wishlists**: Saved products
- **coupons**: Discount codes
- **payment_transactions**: Payment logs
- **returns**: Return requests
- **admin_logs**: Admin activity logs
- **audit_trail**: System audit trail

## Security Considerations

### Implemented
✅ Password hashing with bcrypt
✅ JWT token-based authentication
✅ Prepared statements (SQL injection prevention)
✅ CORS headers configured
✅ Input validation for forms
✅ HTTP-only cookie recommendations

### Recommended for Production
- Enable HTTPS/SSL only
- Implement rate limiting
- Add CSRF tokens for sensitive operations
- Implement request signing for payment verification
- Set up regular database backups
- Implement API key rotation
- Add comprehensive logging
- Implement user activity monitoring

## Troubleshooting

### Database Connection Error
```
Check: DB_HOST, DB_NAME, DB_USER, DB_PASS in config.php
Verify: MySQL is running
      User has proper permissions
```

### JWT Token Issues
```
Update JWT_SECRET in config.php
Ensure token is in Authorization header: "Bearer YOUR_TOKEN"
Check token expiry time (default 24 hours)
```

### Payment Gateway Issues
```
eSewa: Verify merchant code in test environment
Khalti: Check API keys in config.php
Google Pay: Ensure merchant ID configuration
Stripe: Install composer package if using Stripe
```

### CORS Error
```
Check: Origin header is allowed in config.php
      API_CORS_ORIGIN setting
Enable CORS headers in your frontend requests
```

## Development Tips

### Adding a New API Endpoint
1. Create corresponding class method
2. Create API file in `/api/` folder
3. Implement request handling (GET/POST/PUT/DELETE)
4. Add to API_DOCUMENTATION.md
5. Test with Postman/cURL

### Database Migration
1. Create a backup
2. Update schema scripts
3. Run migration queries
4. Test all affected features

### Payment Gateway Testing
- Use eSewa/Khalti test credentials
- Test with provided test card numbers
- Verify webhook/callback endpoints
- Check transaction logging

## Environment Variables (For Production)
Create a `.env` file:
```
DB_HOST=production_host
DB_NAME=production_db
DB_USER=prod_user
DB_PASS=secure_password
JWT_SECRET=production_secret_key
SITE_URL=https://neon-x.com
STRIPE_SECRET_KEY=sk_live_xxx
```

## Support & Documentation
- API Documentation: `API_DOCUMENTATION.md`
- Database Schema: `config/database.sql`
- Frontend Integration: See `js/app.js` for example API calls

## License
© 2024 NEON-X E-Commerce. All rights reserved.

## Next Steps
1. ✅ Set up database
2. ✅ Configure payment gateways
3. 🔄 Build admin dashboard
4. 🔄 Implement email notifications
5. 🔄 Deploy to production server
6. 🔄 Set up monitoring and logs

---

**Version**: 1.0
**Last Updated**: 2024
**Status**: Production Ready (with refinements)
