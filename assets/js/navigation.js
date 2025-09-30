document.addEventListener('DOMContentLoaded', function() {
    // Menu toggle functionality
    const menuToggle = document.querySelector('.menu-toggle');
    const menuOverlay = document.querySelector('.menu-overlay');
    const menuBackdrop = document.querySelector('.menu-backdrop');
    const menuClose = document.querySelector('.menu-close');

    if (menuToggle) {
        menuToggle.addEventListener('click', function() {
            menuOverlay.classList.add('active');
            menuBackdrop.classList.add('active');
            menuClose.classList.add('active');
            document.body.classList.add('menu-open');
        });
    }

    if (menuClose) {
        menuClose.addEventListener('click', function() {
            menuOverlay.classList.remove('active');
            menuBackdrop.classList.remove('active');
            menuClose.classList.remove('active');
            document.body.classList.remove('menu-open');
        });
    }

    if (menuBackdrop) {
        menuBackdrop.addEventListener('click', function() {
            menuOverlay.classList.remove('active');
            menuBackdrop.classList.remove('active');
            menuClose.classList.remove('active');
            document.body.classList.remove('menu-open');
        });
    }
});

// Global function for toggling subcategories
window.toggleSubcategory = function(event, button) {
    event.preventDefault();
    event.stopPropagation();

    // Find the parent category container
    const categoryItem = button.closest('.menu-category');
    if (!categoryItem) return;

    // Find the subcategories container
    const subcategoriesList = categoryItem.querySelector('.subcategories');
    if (!subcategoriesList) return;

    // Toggle the collapsed state
    const isCollapsed = subcategoriesList.classList.contains('collapsed');
    
    // First, collapse all subcategories
    document.querySelectorAll('.subcategories').forEach(el => {
        el.classList.add('collapsed');
    });
    document.querySelectorAll('.dropdown-toggle').forEach(el => {
        el.classList.add('collapsed');
    });

    // Then, expand the clicked one if it was collapsed
    if (isCollapsed) {
        subcategoriesList.classList.remove('collapsed');
        button.classList.remove('collapsed');

        // Add animation classes
        subcategoriesList.classList.add('expanding');
        setTimeout(() => {
            subcategoriesList.classList.remove('expanding');
        }, 300); // Match this to your CSS transition duration
    } else {
        // Add collapsing animation
        subcategoriesList.classList.add('collapsing');
        setTimeout(() => {
            subcategoriesList.classList.remove('collapsing');
        }, 300);
    }
};

// Add click handlers for category names
document.addEventListener('DOMContentLoaded', function() {
    const categoryLinks = document.querySelectorAll('.category-name');
    
    categoryLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            const categoryId = this.getAttribute('data-category-id');
            const categoryItem = this.closest('.menu-category');
            const subcategories = categoryItem.querySelector('.subcategories');
            
            if (subcategories && subcategories.children.length > 0) {
                // If has subcategories, prevent navigation and toggle them
                e.preventDefault();
                const dropdownToggle = categoryItem.querySelector('.dropdown-toggle');
                if (dropdownToggle) {
                    toggleSubcategory(e, dropdownToggle);
                }
            }
            // Otherwise, let the link navigate normally
        });
    });
});
