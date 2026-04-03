// NEON-X E-Commerce - Global JavaScript
class EcommerceApp {
    constructor() {
        this.state = {
            products: this.generateProducts(),
            cart: JSON.parse(localStorage.getItem('neonCart')) || [],
            wishlist: JSON.parse(localStorage.getItem('neonWishlist')) || [],
            currentTheme: localStorage.getItem('neonTheme') || 'dark',
            currentPage: this.getCurrentPage()
        };

        this.init();
    }

    init() {
        this.setupTheme();
        this.setupEventListeners();
        this.updateUI();
        this.initializeAnimations();
    }

    generateProducts() {
        const categories = ['Wearables', 'Audio', 'Gaming', 'Smart Home', 'Accessories', 'Laptops', 'Phones', 'Tablets'];
        const products = [];

        for (let i = 1; i <= 220; i++) {
            const category = categories[Math.floor(Math.random() * categories.length)];
            const basePrice = Math.floor(Math.random() * 1000) + 50;
            const discount = Math.random() > 0.7 ? Math.floor(Math.random() * 30) + 10 : 0;

            products.push({
                id: i,
                name: this.generateProductName(category),
                price: basePrice,
                originalPrice: discount > 0 ? basePrice + (basePrice * discount / 100) : null,
                discount: discount,
                category: category,
                rating: (Math.random() * 2 + 3).toFixed(1),
                reviews: Math.floor(Math.random() * 500) + 10,
                image: this.generateAIImage(category, i),
                description: this.generateDescription(category),
                inStock: Math.random() > 0.1,
                tags: this.generateTags(category),
                featured: Math.random() > 0.8
            });
        }

        return products;
    }

    generateProductName(category) {
        const prefixes = {
            'Wearables': ['Smart', 'Wireless', 'Fitness', 'Health', 'Sport'],
            'Audio': ['Wireless', 'Noise-Canceling', 'Studio', 'Gaming', 'Portable'],
            'Gaming': ['Pro', 'RGB', 'Mechanical', 'Wireless', 'Gaming'],
            'Smart Home': ['Smart', 'IoT', 'Connected', 'Voice', 'Automated'],
            'Accessories': ['Premium', 'Designer', 'Protective', 'Stylish', 'Functional'],
            'Laptops': ['Ultra', 'Gaming', 'Business', 'Creative', 'Portable'],
            'Phones': ['Flagship', 'Compact', 'Rugged', 'Camera', 'Performance'],
            'Tablets': ['Professional', 'Entertainment', 'Creative', 'Portable', 'Business']
        };

        const suffixes = {
            'Wearables': ['Watch', 'Band', 'Tracker', 'Glasses', 'Ring'],
            'Audio': ['Headphones', 'Earbuds', 'Speakers', 'Microphone', 'Soundbar'],
            'Gaming': ['Mouse', 'Keyboard', 'Headset', 'Controller', 'Monitor'],
            'Smart Home': ['Hub', 'Camera', 'Lock', 'Thermostat', 'Light'],
            'Accessories': ['Case', 'Stand', 'Cable', 'Charger', 'Mount'],
            'Laptops': ['Laptop', 'Notebook', 'Ultrabook', 'Chromebook', 'MacBook'],
            'Phones': ['Phone', 'Smartphone', 'Mobile', 'Device', 'Handset'],
            'Tablets': ['Tablet', 'iPad', 'Surface', 'Device', 'Pro']
        };

        const prefix = prefixes[category][Math.floor(Math.random() * prefixes[category].length)];
        const suffix = suffixes[category][Math.floor(Math.random() * suffixes[category].length)];

        return `${prefix} ${suffix}`;
    }

