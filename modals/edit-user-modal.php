<div class="modal fade" id="editUserModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header border-0 mb-0">
                <h5 class="modal-title">Edit User</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body mt-0">
                <form id="editUserForm">
                    <input type="hidden" name="user_id" value="<?= (int) $user['id'] ?>">
                    <div class="row g-4">
                        <div class="col-md-6">
                            <label class="form-label">First Name</label>
                            <input type="text" class="form-control" name="first_name" value="<?= htmlspecialchars($user['first_name']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Last Name</label>
                            <input type="text" class="form-control" name="last_name" value="<?= htmlspecialchars($user['last_name']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Phone</label>
                            <input type="text" class="form-control" name="phone" value="<?= htmlspecialchars($user['phone'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Date of Birth</label>
                            <input type="date" class="form-control" name="date_of_birth" value="<?= htmlspecialchars($user['date_of_birth'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Gender</label>
                            <select class="form-select" name="gender">
                                <option value="" <?= empty($user['gender']) ? 'selected' : '' ?>>Not set</option>
                                <option value="Male" <?= $user['gender'] === 'Male' ? 'selected' : '' ?>>Male</option>
                                <option value="Female" <?= $user['gender'] === 'Female' ? 'selected' : '' ?>>Female</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Marital Status</label>
                            <input type="text" class="form-control" name="marital_status" value="<?= htmlspecialchars($user['marital_status'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">State</label>
                            <input type="text" class="form-control" name="state" value="<?= htmlspecialchars($user['state'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">LGA</label>
                            <input type="text" class="form-control" name="lga" value="<?= htmlspecialchars($user['lga'] ?? '') ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Residential Address</label>
                            <textarea class="form-control" name="residential_address" rows="2"><?= htmlspecialchars($user['residential_address'] ?? '') ?></textarea>
                        </div>
                    </div>
                    <div class="mt-6 text-end">
                        <button type="submit" class="btn btn-primary" id="btnSaveUser">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener("DOMContentLoaded", function () {
        const form = document.getElementById('editUserForm');
        const btn = document.getElementById('btnSaveUser');
        const notyf = window._adminNotyf || new Notyf({ duration: 4000, position: { x: 'right', y: 'top' } });

        form.addEventListener('submit', async function (e) {
            e.preventDefault();
            btn.disabled = true;
            btn.innerHTML = `<span class="spinner-border spinner-border-sm me-2"></span>Saving...`;

            const formData = new FormData(form);
            formData.append('csrf_token', document.querySelector('meta[name="csrf-token"]').content);

            try {
                const res = await fetch('./auth/update_user_profile_auth.php', { method: 'POST', body: formData });
                const data = await res.json();

                if (data.success) {
                    notyf.success(data.message || 'User updated.');
                    setTimeout(() => window.location.reload(), 900);
                } else {
                    notyf.error(data.message || 'Unable to update user.');
                }
            } catch (err) {
                console.error(err);
                notyf.error('Something went wrong. Please try again.');
            } finally {
                btn.disabled = false;
                btn.textContent = 'Save Changes';
            }
        });
    });
</script>
