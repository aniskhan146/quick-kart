<?php
require_once 'common/config.php';
require_user_login();

$page_title = 'My Profile';

// Fetch user details
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$user_result = $stmt->get_result();
$user = $user_result->fetch_assoc();

$success = '';
$error = '';

// Process profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $name = sanitize_input($_POST['name']);
    $phone = sanitize_input($_POST['phone']);
    $address = sanitize_input($_POST['address']);
    
    // Validate inputs
    if (empty($name)) {
        $error = 'Name is required';
    } elseif (empty($phone) || !preg_match('/^[0-9]{10}$/', $phone)) {
        $error = 'Valid phone number is required';
    } else {
        // Update user profile
        $stmt = $conn->prepare("UPDATE users SET name = ?, phone = ?, address = ? WHERE id = ?");
        $stmt->bind_param("sssi", $name, $phone, $address, $_SESSION['user_id']);
        
        if ($stmt->execute()) {
            // Update session
            $_SESSION['user_name'] = $name;
            $success = 'Profile updated successfully';
            $user['name'] = $name;
            $user['phone'] = $phone;
            $user['address'] = $address;
        } else {
            $error = 'Failed to update profile';
        }
    }
}

// Process password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validate inputs
    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $error = 'All password fields are required';
    } elseif ($new_password !== $confirm_password) {
        $error = 'New passwords do not match';
    } elseif (strlen($new_password) < 6) {
        $error = 'New password must be at least 6 characters long';
    } else {
        // Verify current password
        $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->bind_param("i", $_SESSION['user_id']);
        $stmt->execute();
        $result = $stmt->get_result();
        $user_data = $result->fetch_assoc();
        
        if (password_verify($current_password, $user_data['password'])) {
            // Update password
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->bind_param("si", $hashed_password, $_SESSION['user_id']);
            
            if ($stmt->execute()) {
                $success = 'Password changed successfully';
            } else {
                $error = 'Failed to change password';
            }
        } else {
            $error = 'Current password is incorrect';
        }
    }
}
?>
<?php include 'common/header.php'; ?>

<main class="min-h-screen bg-gray-50 pt-16 pb-20">
    <div class="container mx-auto px-4 py-6">
        <h1 class="text-2xl font-bold mb-6">My Profile</h1>
        
        <?php if ($success): ?>
        <div class="bg-green-100 text-green-700 p-4 rounded-lg mb-6">
            <?php echo $success; ?>
        </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
        <div class="bg-red-100 text-red-700 p-4 rounded-lg mb-6">
            <?php echo $error; ?>
        </div>
        <?php endif; ?>
        
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            <!-- Profile Update Form -->
            <div class="bg-white rounded-lg shadow-md p-6">
                <h2 class="text-lg font-bold mb-4">Personal Information</h2>
                
                <form method="POST" action="">
                    <input type="hidden" name="update_profile" value="1">
                    
                    <div class="mb-4">
                        <label for="name" class="block text-gray-700 mb-2">Full Name</label>
                        <input type="text" id="name" name="name" required 
                               value="<?php echo htmlspecialchars($user['name']); ?>"
                               class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <div class="mb-4">
                        <label for="email" class="block text-gray-700 mb-2">Email</label>
                        <input type="email" id="email" value="<?php echo htmlspecialchars($user['email']); ?>" 
                               class="w-full px-4 py-2 border rounded-lg bg-gray-100 cursor-not-allowed" disabled>
                        <p class="text-sm text-gray-500 mt-1">Email cannot be changed</p>
                    </div>
                    
                    <div class="mb-4">
                        <label for="phone" class="block text-gray-700 mb-2">Phone Number</label>
                        <input type="tel" id="phone" name="phone" required 
                               value="<?php echo htmlspecialchars($user['phone']); ?>"
                               class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <div class="mb-4">
                        <label for="address" class="block text-gray-700 mb-2">Address</label>
                        <textarea id="address" name="address" rows="4"
                                  class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"><?php echo htmlspecialchars($user['address']); ?></textarea>
                    </div>
                    
                    <button type="submit" class="w-full bg-blue-600 text-white py-3 rounded-lg font-medium hover:bg-blue-700 transition">
                        Update Profile
                    </button>
                </form>
            </div>
            
            <!-- Password Change Form -->
            <div class="bg-white rounded-lg shadow-md p-6">
                <h2 class="text-lg font-bold mb-4">Change Password</h2>
                
                <form method="POST" action="">
                    <input type="hidden" name="change_password" value="1">
                    
                    <div class="mb-4">
                        <label for="current_password" class="block text-gray-700 mb-2">Current Password</label>
                        <input type="password" id="current_password" name="current_password" required 
                               class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <div class="mb-4">
                        <label for="new_password" class="block text-gray-700 mb-2">New Password</label>
                        <input type="password" id="new_password" name="new_password" required 
                               class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <div class="mb-6">
                        <label for="confirm_password" class="block text-gray-700 mb-2">Confirm New Password</label>
                        <input type="password" id="confirm_password" name="confirm_password" required 
                               class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <button type="submit" class="w-full bg-blue-600 text-white py-3 rounded-lg font-medium hover:bg-blue-700 transition">
                        Change Password
                    </button>
                </form>
                
                <div class="mt-6 p-4 bg-red-50 rounded-lg">
                    <h3 class="font-bold text-red-800 mb-2">Danger Zone</h3>
                    <p class="text-red-700 text-sm mb-3">Once you delete your account, there is no going back. Please be certain.</p>
                    <button onclick="confirmDelete()" class="bg-red-600 text-white px-4 py-2 rounded-lg text-sm hover:bg-red-700 transition">
                        Delete Account
                    </button>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
function confirmDelete() {
    if (confirm('Are you sure you want to delete your account? This action cannot be undone.')) {
        makeAjaxRequest('profile_ajax.php', 'POST', {
            action: 'delete_account'
        }, function(response) {
            if (response.success) {
                showNotification('Account deleted successfully');
                setTimeout(() => {
                    window.location.href = 'logout.php';
                }, 2000);
            } else {
                showNotification(response.message, 'error');
            }
        });
    }
}
</script>

<?php include 'common/sidebar.php'; ?>
<?php include 'common/bottom.php'; ?>