    generateDescription(category) {
        const descriptions = {
            'Wearables': 'Advanced wearable technology with health monitoring, fitness tracking, and seamless connectivity.',
            'Audio': 'Premium audio experience with crystal-clear sound, advanced noise cancellation, and wireless freedom.',
            'Gaming': 'Professional gaming gear designed for competitive play with precision controls and immersive features.',
            'Smart Home': 'Intelligent home automation solutions for security, convenience, and energy efficiency.',
            'Accessories': 'High-quality accessories crafted to complement and protect your devices.',
            'Laptops': 'Powerful computing solutions for work, creativity, and entertainment on the go.',
            'Phones': 'Cutting-edge mobile technology with advanced cameras, performance, and connectivity.',
            'Tablets': 'Versatile tablet devices perfect for productivity, creativity, and entertainment.'
        };

        return descriptions[category];
    }

    generateTags(category) {
        const tagSets = {
            'Wearables': ['fitness', 'health', 'smart', 'wireless', 'tracking'],
            'Audio': ['music', 'wireless', 'bluetooth', 'noise-cancelling', 'premium'],
            'Gaming': ['gaming', 'rgb', 'mechanical', 'wireless', 'pro'],
            'Smart Home': ['smart', 'iot', 'automation', 'security', 'convenience'],
            'Accessories': ['protection', 'style', 'functionality', 'compatibility', 'design'],
            'Laptops': ['performance', 'portable', 'creative', 'business', 'gaming'],
            'Phones': ['camera', 'performance', 'battery', 'display', 'connectivity'],
            'Tablets': ['productivity', 'entertainment', 'creative', 'portable', 'versatile']
        };

        return tagSets[category];
    }

