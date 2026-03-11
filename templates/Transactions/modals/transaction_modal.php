<!-- ================= BOOTSTRAP MODAL ================= -->
<div class="modal fade" id="transactionModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title" id="modalTitle">Add Entry</h4>
            </div>
            
            <div class="modal-body">
                <div class="form-group">
                    <label>Transaction Type</label>
                    <div class="toggle-switch">
                        <input type="checkbox" id="transactionTypeSwitch">
                        <label for="transactionTypeSwitch">
                            <span class="toggle-text cashin-text">Cash In</span>
                            <span class="toggle-text cashout-text">Cash Out</span>
                            <span class="toggle-handle"></span>
                        </label>
                    </div>
                </div>

                <div class="form-group">
                    <label>Category</label>
                    <select id="transactionCategory" class="form-control select2-dropdown">
                        <option value="">Select Category</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat->id ?>" data-type="<?= $cat->type ?>">
                                <?= h($cat->name) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Amount</label>
                    <input type="text" id="transactionAmount" class="form-control required-field" inputmode="numeric" pattern="[0-9]*">
                    <small class="error-text">This field is mandatory</small>
                </div>

                <!-- Transaction Date & Time -->
                <div class="form-group">
                    <label for="transactionDateTime">Date & Time</label>
                    <input type="text" id="transactionDateTime" class="js-datetime-picker form-control" placeholder="Select date & time">
                </div>

                <div class="form-group">
                    <label>Remarks</label>
                    <input type="text" id="transactionRemarks" class="form-control required-field">
                    <small class="error-text">This field is mandatory</small>
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" id="saveTransaction">Save</button>
            </div>
        </div>
    </div>
</div>