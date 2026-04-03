# Frontend to Backend Integration Guide

## Overview
This guide shows how to integrate the NEON-X frontend with the backend API.

## API Base Configuration

### Setup in JavaScript
Add to your `app.js` or create a new `api-client.js`:

```javascript
// API Configuration
const API_BASE_URL = 'http://localhost:8000/api';
const JWT_TOKEN_KEY = 'jwt_token';

// API Client Helper
class ApiClient {
    static async request(endpoint, options = {}) {
        const url = `${API_BASE_URL}${endpoint}`;
        const headers = {
            'Content-Type': 'application/json',
            ...options.headers
        };

        // Add JWT token if available
        const token = localStorage.getItem(JWT_TOKEN_KEY);
        if (token) {
            headers['Authorization'] = `Bearer ${token}`;
        }

        try {
            const response = await fetch(url, {
                ...options,
                headers
            });

            const data = await response.json();

            if (!response.ok) {
                throw new Error(data.message || 'API request failed');
            }

            return data;
        } catch (error) {
            console.error('API Error:', error);
            throw error;
        }
    }

    static get(endpoint, params = {}) {
        const query = new URLSearchParams(params).toString();
        return this.request(
            `${endpoint}${query ? '?' + query : ''}`,
            { method: 'GET' }
        );
    }

    static post(endpoint, data = {}) {
        return this.request(endpoint, {
            method: 'POST',
            body: JSON.stringify(data)
        });
    }

    static put(endpoint, data = {}) {
        return this.request(endpoint, {
            method: 'PUT',
            body: JSON.stringify(data)
        });
    }

    static delete(endpoint) {
        return this.request(endpoint, { method: 'DELETE' });
    }
}
```

## Authentication Flow

### User Registration
```javascript
async function registerUser() {
    try {
        const response = await ApiClient.post('/auth.php/register', {
            email: 'user@example.com',
            password: 'password123',
            first_name: 'John',
            last_name: 'Doe',
            phone: '9800000000'
        });

        // Save token
        localStorage.setItem(JWT_TOKEN_KEY, response.token);
        
        // Redirect to dashboard
        window.location.href = '/dashboard.html';
    } catch (error) {
        alert('Registration failed: ' + error.message);
    }
}
```

### User Login
```javascript
async function loginUser() {
    try {
        const response = await ApiClient.post('/auth.php/login', {
            email: 'user@example.com',
            password: 'password123'
        });

        // Save token
        localStorage.setItem(JWT_TOKEN_KEY, response.token);
        
        // Redirect to dashboard
        window.location.href = '/dashboard.html';
    } catch (error) {
        alert('Login failed: ' + error.message);
    }
}
```

### Get Current User
```javascript
async function getCurrentUser() {
    try {
        const response = await ApiClient.get('/auth.php/me');
        console.log('Current user:', response.user);
        return response.user;
    } catch (error) {
        // User not logged in
        localStorage.removeItem(JWT_TOKEN_KEY);
        window.location.href = '/login.html';
    }
}
```

### Logout
```javascript
function logout() {
    localStorage.removeItem(JWT_TOKEN_KEY);
    window.location.href = '/index.html';
}
```

## Product Management

### Get All Products
```javascript
async function getProducts(filters = {}) {
    try {
        const response = await ApiClient.get('/products.php', {
            category_id: filters.category_id,
            search: filters.search,
            min_price: filters.min_price,
            max_price: filters.max_price,
            sort_by: filters.sort_by || 'created_at',
            sort_order: filters.sort_order || 'DESC',
            page: filters.page || 1,
            limit: filters.limit || 12
        });

        displayProducts(response.products);
        return response;
    } catch (error) {
        console.error('Failed to fetch products:', error);
    }
}
```

### Get Single Product
```javascript
async function getProduct(productId) {
    try {
        const response = await ApiClient.get(`/products.php/${productId}`, {
            include_reviews: 1,
            include_related: 1
        });

        displayProductDetails(response.product);
        return response.product;
    } catch (error) {
        console.error('Failed to fetch product:', error);
    }
}
```

