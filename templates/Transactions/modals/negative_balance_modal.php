<!-- Negative Balance Warning Modal -->
<div class="modal fade" id="negativeBalanceModal" tabindex="-1" aria-labelledby="negativeBalanceModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="negativeBalanceModalLabel">Warning: Negative Balance</h5>
      </div>
      <div class="modal-body">
        <p>This transaction will result in a negative balance. Do you want to continue?</p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" id="negativeCancelBtn" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-danger" id="negativeContinueBtn">Continue</button>
      </div>
    </div>
  </div>
</div>