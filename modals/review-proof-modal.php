<div class="modal fade" id="reviewProofModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header border-0 mb-0">
                <h5 class="modal-title">Review Payment Proof</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body mt-0">
                <form id="reviewProofForm">
                    <input type="hidden" name="proof_id" id="reviewProofId">
                    <div class="mb-4">
                        <label class="form-label">Link to Loan (optional)</label>
                        <select class="form-select" name="loan_application_id" id="reviewProofLoanSelect">
                            <option value="">— None —</option>
                        </select>
                    </div>
                    <div class="mb-4">
                        <label class="form-label">Remarks (optional)</label>
                        <textarea class="form-control" name="remarks" id="reviewProofRemarks" rows="2"></textarea>
                    </div>
                    <div class="hstack gap-2">
                        <button type="button" class="btn btn-success flex-fill" id="btnApproveProof">Approve</button>
                        <button type="button" class="btn btn-danger flex-fill" id="btnRejectProof">Reject</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener("DOMContentLoaded", function () {
        const idField = document.getElementById('reviewProofId');
        const loanSelect = document.getElementById('reviewProofLoanSelect');
        const remarksField = document.getElementById('reviewProofRemarks');
        const approveBtn = document.getElementById('btnApproveProof');
        const rejectBtn = document.getElementById('btnRejectProof');
        const modalEl = document.getElementById('reviewProofModal');
        const notyf = window._adminNotyf || new Notyf({ duration: 4000, position: { x: 'right', y: 'top' } });

        document.querySelectorAll('.btn-review-proof').forEach(function (btn) {
            btn.addEventListener('click', function () {
                idField.value = btn.dataset.id;
                remarksField.value = '';

                const userLoans = (window.loansByUser && window.loansByUser[btn.dataset.userId]) || [];
                loanSelect.innerHTML = '<option value="">— None —</option>';
                userLoans.forEach(function (loan) {
                    const amount = loan.selected_amount || loan.offer_amount || loan.loan_amount_requested;
                    const opt = document.createElement('option');
                    opt.value = loan.id;
                    opt.textContent = `Loan #${loan.reference || loan.id} · ₦${Number(amount).toLocaleString()} · ${loan.status}`;
                    loanSelect.appendChild(opt);
                });
                if (btn.dataset.loanId && btn.dataset.loanId !== '0') {
                    loanSelect.value = btn.dataset.loanId;
                }
            });
        });

        async function submitReview(decision) {
            const btn = decision === 'Approved' ? approveBtn : rejectBtn;
            const otherBtn = decision === 'Approved' ? rejectBtn : approveBtn;
            btn.disabled = true;
            otherBtn.disabled = true;
            const originalLabel = btn.textContent;
            btn.innerHTML = `<span class="spinner-border spinner-border-sm me-2"></span>Please wait...`;

            try {
                const res = await fetch('./auth/review_payment_proof_auth.php', {
                    method: 'POST',
                    body: new URLSearchParams({
                        proof_id: idField.value,
                        decision: decision,
                        loan_application_id: loanSelect.value,
                        remarks: remarksField.value,
                        csrf_token: document.querySelector('meta[name="csrf-token"]').content,
                    }),
                });
                const data = await res.json();

                if (data.success) {
                    notyf.success(data.message || 'Proof reviewed.');
                    setTimeout(() => window.location.reload(), 900);
                } else {
                    notyf.error(data.message || 'Unable to review proof.');
                }
            } catch (err) {
                console.error(err);
                notyf.error('Something went wrong. Please try again.');
            } finally {
                btn.disabled = false;
                otherBtn.disabled = false;
                btn.textContent = originalLabel;
            }
        }

        approveBtn.addEventListener('click', () => submitReview('Approved'));
        rejectBtn.addEventListener('click', () => submitReview('Rejected'));
    });
</script>
