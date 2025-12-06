document.addEventListener('DOMContentLoaded', () => {
    // Modal Logic with Persistence
    const welcomeModal = document.getElementById('welcome-modal');
    const categoryModal = document.getElementById('category-modal');
    const hasSeenWelcome = localStorage.getItem('welcome_seen');

    if (!hasSeenWelcome && welcomeModal) {
        welcomeModal.classList.add('active');
    }

    const startBtn = document.getElementById('start-btn'); // Start Shopping
    if (startBtn) {
        startBtn.addEventListener('click', () => {
            if(welcomeModal) welcomeModal.classList.remove('active');
            if(categoryModal) categoryModal.classList.add('active');
            localStorage.setItem('welcome_seen', 'true');
        });
    }

    // "Just Browsing" link logic
    const browseLink = document.querySelector('#welcome-modal p[onclick]');
    if (browseLink) {
        browseLink.onclick = () => {
            welcomeModal.classList.remove('active');
            localStorage.setItem('welcome_seen', 'true');
        };
    }

    // Header Profile Link Logic
    const profileIcon = document.querySelector('.profile-icon');
    const currentUser = JSON.parse(localStorage.getItem('petshop_current_user'));
    if (profileIcon) {
        if (currentUser) {
            profileIcon.href = 'profile.html';
        } else {
            profileIcon.href = 'login.html';
        }
    }

    // Close buttons generic logic
    document.querySelectorAll('.close-modal-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            localStorage.setItem('welcome_seen', 'true');
        });
    });

    // Simulated Loading
    setTimeout(() => {
        document.body.classList.add('loaded');
    }, 300);

    // Chat functionality
    const chatBtn = document.getElementById('chat-box-btn');
    const chatWindow = document.getElementById('chat-window');
    const closeChat = document.getElementById('close-chat');
    const sendChat = document.getElementById('send-chat');
    const chatInput = document.getElementById('chat-input');
    const chatMessages = document.getElementById('chat-messages');

    function toggleChat() {
        if (chatWindow.style.display === 'none' || !chatWindow.style.display) {
            chatWindow.style.display = 'flex';
        } else {
            chatWindow.style.display = 'none';
        }
    }

    function addMessage(text, isUser = false) {
        const msgDiv = document.createElement('div');
        msgDiv.style.padding = '0.5rem 1rem';
        msgDiv.style.maxWidth = '80%';
        msgDiv.style.marginBottom = '0.5rem';
        msgDiv.style.wordWrap = 'break-word';
        
        if (isUser) {
            msgDiv.style.alignSelf = 'flex-end';
            msgDiv.style.background = 'var(--primary-color)';
            msgDiv.style.color = 'white';
            msgDiv.style.borderRadius = '15px 15px 0 15px';
        } else {
            msgDiv.style.alignSelf = 'flex-start';
            msgDiv.style.background = 'rgba(255,255,255,0.7)';
            msgDiv.style.color = '#333';
            msgDiv.style.borderRadius = '15px 15px 15px 0';
        }
        
        msgDiv.innerText = text;
        chatMessages.appendChild(msgDiv);
        chatMessages.scrollTop = chatMessages.scrollHeight;
    }

    chatBtn.addEventListener('click', toggleChat);
    closeChat.addEventListener('click', toggleChat);

    function handleSend() {
        const text = chatInput.value.trim();
        if (text) {
            addMessage(text, true);
            chatInput.value = '';
            
            // Simulated Response
            setTimeout(() => {
                let response = "I'm a virtual assistant. How can I assist you with your pet needs?";
                if(text.toLowerCase().includes('cat')) response = "We have great cat food and toys! Check out the Cat category.";
                else if(text.toLowerCase().includes('dog')) response = "Dogs love our new chew toys! filtered by Dog category.";
                else if(text.toLowerCase().includes('vet')) response = "You can book a vet appointment on our Vet page.";
                addMessage(response, false);
            }, 1000);
        }
    }

    sendChat.addEventListener('click', handleSend);
    chatInput.addEventListener('keypress', (e) => {
        if (e.key === 'Enter') handleSend();
    });
    sendChat.addEventListener('click', handleSend);
    chatInput.addEventListener('keypress', (e) => {
        if (e.key === 'Enter') handleSend();
    });

    updateCartCount(); // Init count on load
});

// --- CART LOGIC (Global) ---
function getCart() {
    return JSON.parse(localStorage.getItem('petshop_cart')) || [];
}

function saveCart(cart) {
    localStorage.setItem('petshop_cart', JSON.stringify(cart));
    updateCartCount();
}

function addToCart(product, showNotification = true) {
    let cart = getCart();
    const existing = cart.find(item => item.id === product.id);
    
    if(existing) {
        existing.quantity += product.quantity || 1;
    } else {
        cart.push({
            id: product.id,
            name: product.name,
            price: product.price,
            image: product.image || 'placeholder.png',
            brand: product.brand || 'Generic',
            quantity: product.quantity || 1
        });
    }
    
    saveCart(cart);
    if(showNotification) alert("Added " + product.name + " to cart!");
}