    generateAIImage(category, index) {
        const imageSets = {
            'Wearables': [
                'https://images.unsplash.com/photo-1551816230-ef5deaed4a26?auto=format&fit=crop&w=500&h=500', // Smartwatch
                'https://images.unsplash.com/photo-1575311373937-040b8e1fd5b6?auto=format&fit=crop&w=500&h=500', // Fitness tracker
                'https://images.unsplash.com/photo-1599658880436-c61792e70672?auto=format&fit=crop&w=500&h=500', // Wireless earbuds
                'https://images.unsplash.com/photo-1544117519-31a4b719223d?auto=format&fit=crop&w=500&h=500', // Smart ring
                'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?auto=format&fit=crop&w=500&h=500', // Headphones
                'https://images.unsplash.com/photo-1557438159-51eec7a6c9f8?auto=format&fit=crop&w=500&h=500', // VR headset
                'https://images.unsplash.com/photo-1583394838336-acd977736f90?auto=format&fit=crop&w=500&h=500', // Smart glasses
                'https://images.unsplash.com/photo-1572569511254-d8f925fe2cbb?auto=format&fit=crop&w=500&h=500'  // Fitness band
            ],
            'Audio': [
                'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?auto=format&fit=crop&w=500&h=500', // Wireless headphones
                'https://images.unsplash.com/photo-1590658268037-6bf12165a8df?auto=format&fit=crop&w=500&h=500', // Studio headphones
                'https://images.unsplash.com/photo-1606220945770-b5b6c2c9bf1d?auto=format&fit=crop&w=500&h=500', // Earbuds
                'https://images.unsplash.com/photo-1545454675-3531b543be5d?auto=format&fit=crop&w=500&h=500', // Soundbar
                'https://images.unsplash.com/photo-1608043152269-423dbba4e7e1?auto=format&fit=crop&w=500&h=500', // Bluetooth speaker
                'https://images.unsplash.com/photo-1589492477829-5e65395b66cc?auto=format&fit=crop&w=500&h=500', // Microphone
                'https://images.unsplash.com/photo-1493225457124-a3eb161ffa5f?auto=format&fit=crop&w=500&h=500', // Home audio system
                'https://images.unsplash.com/photo-1516280440614-37939bbacd81?auto=format&fit=crop&w=500&h=500'  // Portable speaker
            ],
            'Gaming': [
                'https://images.unsplash.com/photo-1542751371-adc38448a05e?auto=format&fit=crop&w=500&h=500', // Gaming mouse
                'https://images.unsplash.com/photo-1587829741301-dc798b83add3?auto=format&fit=crop&w=500&h=500', // Mechanical keyboard
                'https://images.unsplash.com/photo-1591488320449-011701bb6704?auto=format&fit=crop&w=500&h=500', // Gaming headset
                'https://images.unsplash.com/photo-1591488320449-011701bb6704?auto=format&fit=crop&w=500&h=500', // Gaming monitor
                'https://images.unsplash.com/photo-1542751371-adc38448a05e?auto=format&fit=crop&w=500&h=500', // Controller
                'https://images.unsplash.com/photo-1591488320449-011701bb6704?auto=format&fit=crop&w=500&h=500', // Gaming chair
                'https://images.unsplash.com/photo-1591488320449-011701bb6704?auto=format&fit=crop&w=500&h=500', // RGB peripherals
                'https://images.unsplash.com/photo-1542751371-adc38448a05e?auto=format&fit=crop&w=500&h=500'  // Gaming setup
            ],
            'Smart Home': [
                'https://images.unsplash.com/photo-1558618666-fcd25c85cd64?auto=format&fit=crop&w=500&h=500', // Smart hub
                'https://images.unsplash.com/photo-1557804506-669a67965ba0?auto=format&fit=crop&w=500&h=500', // Security camera
                'https://images.unsplash.com/photo-1596522681674-313ac9c9402d?auto=format&fit=crop&w=500&h=500', // Smart lock
                'https://images.unsplash.com/photo-1594736797933-d0401ba2fe65?auto=format&fit=crop&w=500&h=500', // Thermostat
                'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?auto=format&fit=crop&w=500&h=500', // Smart bulb
                'https://images.unsplash.com/photo-1558618047-3c8c76ca7d13?auto=format&fit=crop&w=500&h=500', // Voice assistant
                'https://images.unsplash.com/photo-1586201375761-83865001e31c?auto=format&fit=crop&w=500&h=500', // Smart sensor
                'https://images.unsplash.com/photo-1558618666-fcd25c85cd64?auto=format&fit=crop&w=500&h=500'  // Home automation
            ],
            'Accessories': [
                'https://images.unsplash.com/photo-1609594040430-1ff21121ed38?auto=format&fit=crop&w=500&h=500', // Phone case
                'https://images.unsplash.com/photo-1558618047-3c8c76ca7d13?auto=format&fit=crop&w=500&h=500', // Cable
                'https://images.unsplash.com/photo-1583394838336-acd977736f90?auto=format&fit=crop&w=500&h=500', // Stand
                'https://images.unsplash.com/photo-1609594040430-1ff21121ed38?auto=format&fit=crop&w=500&h=500', // Protective case
                'https://images.unsplash.com/photo-1558618047-3c8c76ca7d13?auto=format&fit=crop&w=500&h=500', // Charger
                'https://images.unsplash.com/photo-1583394838336-acd977736f90?auto=format&fit=crop&w=500&h=500', // Mount
                'https://images.unsplash.com/photo-1609594040430-1ff21121ed38?auto=format&fit=crop&w=500&h=500', // Screen protector
                'https://images.unsplash.com/photo-1558618047-3c8c76ca7d13?auto=format&fit=crop&w=500&h=500'  // Adapter
            ],
            'Laptops': [
                'https://images.unsplash.com/photo-1496181133206-80ce9b88a853?auto=format&fit=crop&w=500&h=500', // MacBook
                'https://images.unsplash.com/photo-1588872657578-7efd1f1555ed?auto=format&fit=crop&w=500&h=500', // Gaming laptop
                'https://images.unsplash.com/photo-1541807084-5c52b6b3adef?auto=format&fit=crop&w=500&h=500', // Business laptop
                'https://images.unsplash.com/photo-1587614295999-6c1f4c3f6628?auto=format&fit=crop&w=500&h=500', // Ultrabook
                'https://images.unsplash.com/photo-1496181133206-80ce9b88a853?auto=format&fit=crop&w=500&h=500', // Creative laptop
                'https://images.unsplash.com/photo-1588872657578-7efd1f1555ed?auto=format&fit=crop&w=500&h=500', // High-performance laptop
                'https://images.unsplash.com/photo-1541807084-5c52b6b3adef?auto=format&fit=crop&w=500&h=500', // Portable laptop
                'https://images.unsplash.com/photo-1587614295999-6c1f4c3f6628?auto=format&fit=crop&w=500&h=500'  // 2-in-1 laptop
            ],
            'Phones': [
                'https://images.unsplash.com/photo-1592899677977-9c10ca588bbd?auto=format&fit=crop&w=500&h=500', // Smartphone
                'https://images.unsplash.com/photo-1565849904461-04a58ad377e0?auto=format&fit=crop&w=500&h=500', // Flagship phone
                'https://images.unsplash.com/photo-1605236453806-6ff36851218e?auto=format&fit=crop&w=500&h=500', // Compact phone
                'https://images.unsplash.com/photo-1589492477829-5e65395b66cc?auto=format&fit=crop&w=500&h=500', // Rugged phone
                'https://images.unsplash.com/photo-1592899677977-9c10ca588bbd?auto=format&fit=crop&w=500&h=500', // Camera phone
                'https://images.unsplash.com/photo-1565849904461-04a58ad377e0?auto=format&fit=crop&w=500&h=500', // Performance phone
                'https://images.unsplash.com/photo-1605236453806-6ff36851218e?auto=format&fit=crop&w=500&h=500', // Battery phone
                'https://images.unsplash.com/photo-1589492477829-5e65395b66cc?auto=format&fit=crop&w=500&h=500'  // Display phone
            ],
            'Tablets': [
                'https://images.unsplash.com/photo-1544244015-0df4b3ffc6b0?auto=format&fit=crop&w=500&h=500', // iPad
                'https://images.unsplash.com/photo-1585790050230-5dd28404ccb9?auto=format&fit=crop&w=500&h=500', // Android tablet
                'https://images.unsplash.com/photo-1544244015-0df4b3ffc6b0?auto=format&fit=crop&w=500&h=500', // Professional tablet
                'https://images.unsplash.com/photo-1585790050230-5dd28404ccb9?auto=format&fit=crop&w=500&h=500', // Entertainment tablet
                'https://images.unsplash.com/photo-1544244015-0df4b3ffc6b0?auto=format&fit=crop&w=500&h=500', // Creative tablet
                'https://images.unsplash.com/photo-1585790050230-5dd28404ccb9?auto=format&fit=crop&w=500&h=500', // Portable tablet
                'https://images.unsplash.com/photo-1544244015-0df4b3ffc6b0?auto=format&fit=crop&w=500&h=500', // Business tablet
                'https://images.unsplash.com/photo-1585790050230-5dd28404ccb9?auto=format&fit=crop&w=500&h=500'  // Versatile tablet
            ]
        };

        const categoryImages = imageSets[category] || imageSets['Wearables'];
        return categoryImages[index % categoryImages.length];
    }

