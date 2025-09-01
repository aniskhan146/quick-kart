<!-- Sidebar Navigation -->
<div id="sidebar" class="fixed top-0 left-0 h-full w-64 bg-white shadow-lg transform -translate-x-full transition-transform duration-300 z-20 overflow-y-auto hide-scrollbar">
    <div class="p-4 border-b">
        <div class="flex items-center justify-between">
            <span class="text-xl font-bold text-blue-600">KHAN MARKET Admin</span>
            <button onclick="toggleSidebar()" class="text-gray-500">
                <i class="fas fa-times"></i>
            </button>
        </div>
    </div>
    
    <div class="p-4">
        <div class="mb-6 flex items-center space-x-3">
            <div class="w-12 h-12 bg-blue-100 rounded-full flex items-center justify-center">
                <i class="fas fa-user-shield text-blue-600"></i>
            </div>
            <div>
                <p class="font-medium">Admin User</p>
                <p class="text-sm text-gray-500">Administrator</p>
            </div>
        </div>
        
        <nav class="space-y-2">
            <a href="index.php" class="flex items-center space-x-3 p-3 rounded-lg text-gray-700 hover:bg-blue-50 hover:text-blue-600">
                <i class="fas fa-tachometer-alt w-5"></i>
                <span>Dashboard</span>
            </a>
            
            <a href="category.php" class="flex items-center space-x-3 p-3 rounded-lg text-gray-700 hover:bg-blue-50 hover:text-blue-600">
                <i class="fas fa-tags w-5"></i>
                <span>Categories</span>
            </a>
            
            <a href="product.php" class="flex items-center space-x-3 p-3 rounded-lg text-gray-700 hover:bg-blue-50 hover:text-blue-600">
                <i class="fas fa-box w-5"></i>
                <span>Products</span>
            </a>
            
            <a href="order.php" class="flex items-center space-x-3 p-3 rounded-lg text-gray-700 hover:bg-blue-50 hover:text-blue-600">
                <i class="fas fa-shopping-cart w-5"></i>
                <span>Orders</span>
            </a>
            
            <a href="user.php" class="flex items-center space-x-3 p-3 rounded-lg text-gray-700 hover:bg-blue-50 hover:text-blue-600">
                <i class="fas fa-users w-5"></i>
                <span>Users</span>
            </a>
            
            <a href="setting.php" class="flex items-center space-x-3 p-3 rounded-lg text-gray-700 hover:bg-blue-50 hover:text-blue-600">
                <i class="fas fa-cog w-5"></i>
                <span>Settings</span>
            </a>
            
            <a href="../index.php" class="flex items-center space-x-3 p-3 rounded-lg text-gray-700 hover:bg-blue-50 hover:text-blue-600">
                <i class="fas fa-store w-5"></i>
                <span>View Store</span>
            </a>
            
            <a href="logout.php" class="flex items-center space-x-3 p-3 rounded-lg text-gray-700 hover:bg-blue-50 hover:text-blue-600">
                <i class="fas fa-sign-out-alt w-5"></i>
                <span>Logout</span>
            </a>
        </nav>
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