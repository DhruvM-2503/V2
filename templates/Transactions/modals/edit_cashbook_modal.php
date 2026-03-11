<!-- Edit Cashbook Modal -->
<div class="modal fade" id="editCashbookModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Edit Cashbook</h4>
            </div>
            
            <div class="modal-body">
                <input type="hidden" id="editCashbookId">
                
                <div class="form-group">
                    <label>Cashbook Name <span class="text-danger">*</span></label>
                    <input type="text" id="editCashbookName" class="form-control" placeholder="Enter cashbook name">
                    <small class="error-text" id="editCashbookNameError" style="display:none; color:#d9534f;">Cashbook name is required</small>
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="updateCashbookBtn">Update Cashbook</button>
            </div>
        </div>
    </div>
</div>