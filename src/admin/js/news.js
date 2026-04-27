// News Manager Object
const NewsManager = {
    // Otvori modal za dodavanje nove vijesti
    openAddModal: function() {
        console.log('Opening add modal');
        const modal = document.getElementById('newsModal');
        if (modal) {
            modal.classList.add('active');
            document.getElementById('modalTitle').textContent = 'Nova vijest';
            document.getElementById('newsId').value = '';
            document.getElementById('newsTitle').value = '';
            document.getElementById('newsContent').value = '';
            document.getElementById('newsCategory').value = '';
            document.getElementById('newsStatus').value = 'draft';
            document.getElementById('newsAuthor').value = '<?php echo isset($_SESSION["username"]) ? $_SESSION["username"] : ""; ?>';
        }
    },
    
    // Uredi vijest
    editNews: async function(id) {
        try {
            const response = await fetch(`/hss-web/src/modules/ajax/get_news.php?id=${id}`);
            const result = await response.json();
            
            if (result.success) {
                const modal = document.getElementById('newsModal');
                if (modal) {
                    modal.classList.add('active');
                    document.getElementById('modalTitle').textContent = 'Uredi vijest';
                    document.getElementById('newsId').value = result.data.id;
                    document.getElementById('newsTitle').value = result.data.title;
                    document.getElementById('newsStatus').value = result.data.status;
                    document.getElementById('newsCategory').value = result.data.category || '';
                    document.getElementById('newsContent').value = result.data.content || '';
                }
            } else {
                alert(result.message);
            }
        } catch (error) {
            alert('Došlo je do greške');
        }
    },
    
    // Zatvori modal
    closeModal: function() {
        const modal = document.getElementById('newsModal');
        if (modal) {
            modal.classList.remove('active');
        }
    },
    
    // Pregled vijesti
    viewNews: function(id) {
        window.open(`/hss-web/vijest.php?id=${id}`, '_blank');
    },
    
    // Arhiviraj vijest
    archiveNews: function(id) {
        if (confirm('Arhivirati vijest?')) {
            this.performAction('archive', id);
        }
    },
    
    // Obriši vijest
    deleteNews: function(id) {
        if (confirm('Obrisati vijest?')) {
            this.performAction('delete', id);
        }
    },
    
    // Izvrši akciju
    performAction: async function(action, id) {
        try {
            const response = await fetch('/hss-web/src/modules/ajax/ajax_news.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: action,
                    id: id,
                    csrf_token: document.getElementById('csrf_token').value
                })
            });
            
            const result = await response.json();
            if (result.success) {
                alert(result.message || 'Akcija uspješna');
                location.reload();
            } else {
                alert(result.message);
            }
        } catch (error) {
            alert('Došlo je do greške');
        }
    },
    
    // Toggle filteri
    toggleFilters: function() {
        const panel = document.getElementById('filtersPanel');
        if (panel) {
            panel.style.display = panel.style.display === 'none' ? 'block' : 'none';
        }
    },
    
    // Reset filteri
    resetFilters: function() {
        window.location.href = window.location.pathname;
    }
};

// Initialize
function initNewsManager() {
    console.log('Initializing NewsManager');
    
    // Form submission
    const newsForm = document.getElementById('newsForm');
    if (newsForm) {
        newsForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const btn = this.querySelector('button[type="submit"]');
            const originalText = btn.innerHTML;
            
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Spremanje...';
            btn.disabled = true;
            
            try {
                const response = await fetch('/hss-web/src/modules/ajax/save_news.php', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                if (result.success) {
                    alert('Vijest spremljena!');
                    setTimeout(() => location.reload(), 1000);
                } else {
                    alert(result.message || 'Greška pri spremanju');
                }
            } catch (error) {
                alert('Došlo je do greške');
            } finally {
                btn.innerHTML = originalText;
                btn.disabled = false;
            }
        });
    }
}

// Make functions globally available
window.NewsManager = NewsManager;
window.initNewsManager = initNewsManager;
window.openAddModal = NewsManager.openAddModal;
window.editNews = NewsManager.editNews;
window.closeModal = NewsManager.closeModal;
window.viewNews = NewsManager.viewNews;
window.archiveNews = NewsManager.archiveNews;
window.deleteNews = NewsManager.deleteNews;
window.toggleFilters = NewsManager.toggleFilters;
window.resetFilters = NewsManager.resetFilters;