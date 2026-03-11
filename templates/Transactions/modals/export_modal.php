<!-- Export Transactions Modal -->
<div class="modal fade" id="exportTransactionsModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-md">
        <div class="modal-content">

            <!-- Modal Header -->
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
                <h4 class="modal-title">Export Transactions</h4>
            </div>

            <!-- Modal Body -->
            <div class="modal-body">
                <!-- Selected Cashbook -->
                <div class="form-group">
                    <label>Selected Cashbook</label>
                    <input type="text"
                           class="form-control"
                           id="exportCashbookName"
                           disabled>
                </div>
                
                <!-- Export Information -->
                <div class="alert alert-info">
                    <i class="icon-info3"></i>
                    <strong>Export Information:</strong>
                    <ul class="mt-5 mb-5">
                        <li>Exports all non-deleted transactions</li>
                        <li>Uses same format as import template</li>
                        <li>Includes balance column</li>
                        <li>File will be downloaded in CSV format</li>
                    </ul>
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">
                    Cancel
                </button>
                <button type="button" class="btn btn-info" id="confirmExport">
                    <i class="icon-download"></i> Export Transactions
                </button>
            </div>
        </div>
    </div>
</div>