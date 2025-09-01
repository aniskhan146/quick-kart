<?php
require_once '../common/config.php';
require_admin_login();

$page_title = 'Admin Settings';

$success = '';
$error = '';

// Change password
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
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
        $stmt = $conn->prepare("SELECT password FROM admin WHERE id = ?");
        $stmt->bind_param("i", $_SESSION['admin_id']);
        $stmt->execute();
        $result = $stmt->get_result();
        $admin_data = $result->fetch_assoc();
        
        if (password_verify($current_password, $admin_data['password'])) {
            // Update password
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE admin SET password = ? WHERE id = ?");
            $stmt->bind_param("si", $hashed_password, $_SESSION['admin_id']);
            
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
<?php include 'common/sidebar.php'; ?>

<main class="min-h-screen bg-gray-50 pt-16 pb-10">
    <div class="container mx-auto px-4 py-6">
        <h1 class="text-2xl font-bold mb-6">Admin Settings</h1>
        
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
        
        <div class="bg-white rounded-lg shadow-md p-6">
            <h2 class="text-lg font-bold mb-4">Change Password</h2>
            
            <form method="POST" action="">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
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
                        
                        <div class="mb-4">
                            <label for="confirm_password" class="block text-gray-700 mb-2">Confirm New Password</label>
                            <input type="password" id="confirm_password" name="confirm_password" required 
                                   class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        
                        <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition">
                            Change Password
                        </button>
                    </div>
                    
                    <div class="bg-gray-50 p-4 rounded-lg">
                        <h3 class="font-bold text-gray-800 mb-2">Password Requirements</h3>
                        <ul class="text-sm text-gray-600 list-disc list-inside space-y-1">
                            <li>Minimum 6 characters long</li>
                            <li>Use a combination of letters, numbers, and symbols</li>
                            <li>Avoid common words or phrases</li>
                            <li>Don't reuse old passwords</li>
                        </ul>
                    </div>
                </div>
            </form>
        </div>
        
        <div class="mt-8 bg-white rounded-lg shadow-md p-6">
            <h2 class="text-lg font-bold mb-4">System Information</h2>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <h3 class="font-medium text-gray-800 mb-2">Quick Kart Version</h3>
                    <p class="text-gray-600">1.0.0</p>
                </div>
                
                <div>
                    <h3 class="font-medium text-gray-800 mb-2">PHP Version</h3>
                    <p class="text-gray-600"><?php echo phpversion(); ?></p>
                </div>
                
                <div>
                    <h3 class="font-medium text-gray-800 mb-2">Database</h3>
                    <p class="text-gray-600">MySQL</p>
                </div>
                
                <div>
                    <h3 class="font-medium text-gray-800 mb-2">Server</h3>
                    <p class="text-gray-600"><?php echo $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown'; ?></p>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include 'common/bottom.php'; ?>