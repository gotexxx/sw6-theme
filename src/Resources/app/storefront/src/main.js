document.addEventListener('DOMContentLoaded', function() {
    const expandIcon = document.getElementById('product-detail-description-and-review-arrow-icon');
    if(expandIcon){
        expandIcon.addEventListener('click', function() {
            var wrapper = document.getElementById('product-info-wrapper');
            var arrowIcon = document.getElementById('arrow-icon-img');
            var firstItemImg = document.getElementById('first-product-info-container-img');
            var firstItemText = document.getElementById('first-product-info-container-text');
            if (wrapper.classList.contains('d-none')) {
                wrapper.classList.remove('d-none');
                wrapper.classList.add('d-flex');
                arrowIcon.classList.add('rotate-expand-icon');
                firstItemImg.classList.remove('alvi-fade');
                firstItemText.classList.remove('alvi-fade');
            } else {
                wrapper.classList.remove('d-flex');
                wrapper.classList.add('d-none');
                arrowIcon.classList.remove('rotate-expand-icon');
                firstItemImg.classList.add('alvi-fade');
                firstItemText.classList.add('alvi-fade');
            }
        });
    }
});

const PluginManager = window.PluginManager;
PluginManager.override('ListingSorting', () => import('./alvi-listing-sorting.plugin'), '[data-listing-sorting]');