### Display Products
```javascript
function displayProducts(products) {
    const container = document.getElementById('products-container');
    
    container.innerHTML = products.map(product => `
        <div class="product-card">
            <img src="${product.image_url}" alt="${product.name}">
            <h3>${product.name}</h3>
            <p class="price">$${product.price.toFixed(2)}</p>
            <button onclick="addToCart(${product.id})">Add to Cart</button>
        </div>
    `).join('');
}

function displayProductDetails(product) {
    const html = `
        <div class="product-detail">
            <img src="${product.image_url}" alt="${product.name}">
            <h1>${product.name}</h1>
            <p class="price">$${product.price.toFixed(2)}</p>
            <p class="description">${product.description}</p>
            
            <div class="reviews">
                <h3>Reviews</h3>
                ${product.reviews.map(review => `
                    <div class="review">
                        <strong>${review.title}</strong>
                        <p>${'⭐'.repeat(review.rating)}</p>
                        <p>${review.comment}</p>
                    </div>
                `).join('')}
            </div>
            
            <div class="related">
                <h3>Related Products</h3>
                ${product.related.map(rel => `
                    <div class="product-card">
                        <h4>${rel.name}</h4>
                        <button onclick="viewProduct(${rel.id})">View</button>
                    </div>
                `).join('')}
            </div>
            
            <button onclick="addToCart(${product.id})">Add to Cart</button>
        </div>
    `;
    
    document.getElementById('product-container').innerHTML = html;
}
```

## Shopping Cart

### Add to Cart
```javascript
async function addToCart(productId, quantity = 1, selectedOptions = {}) {
    try {
        const response = await ApiClient.post('/cart.php/add', {
            product_id: productId,
            quantity: quantity,
            selected_options: selectedOptions
        });

        alert('Product added to cart!');
        updateCartCount(response.cart_count);
    } catch (error) {
        alert('Failed to add to cart: ' + error.message);
    }
}
```

### Get Cart
```javascript
async function getCart() {
    try {
        const response = await ApiClient.get('/cart.php');
        displayCart(response.items, response.summary);
        return response;
    } catch (error) {
        console.error('Failed to fetch cart:', error);
    }
}

function displayCart(items, summary) {
    const cartHTML = `
        <div class="cart-container">
            <h2>Shopping Cart</h2>
            
            <div class="cart-items">
                ${items.map(item => `
                    <div class="cart-item">
                        <img src="${item.image_url}" alt="${item.name}">
                        <div>
                            <h4>${item.name}</h4>
                            <p>$${item.price.toFixed(2)} x ${item.quantity}</p>
                        </div>
                        <div class="quantity-control">
                            <button onclick="updateCartQuantity(${item.id}, ${item.quantity - 1})">-</button>
                            <span>${item.quantity}</span>
                            <button onclick="updateCartQuantity(${item.id}, ${item.quantity + 1})">+</button>
                        </div>
                        <button onclick="removeFromCart(${item.id})">Remove</button>
                    </div>
                `).join('')}
            </div>
            
            <div class="cart-summary">
                <p>Subtotal: $${summary.subtotal.toFixed(2)}</p>
                <p>Tax: $${summary.tax.toFixed(2)}</p>
                <p>Shipping: $${summary.shipping.toFixed(2)}</p>
                <hr>
                <h3>Total: $${summary.total.toFixed(2)}</h3>
                <button onclick="proceedToCheckout()">Checkout</button>
            </div>
        </div>
    `;
    
    document.getElementById('cart-container').innerHTML = cartHTML;
}
```

### Update Cart Quantity
```javascript
async function updateCartQuantity(cartItemId, newQuantity) {
    try {
        const response = await ApiClient.put(`/cart.php/${cartItemId}/quantity`, {
            quantity: newQuantity
        });

        // Refresh cart
        getCart();
    } catch (error) {
        alert('Failed to update quantity: ' + error.message);
    }
}
```

### Remove from Cart
```javascript
async function removeFromCart(cartItemId) {
    try {
        await ApiClient.delete(`/cart.php/${cartItemId}`);
        getCart();
    } catch (error) {
        alert('Failed to remove item: ' + error.message);
    }
}
```

### Apply Coupon
```javascript
async function applyCoupon(couponCode) {
    try {
        const response = await ApiClient.post('/cart.php/validate-coupon', {
            coupon_code: couponCode
        });

        alert('Coupon applied: Save $' + response.discount_value);
        getCart(); // Refresh to see updated total
    } catch (error) {
        alert('Invalid coupon: ' + error.message);
    }
}
```

## Checkout & Orders