    setupTheme() {
        document.body.setAttribute('data-theme', this.state.currentTheme);
        this.updateThemeIcon();
    }

    setupEventListeners() {
        // Theme toggle
        const themeBtn = document.getElementById('theme-toggle');
        if (themeBtn) {
            themeBtn.addEventListener('click', () => this.toggleTheme());
        }

        // Cart toggle
        const cartBtn = document.getElementById('cart-toggle');
        if (cartBtn) {
            cartBtn.addEventListener('click', () => this.toggleCart());
        }

        // Cart overlay click
        const cartOverlay = document.getElementById('cart-overlay');
        if (cartOverlay) {
            cartOverlay.addEventListener('click', () => this.toggleCart());
        }

        // Search functionality
        const searchInput = document.getElementById('search-input');
        if (searchInput) {
            searchInput.addEventListener('input', (e) => this.searchProducts(e.target.value));
        }

        // Navigation
        document.querySelectorAll('.nav-link').forEach(link => {
            link.addEventListener('click', (e) => {
                e.preventDefault();
                const page = link.getAttribute('href').replace('.html', '');
                this.navigateTo(page);
            });
        });
    }

    toggleTheme() {
        this.state.currentTheme = this.state.currentTheme === 'dark' ? 'light' : 'dark';
        document.body.setAttribute('data-theme', this.state.currentTheme);
        localStorage.setItem('neonTheme', this.state.currentTheme);
        this.updateThemeIcon();
    }

