<div class="modal fade" id="confirmActionModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header border-0 mb-0">
                <h5 class="modal-title" id="confirmActionTitle">Confirm Action</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center mt-0">
                <div><img src="./assets/img/caution.svg" width="130" alt=""></div>
                <div class="mb-5" id="confirmActionMessage">Are you sure?</div>
                <div class="mb-5 text-start d-none" id="confirmActionRemarksWrap">
                    <label class="form-label text-sm" for="confirmActionRemarks">Remarks (optional)</label>
                    <textarea class="form-control" id="confirmActionRemarks" rows="2"></textarea>
                </div>
                <button id="confirmActionBtn" class="btn btn-danger mb-5">Confirm</button>
            </div>
        </div>
    </div>
</div>

<script>
    // Generic confirm-and-POST helper reused across admin pages for status
    // changes / approvals / suspensions. Call window.confirmAction({...}) from
    // a page-specific click handler; on a successful response the page reloads
    // by default, or a custom onSuccess(data) callback can be supplied.
    document.addEventListener("DOMContentLoaded", function () {
        const modalEl = document.getElementById('confirmActionModal');
        const modal = new bootstrap.Modal(modalEl);
        const titleEl = document.getElementById('confirmActionTitle');
        const messageEl = document.getElementById('confirmActionMessage');
        const btn = document.getElementById('confirmActionBtn');
        const remarksWrap = document.getElementById('confirmActionRemarksWrap');
        const remarksInput = document.getElementById('confirmActionRemarks');
        let currentOptions = null;

        window.confirmAction = function (options) {
            currentOptions = Object.assign({
                title: 'Confirm Action',
                message: 'Are you sure you want to proceed?',
                endpoint: '',
                params: {},
                confirmLabel: 'Confirm',
                confirmClass: 'btn-danger',
                showRemarks: false,
                onSuccess: null,
            }, options);

            titleEl.textContent = currentOptions.title;
            messageEl.textContent = currentOptions.message;
            btn.textContent = currentOptions.confirmLabel;
            btn.className = 'btn mb-5 ' + currentOptions.confirmClass;
            remarksWrap.classList.toggle('d-none', !currentOptions.showRemarks);
            remarksInput.value = '';

            modal.show();
        };

        btn.addEventListener('click', async function () {
            if (!currentOptions) return;

            btn.disabled = true;
            const originalLabel = btn.textContent;
            btn.innerHTML = `<span class="spinner-border spinner-border-sm me-2"></span>Please wait...`;

            const notyf = window._adminNotyf || new Notyf({ duration: 4000, position: { x: 'right', y: 'top' } });

            const params = Object.assign({}, currentOptions.params, {
                csrf_token: document.querySelector('meta[name="csrf-token"]').content,
            });

            if (currentOptions.showRemarks) {
                params.remarks = remarksInput.value.trim();
            }

            try {
                const res = await fetch(currentOptions.endpoint, {
                    method: 'POST',
                    body: new URLSearchParams(params),
                });
                const data = await res.json();

                if (data.success) {
                    notyf.success(data.message || 'Done.');
                    modal.hide();
                    if (typeof currentOptions.onSuccess === 'function') {
                        currentOptions.onSuccess(data);
                    } else {
                        setTimeout(() => window.location.reload(), 900);
                    }
                } else {
                    notyf.error(data.message || 'Something went wrong.');
                }
            } catch (err) {
                console.error(err);
                notyf.error('Something went wrong. Please try again.');
            } finally {
                btn.disabled = false;
                btn.textContent = originalLabel;
            }
        });
    });
</script>