### Create Order
```javascript
async function createOrder() {
    try {
        // Get shipping address from form
        const shippingAddress = {
            first_name: document.getElementById('first_name').value,
            last_name: document.getElementById('last_name').value,
            street: document.getElementById('street').value,
            city: document.getElementById('city').value,
            state: document.getElementById('state').value,
            zip: document.getElementById('zip').value,
            country: document.getElementById('country').value,
            phone: document.getElementById('phone').value
        };

        const response = await ApiClient.post('/orders.php/create', {
            shipping_address: shippingAddress,
            billing_address: shippingAddress,
            shipping_method: 'standard',
            payment_method: 'stripe',
            coupon_code: document.getElementById('coupon').value
        });

        // Save order ID for payment processing
        sessionStorage.setItem('order_id', response.order_id);
        
        // Proceed to payment
        initiatePayment(response.order_id);
    } catch (error) {
        alert('Failed to create order: ' + error.message);
    }
}
```

### Get User Orders
```javascript
async function getUserOrders() {
    try {
        const response = await ApiClient.get('/orders.php', {
            page: 1,
            limit: 10
        });

        displayOrders(response.orders);
    } catch (error) {
        console.error('Failed to fetch orders:', error);
    }
}

function displayOrders(orders) {
    const html = orders.map(order => `
        <div class="order-card">
            <h4>Order #${order.order_number}</h4>
            <p>Total: $${order.total_amount.toFixed(2)}</p>
            <p>Status: <span class="status">${order.status}</span></p>
            <button onclick="viewOrder(${order.id})">View Details</button>
        </div>
    `).join('');
    
    document.getElementById('orders-container').innerHTML = html;
}
```

## Payment Processing

### Stripe Payment
```javascript
async function initiateStripePayment(orderId) {
    try {
        const response = await ApiClient.post('/payment.php/stripe', {
            order_id: orderId
        });

        // Redirect to Stripe checkout
        window.location.href = response.checkout_url;
    } catch (error) {
        alert('Payment initiation failed: ' + error.message);
    }
}
```

### eSewa Payment
```javascript
async function initiateESewaPayment(orderId) {
    try {
        const response = await ApiClient.post('/payment.php/esewa', {
            order_id: orderId,
            return_url: window.location.origin + '/payment-success.html'
        });

        // Redirect to eSewa
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = response.redirect_url;
        
        Object.keys(response.payment_data).forEach(key => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = key;
            input.value = response.payment_data[key];
            form.appendChild(input);
        });
        
        document.body.appendChild(form);
        form.submit();
    } catch (error) {
        alert('Payment initiation failed: ' + error.message);
    }
}
```

### Khalti Payment
```javascript
async function initiateKhaltiPayment(orderId) {
    try {
        const response = await ApiClient.post('/payment.php/khalti', {
            order_id: orderId
        });

        // Initialize Khalti widget
        // Requires: <script src="https://khalti.com/static/khalti-checkout.js"></script>
        
        const checkout = new KhaltiCheckout({
            publicKey: response.public_key,
            productIdentity: orderId.toString(),
            productName: 'NEON-X Order',
            productUrl: window.location.href,
            paymentPreference: ['KHALTI', 'EBANKING', 'MOBILE_BANKING', 'CONNECT_IPS'],
            eventHandler: {
                onSuccess(payload) {
                    verifyKhaltiPayment(response.payment_data.transaction_uuid, payload.token);
                },
                onError(error) {
                    console.log(error);
                },
                onClose() {
                    console.log('window closed');
                }
            }
        });
        
        checkout.show();
    } catch (error) {
        alert('Payment initiation failed: ' + error.message);
    }
}

async function verifyKhaltiPayment(transactionId, token) {
    try {
        const response = await ApiClient.post('/payment.php/verify/khalti', {
            transaction_id: transactionId,
            token: token
        });

        alert('Payment successful!');
        window.location.href = '/payment-success.html';
    } catch (error) {
        alert('Payment verification failed: ' + error.message);
    }
}
```

## User Profile

