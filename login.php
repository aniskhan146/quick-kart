<?php
require_once 'common/config.php';

// Redirect if already logged in
if (is_user_logged_in()) {
    header("Location: index.php");
    exit();
}

$active_tab = isset($_GET['tab']) && $_GET['tab'] === 'signup' ? 'signup' : 'login';
$error = '';
$success = '';

// Process login
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $email = sanitize_input($_POST['email']);
    $password = $_POST['password'];
    
    // Validate inputs
    if (empty($email) || empty($password)) {
        $error = 'Please fill in all fields';
    } else {
        // Check if user exists
        $stmt = $conn->prepare("SELECT id, name, email, password FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            
            // Verify password
            if (password_verify($password, $user['password'])) {
                // Set session variables
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_email'] = $user['email'];
                
                // Initialize cart count
                if (!isset($_SESSION['cart_count'])) {
                    $_SESSION['cart_count'] = 0;
                }
                
                // Redirect to home page
                header("Location: index.php");
                exit();
            } else {
                $error = 'Invalid email or password';
            }
        } else {
            $error = 'Invalid email or password';
        }
        
        $stmt->close();
    }
}

// Process signup
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['signup'])) {
    $name = sanitize_input($_POST['name']);
    $phone = sanitize_input($_POST['phone']);
    $email = sanitize_input($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validate inputs
    if (empty($name) || empty($phone) || empty($email) || empty($password) || empty($confirm_password)) {
        $error = 'Please fill in all fields';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long';
    } else {
        // Check if email already exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $error = 'Email already registered';
        } else {
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Insert new user
            $stmt = $conn->prepare("INSERT INTO users (name, phone, email, password) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $name, $phone, $email, $hashed_password);
            
            if ($stmt->execute()) {
                $success = 'Registration successful. Please login.';
                $active_tab = 'login';
            } else {
                $error = 'Registration failed. Please try again.';
            }
        }
        
        $stmt->close();
    }
}

$page_title = 'Login / Sign Up';
?>
<?php include 'common/header.php'; ?>

<main class="min-h-screen bg-gray-50 pt-16 pb-20">
    <div class="container mx-auto px-4 py-8">
        <div class="max-w-md mx-auto bg-white rounded-lg shadow-md overflow-hidden">
            <!-- Tabs -->
            <div class="flex border-b">
                <button class="flex-1 py-4 px-6 text-center font-medium <?php echo $active_tab === 'login' ? 'text-blue-600 border-b-2 border-blue-600' : 'text-gray-500'; ?>" 
                        onclick="switchTab('login')">
                    Login
                </button>
                <button class="flex-1 py-4 px-6 text-center font-medium <?php echo $active_tab === 'signup' ? 'text-blue-600 border-b-2 border-blue-600' : 'text-gray-500'; ?>" 
                        onclick="switchTab('signup')">
                    Sign Up
                </button>
            </div>
            
            <!-- Login Form -->
            <div id="login-form" class="p-6 <?php echo $active_tab !== 'login' ? 'hidden' : ''; ?>">
                <h2 class="text-2xl font-bold text-center mb-6">Welcome Back</h2>
                
                <?php if ($error && $active_tab === 'login'): ?>
                <div class="bg-red-100 text-red-700 p-3 rounded mb-4">
                    <?php echo $error; ?>
                </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                <div class="bg-green-100 text-green-700 p-3 rounded mb-4">
                    <?php echo $success; ?>
                </div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <input type="hidden" name="login" value="1">
                    
                    <div class="mb-4">
                        <label for="login-email" class="block text-gray-700 mb-2">Email</label>
                        <input type="email" id="login-email" name="email" required 
                               class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <div class="mb-6">
                        <label for="login-password" class="block text-gray-700 mb-2">Password</label>
                        <input type="password" id="login-password" name="password" required 
                               class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <button type="submit" class="w-full bg-blue-600 text-white py-3 rounded-lg font-medium hover:bg-blue-700 transition">
                        Login
                    </button>
                </form>
            </div>
            
            <!-- Signup Form -->
            <div id="signup-form" class="p-6 <?php echo $active_tab !== 'signup' ? 'hidden' : ''; ?>">
                <h2 class="text-2xl font-bold text-center mb-6">Create Account</h2>
                
                <?php if ($error && $active_tab === 'signup'): ?>
                <div class="bg-red-100 text-red-700 p-3 rounded mb-4">
                    <?php echo $error; ?>
                </div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <input type="hidden" name="signup" value="1">
                    
                    <div class="mb-4">
                        <label for="signup-name" class="block text-gray-700 mb-2">Full Name</label>
                        <input type="text" id="signup-name" name="name" required 
                               class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <div class="mb-4">
                        <label for="signup-phone" class="block text-gray-700 mb-2">Phone Number</label>
                        <input type="tel" id="signup-phone" name="phone" required 
                               class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <div class="mb-4">
                        <label for="signup-email" class="block text-gray-700 mb-2">Email</label>
                        <input type="email" id="signup-email" name="email" required 
                               class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <div class="mb-4">
                        <label for="signup-password" class="block text-gray-700 mb-2">Password</label>
                        <input type="password" id="signup-password" name="password" required 
                               class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <div class="mb-6">
                        <label for="signup-confirm-password" class="block text-gray-700 mb-2">Confirm Password</label>
                        <input type="password" id="signup-confirm-password" name="confirm_password" required 
                               class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <button type="submit" class="w-full bg-blue-600 text-white py-3 rounded-lg font-medium hover:bg-blue-700 transition">
                        Create Account
                    </button>
                </form>
            </div>
        </div>
    </div>
</main>

<script>
function switchTab(tabName) {
    if (tabName === 'login') {
        document.getElementById('login-form').classList.remove('hidden');
        document.getElementById('signup-form').classList.add('hidden');
        document.querySelector('[onclick="switchTab(\'login\')"]').classList.add('text-blue-600', 'border-b-2', 'border-blue-600');
        document.querySelector('[onclick="switchTab(\'login\')"]').classList.remove('text-gray-500');
        document.querySelector('[onclick="switchTab(\'signup\')"]').classList.remove('text-blue-600', 'border-b-2', 'border-blue-600');
        document.querySelector('[onclick="switchTab(\'signup\')"]').classList.add('text-gray-500');
    } else {
        document.getElementById('signup-form').classList.remove('hidden');
        document.getElementById('login-form').classList.add('hidden');
        document.querySelector('[onclick="switchTab(\'signup\')"]').classList.add('text-blue-600', 'border-b-2', 'border-blue-600');
        document.querySelector('[onclick="switchTab(\'signup\')"]').classList.remove('text-gray-500');
        document.querySelector('[onclick="switchTab(\'login\')"]').classList.remove('text-blue-600', 'border-b-2', 'border-blue-600');
        document.querySelector('[onclick="switchTab(\'login\')"]').classList.add('text-gray-500');
    }
    
    // Update URL without reloading
    const url = new URL(window.location);
    url.searchParams.set('tab', tabName);
    window.history.replaceState({}, '', url);
}
</script>

<?php include 'common/sidebar.php'; ?>
<?php include 'common/bottom.php'; ?>