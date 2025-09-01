<!-- Sidebar Navigation -->
<div id="sidebar" class="fixed top-0 left-0 h-full w-64 bg-white shadow-lg transform -translate-x-full transition-transform duration-300 z-20 overflow-y-auto hide-scrollbar">
    <div class="p-4 border-b">
        <div class="flex items-center justify-between">
            <span class="text-xl font-bold text-blue-600">KHAN MARKET</span>
            <button onclick="toggleSidebar()" class="text-gray-500">
                <i class="fas fa-times"></i>
            </button>
        </div>
    </div>
    
    <div class="p-4">
        <?php if (is_user_logged_in()): ?>
        <div class="mb-6 flex items-center space-x-3">
            <div class="w-12 h-12 bg-blue-100 rounded-full flex items-center justify-center">
                <i class="fas fa-user text-blue-600"></i>
            </div>
            <div>
                <p class="font-medium"><?php echo $_SESSION['user_name']; ?></p>
                <p class="text-sm text-gray-500"><?php echo $_SESSION['user_email']; ?></p>
            </div>
        </div>
        <?php endif; ?>
        
        <nav class="space-y-2">
            <a href="index.php" class="flex items-center space-x-3 p-3 rounded-lg text-gray-700 hover:bg-blue-50 hover:text-blue-600">
                <i class="fas fa-home w-5"></i>
                <span>Home</span>
            </a>
            
            <a href="product.php" class="flex items-center space-x-3 p-3 rounded-lg text-gray-700 hover:bg-blue-50 hover:text-blue-600">
                <i class="fas fa-shopping-bag w-5"></i>
                <span>Products</span>
            </a>
            
            <?php if (is_user_logged_in()): ?>
            <a href="order.php" class="flex items-center space-x-3 p-3 rounded-lg text-gray-700 hover:bg-blue-50 hover:text-blue-600">
                <i class="fas fa-clipboard-list w-5"></i>
                <span>My Orders</span>
            </a>
            
            <a href="profile.php" class="flex items-center space-x-3 p-3 rounded-lg text-gray-700 hover:bg-blue-50 hover:text-blue-600">
                <i class="fas fa-user-circle w-5"></i>
                <span>Profile</span>
            </a>
            
            <a href="logout.php" class="flex items-center space-x-3 p-3 rounded-lg text-gray-700 hover:bg-blue-50 hover:text-blue-600">
                <i class="fas fa-sign-out-alt w-5"></i>
                <span>Logout</span>
            </a>
            <?php else: ?>
            <a href="login.php" class="flex items-center space-x-3 p-3 rounded-lg text-gray-700 hover:bg-blue-50 hover:text-blue-600">
                <i class="fas fa-sign-in-alt w-5"></i>
                <span>Login / Sign Up</span>
            </a>
            <?php endif; ?>
        </nav>
        
        <div class="mt-8 pt-6 border-t border-gray-100">
            <p class="text-sm text-gray-500 px-3 mb-3">Categories</p>
            <?php
            // Fetch categories from database
            $categories_sql = "SELECT * FROM categories ORDER BY name LIMIT 5";
            $categories_result = $conn->query($categories_sql);
            
            if ($categories_result && $categories_result->num_rows > 0) {
                while ($category = $categories_result->fetch_assoc()) {
                    echo '<a href="product.php?category='.$category['id'].'" class="flex items-center space-x-3 p-3 rounded-lg text-gray-700 hover:bg-blue-50 hover:text-blue-600">';
                    echo '<i class="fas fa-tag w-5"></i>';
                    echo '<span>'.$category['name'].'</span>';
                    echo '</a>';
                }
            } else {
                echo '<p class="text-sm text-gray-500 px-3">No categories found</p>';
            }
            ?>
        </div>
    </div>
</div>

<!-- Overlay -->
<div id="sidebar-overlay" class="fixed inset-0 bg-black bg-opacity-50 z-10 hidden" onclick="toggleSidebar()"></div>

<script>
function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebar-overlay');
    
    if (sidebar.classList.contains('-translate-x-full')) {
        sidebar.classList.remove('-translate-x-full');
        overlay.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    } else {
        sidebar.classList.add('-translate-x-full');
        overlay.classList.add('hidden');
        document.body.style.overflow = 'auto';
    }
}
</script>