<!-- Delete Cashbook Confirmation Modal -->
<div class="modal fade" id="deleteCashbookModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <div class="modal-header bg-danger">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Delete Cashbook</h4>
            </div>
            
            <div class="modal-body">
                <input type="hidden" id="deleteCashbookId">
                <p class="text-center">
                    <i class="icon-warning2 text-danger" style="font-size: 48px;"></i>
                </p>
                <p class="text-center">
                    Are you sure you want to delete <strong id="deleteCashbookName"></strong>?
                </p>
                <p class="text-center text-danger">
                    <small>All transactions under this cashbook will be permanently removed.</small>
                </p>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" id="confirmDeleteCashbookBtn">Delete Permanently</button>
            </div>
        </div>
    </div>
</div>