function updateCartCount() {
    const cart = getCart();
    const count = cart.reduce((acc, item) => acc + item.quantity, 0);
    const badge = document.getElementById('cart-count');
    if(badge) badge.innerText = count;
}

// --- CENTRALIZED MOCK DATA ---
const MOCK_PRODUCTS = [
    // Cats
    {id: 1, name: "Royal Canin Indoor Adult", price: 28.99, image: "cat_food.png", category: "cat", type: "food", brand: "Royal Canin", recommended: true},
    {id: 2, name: "Whiskas Wet Pouches", price: 12.50, image: "cat_wet.png", category: "cat", type: "food", brand: "Whiskas"},
    {id: 3, name: "Armarkat Cat Tree", price: 85.00, image: "cat_tower.png", category: "cat", type: "furniture", brand: "Armarkat"},
    {id: 4, name: "Tidy Cats Clumping Litter", price: 15.00, image: "litter.png", category: "cat", type: "litter", brand: "Tidy Cats"},
    {id: 5, name: "Sherpa Soft Carrier", price: 35.00, image: "cat_bag.png", category: "cat", type: "travel", brand: "Sherpa"},
    
    // Dogs
    {id: 6, name: "Blue Buffalo Life Protection", price: 45.50, image: "dog_food.png", category: "dog", type: "food", brand: "Blue Buffalo", recommended: true},
    {id: 7, name: "Greenies Dental Treats", price: 18.00, image: "dog_treat.png", category: "dog", type: "treats", brand: "Greenies"},
    {id: 8, name: "Kong Classic Toy", price: 12.99, image: "dog_toy.png", category: "dog", type: "toy", brand: "Kong"},
    {id: 9, name: "Kurgo Dog Carrier", price: 55.00, image: "dog_bag.png", category: "dog", type: "travel", brand: "Kurgo"},
    
    // Fish
    {id: 10, name: "TetraMin Tropical Flakes", price: 8.99, image: "fish_food.png", category: "fish", type: "food", brand: "Tetra"},
    {id: 11, name: "Fluval Canister Filter", price: 120.00, image: "pump.png", category: "fish", type: "equipment", brand: "Fluval", recommended: true},
    {id: 12, name: "API Stress Coat", price: 10.50, image: "water_cond.png", category: "fish", type: "care", brand: "API"},

    // Birds
    {id: 13, name: "Kaytee Forti-Diet Parakeet", price: 11.00, image: "bird_food.png", category: "bird", type: "food", brand: "Kaytee"},
    {id: 14, name: "Prevue Pet Cage", price: 120.00, image: "cage.png", category: "bird", type: "cage", brand: "Prevue Hendryx"},
    {id: 15, name: "JW Pet Activitoy", price: 6.99, image: "mirror.png", category: "bird", type: "toy", brand: "JW Pet"},

    // Small Pets
    {id: 16, name: "Oxbow Essentials Rabbit Food", price: 16.99, image: "small_food.png", category: "small_pet", type: "food", brand: "Oxbow", recommended: true},
    {id: 17, name: "Kaytee Silent Spinner", price: 19.99, image: "wheel.png", category: "small_pet", type: "toy", brand: "Kaytee"},
    {id: 18, name: "Living World Water Bottle", price: 9.99, image: "bottle.png", category: "small_pet", type: "accessory", brand: "Living World"}
];

// Mock Auth Globals (for frontend simulation only) with Persistence
// Initialize MOCK_USERS from LocalStorage or default
let MOCK_USERS = JSON.parse(localStorage.getItem('petshop_users')) || [
    { email: 'user@example.com', password: 'password123', name: 'John Doe' }
];

function mockLogin(email, password) {
    // Refresh users from storage to be safe
    MOCK_USERS = JSON.parse(localStorage.getItem('petshop_users')) || MOCK_USERS;
    
    const user = MOCK_USERS.find(u => u.email === email);
    if (!user) return { success: false, message: "You are not a user. Please register first." };
    if (user.password !== password) return { success: false, message: "Password wrong." };
    
    // Save Session
    localStorage.setItem('petshop_current_user', JSON.stringify(user));
    
    return { success: true, user: user };
}

function mockRegister(firstName, lastName, email, password) {
    MOCK_USERS = JSON.parse(localStorage.getItem('petshop_users')) || MOCK_USERS;

    if (MOCK_USERS.find(u => u.email === email)) return { success: false, message: "User already exists." };
    
    // Add new user
    const newUser = { email, password, name: `${firstName} ${lastName}` };
    MOCK_USERS.push(newUser);
    
    // Save to LocalStorage
    localStorage.setItem('petshop_users', JSON.stringify(MOCK_USERS));
    
    return { success: true, message: "Registration successful! Please login." };
}
