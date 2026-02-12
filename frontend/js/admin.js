const ADMIN_API = 'http://localhost/petshop/backend/api/admin.php'; 

// Check Admin Auth on Page Load
document.addEventListener('DOMContentLoaded', () => {
    const userStr = localStorage.getItem('user');
    if (!userStr) {
        window.location.href = 'login.html';
        return;
    }

    const user = JSON.parse(userStr);
    if (user.role !== 'admin') {
        alert('Access Denied: Admins only.');
        window.location.href = 'index.html';
        return;
    }

    // Load Sidebar/Nav if exists
    loadAdminNav();
});

function loadAdminNav() {
    const nav = document.getElementById('admin-nav');
    if (nav) {
        nav.innerHTML = `
            <div class="user-info mb-4 text-center">
                <h5>Admin Panel</h5>
            </div>
            <ul class="nav flex-column">
                <li class="nav-item mb-2"><a href="admin.html" class="nav-link text-white">Dashboard</a></li>
                <li class="nav-item mb-2"><a href="admin_products.html" class="nav-link text-white">Products</a></li>
                <li class="nav-item mb-2"><a href="admin_orders.html" class="nav-link text-white">Orders</a></li>
                <li class="nav-item mb-2"><a href="admin_users.html" class="nav-link text-white">Users</a></li>
                <li class="nav-item mt-4"><a href="#" onclick="logout()" class="nav-link text-danger">Logout</a></li>
            </ul>
        `;
    }
}

function logout() {
    localStorage.removeItem('user');
    window.location.href = 'login.html';
}

function getAdminId() {
    const user = JSON.parse(localStorage.getItem('user'));
    return user ? user.id : null;
}

async function fetchStats() {
    try {
        const res = await fetch(`${ADMIN_API}?action=stats&admin_id=${getAdminId()}`);
        const data = await res.json();
        if (data.success) {
            document.getElementById('total-users').innerText = data.stats.users;
            document.getElementById('total-orders').innerText = data.stats.orders;
            document.getElementById('total-products').innerText = data.stats.products;
            document.getElementById('total-revenue').innerText = '$' + data.stats.revenue.toFixed(2);
        }
    } catch (e) {
        console.error(e);
    }
}

// ... Additional helper functions for specific pages will go here or in page specific scripts
