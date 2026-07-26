<div class="modal fade" id="loanTypeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header border-0 mb-0">
                <h5 class="modal-title" id="loanTypeModalTitle">Add Loan Type</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body mt-0">
                <form id="loanTypeForm">
                    <input type="hidden" name="loan_type_id" id="loanTypeId" value="">
                    <div class="row g-4">
                        <div class="col-12">
                            <label class="form-label">Name</label>
                            <input type="text" class="form-control" name="name" id="loanTypeName" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Interest Rate (% monthly)</label>
                            <input type="number" step="0.01" min="0" class="form-control" name="interest_rate" id="loanTypeRate" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Status</label>
                            <select class="form-select" name="status" id="loanTypeStatus">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" id="loanTypeDescription" rows="2"></textarea>
                        </div>
                    </div>
                    <div class="mt-6 text-end">
                        <button type="submit" class="btn btn-primary" id="btnSaveLoanType">Save</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener("DOMContentLoaded", function () {
        const modalEl = document.getElementById('loanTypeModal');
        const titleEl = document.getElementById('loanTypeModalTitle');
        const idField = document.getElementById('loanTypeId');
        const nameField = document.getElementById('loanTypeName');
        const rateField = document.getElementById('loanTypeRate');
        const statusField = document.getElementById('loanTypeStatus');
        const descField = document.getElementById('loanTypeDescription');
        const form = document.getElementById('loanTypeForm');
        const btn = document.getElementById('btnSaveLoanType');
        const notyf = window._adminNotyf || new Notyf({ duration: 4000, position: { x: 'right', y: 'top' } });

        document.getElementById('btnAddLoanType')?.addEventListener('click', function () {
            titleEl.textContent = 'Add Loan Type';
            form.reset();
            idField.value = '';
        });

        document.querySelectorAll('.btn-edit-loan-type').forEach(function (el) {
            el.addEventListener('click', function () {
                titleEl.textContent = 'Edit Loan Type';
                idField.value = el.dataset.id;
                nameField.value = el.dataset.name;
                rateField.value = el.dataset.rate;
                statusField.value = el.dataset.status;
                descField.value = el.dataset.description;
            });
        });

        form.addEventListener('submit', async function (e) {
            e.preventDefault();
            btn.disabled = true;
            btn.innerHTML = `<span class="spinner-border spinner-border-sm me-2"></span>Saving...`;

            const formData = new FormData(form);
            formData.append('csrf_token', document.querySelector('meta[name="csrf-token"]').content);

            const endpoint = idField.value ? './auth/update_loan_type_auth.php' : './auth/create_loan_type_auth.php';

            try {
                const res = await fetch(endpoint, { method: 'POST', body: formData });
                const data = await res.json();

                if (data.success) {
                    notyf.success(data.message || 'Loan type saved.');
                    setTimeout(() => window.location.reload(), 900);
                } else {
                    notyf.error(data.message || 'Unable to save loan type.');
                }
            } catch (err) {
                console.error(err);
                notyf.error('Something went wrong. Please try again.');
            } finally {
                btn.disabled = false;
                btn.textContent = 'Save';
            }
        });
    });
</script>