### Get User Profile
```javascript
async function getUserProfile() {
    try {
        const response = await ApiClient.get('/user.php');
        displayUserProfile(response.profile);
    } catch (error) {
        console.error('Failed to fetch profile:', error);
    }
}

function displayUserProfile(profile) {
    const html = `
        <div class="user-profile">
            <h2>${profile.first_name} ${profile.last_name}</h2>
            <p>Email: ${profile.email}</p>
            <p>Phone: ${profile.phone}</p>
            <p>Total Orders: ${profile.total_orders}</p>
            <p>Total Spent: $${profile.total_spent.toFixed(2)}</p>
            <p>Wishlist Items: ${profile.wishlist_count}</p>
            
            <button onclick="editProfile()">Edit Profile</button>
            <button onclick="manageAddresses()">Manage Addresses</button>
            <button onclick="viewWishlist()">View Wishlist</button>
        </div>
    `;
    
    document.getElementById('profile-container').innerHTML = html;
}
```

### Update Profile
```javascript
async function updateProfile(profileData) {
    try {
        const response = await ApiClient.put('/user.php/profile', {
            first_name: profileData.firstName,
            last_name: profileData.lastName,
            phone: profileData.phone,
            bio: profileData.bio
        });

        alert('Profile updated successfully!');
        getUserProfile();
    } catch (error) {
        alert('Failed to update profile: ' + error.message);
    }
}
```

### Wishlist Management
```javascript
async function addToWishlist(productId) {
    try {
        await ApiClient.post(`/user.php/wishlist/add/${productId}`);
        alert('Added to wishlist!');
        updateWishlistCount();
    } catch (error) {
        alert('Failed to add to wishlist: ' + error.message);
    }
}

async function removeFromWishlist(productId) {
    try {
        await ApiClient.delete(`/user.php/wishlist/${productId}`);
        getWishlist(); // Refresh wishlist display
    } catch (error) {
        alert('Failed to remove from wishlist: ' + error.message);
    }
}

async function getWishlist() {
    try {
        const response = await ApiClient.get('/user.php/wishlist');
        displayWishlist(response.wishlist);
    } catch (error) {
        console.error('Failed to fetch wishlist:', error);
    }
}
```

## Error Handling

### Global Error Handler
```javascript
function handleApiError(error, operation = 'Operation') {
    console.error(`${operation} failed:`, error);
    
    if (error.message.includes('Unauthorized')) {
        // Redirect to login
        window.location.href = '/login.html';
    } else if (error.message.includes('Forbidden')) {
        alert('You do not have permission to perform this action');
    } else {
        alert(`${operation} failed: ${error.message}`);
    }
}
```

## Complete Checkout Flow Example

```javascript
async function completeCheckout() {
    try {
        // Step 1: Create order
        const orderResponse = await createOrder();
        const orderId = orderResponse.order_id;
        
        // Step 2: Select payment method
        const paymentMethod = document.getElementById('payment-method').value;
        
        // Step 3: Initialize payment
        if (paymentMethod === 'stripe') {
            await initiateStripePayment(orderId);
        } else if (paymentMethod === 'esewa') {
            await initiateESewaPayment(orderId);
        } else if (paymentMethod === 'khalti') {
            await initiateKhaltiPayment(orderId);
        }
        
    } catch (error) {
        handleApiError(error, 'Checkout');
    }
}
```

## Integration Checklist

- [ ] Update API_BASE_URL to your backend URL
- [ ] Implement ApiClient class in JavaScript
- [ ] Add JWT token handling in localStorage
- [ ] Create login/register pages with API integration
- [ ] Implement product listing and details pages
- [ ] Integrate shopping cart functionality
- [ ] Set up checkout process
- [ ] Integrate payment gateways
- [ ] Create user profile pages
- [ ] Implement order history
- [ ] Add error handling for all API calls
- [ ] Test all endpoints with Postman
- [ ] Test complete checkout flow
- [ ] Deploy backend to production
- [ ] Update API base URL to production server

## Testing Checklist

- [ ] Register new user
- [ ] Login with credentials
- [ ] Browse products and filters
- [ ] Add/remove items from cart
- [ ] Update cart quantities
- [ ] Apply coupon codes
- [ ] Complete order creation
- [ ] Test Stripe payment (test mode)
- [ ] Test eSewa payment (sandbox)
- [ ] Test Khalti payment (test mode)
- [ ] View order history
- [ ] Update user profile
- [ ] Manage addresses
- [ ] Manage wishlist
- [ ] Leave product reviews
- [ ] Logout and login again

---

This integration guide provides all the necessary code examples to connect the NEON-X frontend with the backend API. Adapt the code to your specific HTML structure and design patterns.
