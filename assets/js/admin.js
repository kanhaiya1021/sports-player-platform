// Sports Player Platform Admin JavaScript
jQuery(document).ready(function($) {
    // Edit Ranking Category Modal
    $(document).on('click', '.spp-edit-category', function() {
        var categoryId = $(this).data('id');
        var categoryName = $(this).data('name');
        var categoryDescription = $(this).data('description');

        $('#edit-category-id').val(categoryId);
        $('#edit-category-name').val(categoryName);
        $('#edit-category-description').val(categoryDescription);

        $('#spp-edit-category-modal').prop('hidden', false);
    });

    $('#spp-close-modal, #spp-close-edit-modal').on('click', function() {
        $('#spp-edit-category-modal').prop('hidden', true);
    });

    // Close modal when clicking outside
    $(document).on('click', function(e) {
        if (e.target && e.target.id === 'spp-edit-category-modal') {
            $('#spp-edit-category-modal').prop('hidden', true);
        }
    });
});
