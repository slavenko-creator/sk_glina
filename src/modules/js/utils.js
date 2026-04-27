// Utility Module
const Utils = (function() {
    return {
        showAlert: function(message, type = 'success', duration = 5000) {
            const alert = document.createElement('div');
            alert.className = `alert alert-${type}`;
            alert.innerHTML = `
                <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'}"></i>
                <span>${message}</span>
                <button onclick="this.parentElement.remove()">
                    <i class="fas fa-times"></i>
                </button>
            `;
            
            document.body.appendChild(alert);
            
            setTimeout(() => alert.remove(), duration);
        },
        
        ajaxRequest: async function(url, data) {
            data.csrf_token = CSRF_TOKEN;
            
            try {
                const response = await fetch(url, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(data)
                });
                
                if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`);
                return await response.json();
            } catch (error) {
                console.error('AJAX error:', error);
                throw error;
            }
        },
        
        formatDate: function(dateString, format = 'dd.mm.yyyy HH:MM') {
            const date = new Date(dateString);
            return format
                .replace('dd', date.getDate().toString().padStart(2, '0'))
                .replace('mm', (date.getMonth() + 1).toString().padStart(2, '0'))
                .replace('yyyy', date.getFullYear())
                .replace('HH', date.getHours().toString().padStart(2, '0'))
                .replace('MM', date.getMinutes().toString().padStart(2, '0'));
        },
        
        debounce: function(func, wait) {
            let timeout;
            return function executedFunction(...args) {
                const later = () => {
                    clearTimeout(timeout);
                    func(...args);
                };
                clearTimeout(timeout);
                timeout = setTimeout(later, wait);
            };
        }
    };
})();

// Modal Manager Module
const ModalManager = (function() {
    return {
        open: function(modalId) {
            document.getElementById(modalId)?.classList.add('active');
        },
        
        close: function(modalId) {
            document.getElementById(modalId)?.classList.remove('active');
        },
        
        closeAll: function() {
            document.querySelectorAll('.modal.active').forEach(modal => {
                modal.classList.remove('active');
            });
        },
        
        confirm: function(message, title, callback) {
            document.getElementById('confirmMessage').textContent = message;
            document.getElementById('confirmTitle').textContent = title;
            
            const confirmBtn = document.getElementById('confirmActionButton');
            confirmBtn.onclick = () => {
                callback();
                this.close('confirmModal');
            };
            
            this.open('confirmModal');
        }
    };
})();