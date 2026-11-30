<div class="modal fade" id="paymentModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Complete payment</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="paymentOrderId">
                <div class="alert alert-light border mb-3">
                    Amount due <strong id="paymentDue" data-amount="0">₱0.00</strong>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="paymentMethod">Payment method</label>
                    <select class="form-select" id="paymentMethod">
                        <option value="cash">Cash</option>
                        <option value="gcash">GCash</option>
                        <option value="card">Card</option>
                        <option value="maya">Maya</option>
                    </select>
                </div>
                <div class="mb-3" id="cashGroup">
                    <label class="form-label" for="amountTendered">Amount tendered</label>
                    <input class="form-control" id="amountTendered" type="number" step="0.01" min="0">
                    <div class="form-text">Change: <strong id="changeDue">₱0.00</strong></div>
                </div>
                <div class="mb-3 d-none" id="referenceGroup">
                    <label class="form-label" for="paymentReference">Reference number</label>
                    <input class="form-control" id="paymentReference" maxlength="100" placeholder="Transaction / reference no.">
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-primary" id="finalizePayment" type="button">Finalize sale</button>
            </div>
        </div>
    </div>
</div>
