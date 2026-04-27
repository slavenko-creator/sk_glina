// Simple Image Manager
const ImageManager = {
    manageImages: function(newsId) {
        alert('Upravljanje slikama za vijest #' + newsId + ' (funkcionalnost u izradi)');
    },
    
    openImageManager: function() {
        alert('Image manager (u izradi)');
    }
};

window.ImageManager = ImageManager;
window.initImageManager = function() {
    console.log('ImageManager initialized');
};