    updateThemeIcon() {
        const themeIcon = document.getElementById('theme-icon');
        if (themeIcon) {
            themeIcon.className = this.state.currentTheme === 'dark' ? 'ph ph-moon' : 'ph ph-sun';
        }
    }

    toggleCart() {
        const overlay = document.getElementById('cart-overlay');
        const panel = document.getElementById('cart-panel');

        if (overlay && panel) {
            overlay.classList.toggle('active');
            panel.classList.toggle('active');
        }
    }

    addToCart(productId) {
        const product = this.state.products.find(p => p.id === productId);
        if (product) {
            const existingItem = this.state.cart.find(item => item.id === productId);
            if (existingItem) {
                existingItem.quantity += 1;
            } else {
                this.state.cart.push({ ...product, quantity: 1 });
            }
            this.saveCart();
            this.updateUI();
            this.showNotification(`${product.name} added to cart!`);
        }
    }

    removeFromCart(productId) {
        this.state.cart = this.state.cart.filter(item => item.id !== productId);
        this.saveCart();
        this.updateUI();
    }

    addToWishlist(productId) {
        const product = this.state.products.find(p => p.id === productId);
        if (product && !this.state.wishlist.find(item => item.id === productId)) {
            this.state.wishlist.push(product);
            localStorage.setItem('neonWishlist', JSON.stringify(this.state.wishlist));
            this.showNotification(`${product.name} added to wishlist!`);
        }
    }

    saveCart() {
        localStorage.setItem('neonCart', JSON.stringify(this.state.cart));
    }

    updateUI() {
        this.updateCartCount();
        this.updateCartDisplay();
        this.updateWishlistCount();
    }

    updateCartCount() {
        const cartCount = document.getElementById('cart-count');
        if (cartCount) {
            const totalItems = this.state.cart.reduce((sum, item) => sum + item.quantity, 0);
            cartCount.textContent = totalItems;
            cartCount.style.display = totalItems > 0 ? 'block' : 'none';
        }
    }

    updateCartDisplay() {
        const cartList = document.getElementById('cart-list');
        const cartTotal = document.getElementById('cart-total');

        if (cartList) {
            if (this.state.cart.length === 0) {
                cartList.innerHTML = '<p style="opacity: 0.5; text-align: center; padding: 40px;">Your cart is empty</p>';
            } else {
                cartList.innerHTML = this.state.cart.map(item => `
                    <div class="cart-item">
                        <div class="cart-item-image">
                            <img src="${item.image}" alt="${item.name}">
                        </div>
                        <div class="cart-item-info">
                            <div class="cart-item-name">${item.name}</div>
                            <div class="cart-item-price">$${item.price} × ${item.quantity}</div>
                        </div>
                        <i class="ph ph-trash cart-item-remove" onclick="app.removeFromCart(${item.id})"></i>
                    </div>
                `).join('');
            }
        }

        if (cartTotal) {
            const total = this.state.cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
            cartTotal.textContent = `$${total.toFixed(2)}`;
        }
    }

    updateWishlistCount() {
        const wishlistCount = document.getElementById('wishlist-count');
        if (wishlistCount) {
            wishlistCount.textContent = this.state.wishlist.length;
            wishlistCount.style.display = this.state.wishlist.length > 0 ? 'block' : 'none';
        }
    }

