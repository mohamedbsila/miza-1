document.addEventListener('DOMContentLoaded', function() {
    const categorySelect = document.querySelector('#product_category');
    const subcategorySelect = document.querySelector('#product_subcategory');
    
    if (categorySelect && subcategorySelect) {
        // Hide irrelevant subcategories
        function updateSubcategories() {
            const selectedCategory = categorySelect.options[categorySelect.selectedIndex];
            const selectedCategoryName = selectedCategory ? selectedCategory.text : '';
            
            // Enable/disable options based on category
            Array.from(subcategorySelect.options).forEach(option => {
                const optgroup = option.parentElement;
                if (optgroup.tagName === 'OPTGROUP') {
                    // If this option is in an optgroup, show/hide based on category match
                    option.style.display = (optgroup.label === selectedCategoryName || !selectedCategoryName) ? '' : 'none';
                }
            });

            // Reset subcategory selection if it's not in the current category
            const currentOptgroup = Array.from(subcategorySelect.selectedOptions).some(option => 
                option.parentElement.tagName === 'OPTGROUP' && 
                option.parentElement.label === selectedCategoryName
            );
            
            if (!currentOptgroup) {
                subcategorySelect.value = '';
            }

            // Disable subcategory select if no category is selected
            subcategorySelect.disabled = !selectedCategoryName;
        }

        // Initial setup
        updateSubcategories();

        // Add event listener for category changes
        categorySelect.addEventListener('change', updateSubcategories);
    }
});