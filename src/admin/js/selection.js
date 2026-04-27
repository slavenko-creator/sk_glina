// Selection Manager Module
const SelectionManager = (function() {
    let selectedItems = new Set();
    
    return {
        init: function() {
            this.updateCount();
        },
        
        toggleSelectAll: function() {
            const selectAll = document.getElementById('selectAll').checked;
            const checkboxes = document.querySelectorAll('.row-select');
            
            checkboxes.forEach(cb => {
                cb.checked = selectAll;
                this.toggleRowSelection(cb);
            });
            
            this.updateCount();
        },
        
        toggleRowSelection: function(checkbox) {
            const row = checkbox.closest('tr');
            const id = parseInt(checkbox.value);
            
            if (checkbox.checked) {
                selectedItems.add(id);
                row.classList.add('selected');
            } else {
                selectedItems.delete(id);
                row.classList.remove('selected');
            }
        },
        
        updateCount: function() {
            const count = selectedItems.size;
            document.getElementById('selectedCount').textContent = `${count} odabrano`;
            
            // Update select all checkbox
            const total = document.querySelectorAll('.row-select').length;
            document.getElementById('selectAll').checked = count > 0 && count === total;
            document.getElementById('tableSelectAll').checked = count > 0 && count === total;
        },
        
        bulkAction: function(action) {
            if (selectedItems.size === 0) {
                Utils.showAlert('Odaberite najmanje jednu vijest', 'error');
                return;
            }
            
            const messages = {
                'publish': 'Objaviti odabrane vijesti?',
                'draft': 'Postaviti odabrane vijesti kao nacrt?',
                'archive': 'Arhivirati odabrane vijesti?',
                'delete': 'Obrisati odabrane vijesti? Ova akcija je nepovratna!'
            };
            
            ModalManager.confirm(
                messages[action] || 'Izvršiti akciju?',
                'Masovna akcija',
                async () => {
                    try {
                        const response = await Utils.ajaxRequest(`${BASE_URL}/src/modules/ajax/ajax_news.php`, {
                            action: 'bulk_' + action,
                            ids: Array.from(selectedItems)
                        });
                        
                        if (response.success) {
                            Utils.showAlert(response.message);
                            setTimeout(() => location.reload(), 1000);
                        } else {
                            Utils.showAlert(response.message, 'error');
                        }
                    } catch (error) {
                        Utils.showAlert('Došlo je do greške', 'error');
                    }
                }
            );
        },
        
        clearSelection: function() {
            selectedItems.clear();
            document.querySelectorAll('.row-select').forEach(cb => {
                cb.checked = false;
                cb.closest('tr').classList.remove('selected');
            });
            this.updateCount();
        }
    };
})();

// Initialize
function initSelectionManager() {
    SelectionManager.init();
    
    // Event delegation for row selection
    document.addEventListener('change', function(e) {
        if (e.target.classList.contains('row-select')) {
            SelectionManager.toggleRowSelection(e.target);
            SelectionManager.updateCount();
        }
    });
}