    searchProducts(query) {
        const filtered = this.state.products.filter(product =>
            product.name.toLowerCase().includes(query.toLowerCase()) ||
            product.category.toLowerCase().includes(query.toLowerCase()) ||
            product.tags.some(tag => tag.toLowerCase().includes(query.toLowerCase()))
        );

        if (this.state.currentPage === 'products') {
            this.renderProductGrid(filtered);
        }
    }

    filterByCategory(category) {
        let filtered;
        if (category === 'all') {
            filtered = this.state.products;
        } else {
            filtered = this.state.products.filter(product => product.category === category);
        }

        document.querySelectorAll('.filter-chip').forEach(chip => {
            chip.classList.remove('active');
        });
        event.target.classList.add('active');

        this.renderProductGrid(filtered);
    }

    renderProductGrid(products) {
        const grid = document.getElementById('product-grid');
        if (grid) {
            grid.innerHTML = products.map(product => `
                <div class="product-card animate-item" onclick="app.viewProduct(${product.id})">
                    <div class="product-image">
                        <img src="${product.image}" alt="${product.name}">
                        ${product.discount > 0 ? `<div class="discount-badge">-${product.discount}%</div>` : ''}
                        <div class="quick-actions">
                            <button class="action-btn" onclick="event.stopPropagation(); app.addToCart(${product.id})">
                                <i class="ph ph-shopping-cart"></i>
                            </button>
                            <button class="action-btn" onclick="event.stopPropagation(); app.addToWishlist(${product.id})">
                                <i class="ph ph-heart"></i>
                            </button>
                        </div>
                    </div>
                    <div class="product-info">
                        <div class="product-category">${product.category}</div>
                        <div class="product-name">${product.name}</div>
                        <div class="product-rating">
                            ${'★'.repeat(Math.floor(product.rating))}${'☆'.repeat(5 - Math.floor(product.rating))}
                            <span>(${product.reviews})</span>
                        </div>
                        <div class="product-price">
                            $${product.price}
                            ${product.originalPrice ? `<span class="original-price">$${product.originalPrice.toFixed(2)}</span>` : ''}
                        </div>
                    </div>
                </div>
            `).join('');
        }
    }

    viewProduct(productId) {
        // Navigate to product detail page (to be implemented)
        console.log('View product:', productId);
    }

    showNotification(message) {
        // Create notification element
        const notification = document.createElement('div');
        notification.className = 'notification';
        notification.innerHTML = `
            <div class="notification-content">
                <i class="ph ph-check-circle"></i>
                <span>${message}</span>
            </div>
        `;

        // Add styles
        notification.style.cssText = `
            position: fixed;
            top: 100px;
            right: 20px;
            background: var(--accent);
            color: black;
            padding: 15px 20px;
            border-radius: 10px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            z-index: 3000;
            transform: translateX(400px);
            transition: transform 0.4s ease;
            font-weight: 600;
        `;

        document.body.appendChild(notification);

        // Animate in
        setTimeout(() => {
            notification.style.transform = 'translateX(0)';
        }, 100);

        // Animate out
        setTimeout(() => {
            notification.style.transform = 'translateX(400px)';
            setTimeout(() => {
                document.body.removeChild(notification);
            }, 400);
        }, 3000);
    }

    getCurrentPage() {
        const path = window.location.pathname;
        const page = path.split('/').pop().replace('.html', '') || 'index';
        return page;
    }

    navigateTo(page) {
        window.location.href = `${page}.html`;
    }

    initializeAnimations() {
        // GSAP animations for page load
        if (typeof gsap !== 'undefined') {
            gsap.from('.hero-content', {
                y: 50,
                opacity: 0,
                duration: 1,
                ease: 'power3.out'
            });

            gsap.from('.product-card', {
                y: 30,
                opacity: 0,
                duration: 0.8,
                stagger: 0.1,
                ease: 'power2.out',
                delay: 0.3
            });
        }
    }
}

// Initialize the app when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    window.app = new EcommerceApp();
});