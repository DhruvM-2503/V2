<!-- Import Transactions Modal -->
<div class="modal fade" id="importTransactionsModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-md">
        <div class="modal-content">

            <!-- Modal Header -->
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
                <h4 class="modal-title">Import Transactions</h4>
            </div>

            <!-- Modal Body -->
            <div class="modal-body">

                <!-- Selected Cashbook -->
                <div class="form-group">
                    <label>Selected Cashbook</label>
                    <input type="text"
                           class="form-control"
                           id="importCashbookName"
                           readonly>
                </div>

                <!-- File Upload -->
                <div class="form-group">
                    <label>Upload CSV File</label>
                    <input type="file"
                           class="form-control"
                           id="importFile"
                           accept=".csv">
                    <p class="help-block">
                        <i class="icon-info3"></i> Supported format: <strong>CSV only</strong>
                    </p>
                </div>
                
                <!-- CSV Format Guide -->
                <div class="well well-sm" style="margin-top: 20px; background: #f9f9f9;">
                    <div class="help-block" style="margin-bottom: 10px;">
                        <i class="icon-info3"></i> Below is the formatted CSV template. Download it, make changes, and re-upload.
                    </div>
                    
                    <div class="alert alert-warning" style="margin-bottom: 15px; padding: 10px;">
                        <i class="icon-warning"></i> 
                        <strong>Important:</strong>
                        <ul style="margin-top: 5px; margin-bottom: 0; padding-left: 20px;">
                            <li>Use only <strong>current or past dates</strong> in Date column</li>
                            <li>Use only <strong>current or past times</strong> in Time column (no future time)</li>
                            <li>In "Entry By" column, add your <strong>username</strong></li>
                        </ul>
                    </div>
                    
                    <div class="text-center">
                        <a href="<?= $this->Url->build(['action' => 'downloadCsvTemplate']) ?>" 
                           class="btn btn-info btn-sm" 
                           id="downloadCsvTemplate">
                            <i class="icon-file-text2"></i> Download CSV Template
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>