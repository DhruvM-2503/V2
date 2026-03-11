<!-- Import Preview Modal -->
<div class="modal fade" id="importPreviewModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">

            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Transaction Import Preview</h4>
            </div>

            <div class="modal-body">
                <div id="importPreviewSummary" class="mb-10"></div>

                <table class="table table-bordered table-striped" id="importPreviewTable">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Type</th>
                            <th>Amount</th>
                            <th>Remarks</th>
                            <th>Entry By</th>
                            <th>Errors</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">
                    Cancel
                </button>
                <button type="button" class="btn btn-primary" id="confirmPreviewImport">
                    Confirm Import
                </button>
            </div>

        </div>
    </div>
</div>