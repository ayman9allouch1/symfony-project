document.addEventListener('DOMContentLoaded', function() {
    // Handle delete product buttons
    document.querySelectorAll('.delete-product').forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            const productId = this.getAttribute('data-id');
            const productName = this.getAttribute('data-name');
            
            // Create modal HTML
            const modalHTML = `
                <div class="modal fade" id="deleteProductModal" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header bg-danger text-white">
                                <h5 class="modal-title">Confirm Deletion</h5>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                <p>Are you sure you want to delete the product <strong>${productName}</strong>?</p>
                                <p class="text-danger"><i class="bi bi-exclamation-triangle"></i> This action cannot be undone.</p>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                <button type="button" class="btn btn-danger" id="confirmDelete">Delete</button>
                            </div>
                        </div>
                    </div>
                </div>`;
            
            // Add modal to body
            document.body.insertAdjacentHTML('beforeend', modalHTML);
            
            // Show the modal
            const modal = new bootstrap.Modal(document.getElementById('deleteProductModal'));
            modal.show();
            
            // Handle confirm delete
            document.getElementById('confirmDelete').addEventListener('click', function() {
                document.getElementById(`delete-form-${productId}`).submit();
            });
            
            // Clean up modal after close
            document.getElementById('deleteProductModal').addEventListener('hidden.bs.modal', function() {
                this.remove();
            });
        });
    });
});
