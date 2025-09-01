    <!-- Loading Modal -->
    <div id="loadingModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 hidden">
        <div class="bg-white rounded-lg p-6 flex flex-col items-center">
            <div class="loader-dots">
                <div class="flex space-x-2">
                    <div class="w-3 h-3 bg-blue-600 rounded-full animate-bounce"></div>
                    <div class="w-3 h-3 bg-blue-600 rounded-full animate-bounce delay-150"></div>
                    <div class="w-3 h-3 bg-blue-600 rounded-full animate-bounce delay-300"></div>
                </div>
            </div>
            <p class="mt-3 text-gray-700">Processing...</p>
        </div>
    </div>

    <script>
    // AJAX helper function
    function makeAjaxRequest(url, method, data, callback) {
        showLoading();
        
        const xhr = new XMLHttpRequest();
        xhr.open(method, url, true);
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
        
        xhr.onreadystatechange = function() {
            if (xhr.readyState === 4) {
                hideLoading();
                
                if (xhr.status === 200) {
                    try {
                        const response = JSON.parse(xhr.responseText);
                        callback(response);
                    } catch (e) {
                        callback({success: false, message: 'Invalid response from server'});
                    }
                } else {
                    callback({success: false, message: 'Server error: ' + xhr.status});
                }
            }
        };
        
        const encodedData = Object.keys(data).map(key => {
            return encodeURIComponent(key) + '=' + encodeURIComponent(data[key]);
        }).join('&');
        
        xhr.send(encodedData);
    }
    
    function showLoading() {
        document.getElementById('loadingModal').classList.remove('hidden');
    }
    
    function hideLoading() {
        document.getElementById('loadingModal').classList.add('hidden');
    }
    
    function showNotification(message, type = 'success') {
        // Remove any existing notification
        const existingNotification = document.getElementById('notification');
        if (existingNotification) {
            existingNotification.remove();
        }
        
        const notification = document.createElement('div');
        notification.id = 'notification';
        notification.className = `fixed top-20 right-4 z-50 px-4 py-3 rounded-lg shadow-lg transition-opacity duration-300 ${
            type === 'success' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'
        }`;
        notification.innerHTML = `
            <div class="flex items-center">
                <i class="fas ${type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'} mr-2"></i>
                <span>${message}</span>
            </div>
        `;
        
        document.body.appendChild(notification);
        
        // Auto remove after 3 seconds
        setTimeout(() => {
            notification.style.opacity = '0';
            setTimeout(() => {
                if (notification.parentNode) {
                    notification.parentNode.removeChild(notification);
                }
            }, 300);
        }, 3000);
    }
    </script>
</body>
</html>