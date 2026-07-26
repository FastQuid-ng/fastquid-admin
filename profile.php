<?php
$pageTitle = 'profile';
include "./components/header.php";
require_once __DIR__ . '/config/db.php';

$stmt = $pdo->prepare("SELECT * FROM admins WHERE id = ? LIMIT 1");
$stmt->execute([$admin['id']]);
$me = $stmt->fetch(PDO::FETCH_ASSOC);
?>
    <div class="d-flex flex-column flex-lg-row h-lg-100 gap-1">
        <?php include "./components/side-nav.php"; ?>

        <div class="flex-lg-fill overflow-x-auto ps-lg-1 vstack vh-lg-100 position-relative">
            <?php include "./components/top-nav.php"; ?>
            <div class="flex-fill overflow-y-lg-auto scrollbar bg-body rounded-top-4 rounded-top-start-lg-4 rounded-top-end-lg-0 border-top border-lg shadow-2">
                <main class="container-fluid px-3 py-5 p-lg-6 p-xxl-8">
                    <header class="border-bottom mb-10">
                        <div class="row align-items-center">
                            <div class="col-sm-6 col-12">
                                <h1 class="ls-tight">Profile</h1>
                            </div>
                        </div>
                    </header>

                    <div class="row g-6">
                        <div class="col-xxl-6">
                            <div class="card">
                                <div class="card-body">
                                    <h5 class="mb-4">Account Details</h5>
                                    <form id="profileForm">
                                        <div class="row g-4">
                                            <div class="col-12">
                                                <label class="form-label">Full Name</label>
                                                <input type="text" class="form-control" name="name" value="<?= htmlspecialchars($me['name']) ?>" required>
                                            </div>
                                            <div class="col-12">
                                                <label class="form-label">Email</label>
                                                <input type="email" class="form-control" name="email" value="<?= htmlspecialchars($me['email']) ?>" required>
                                            </div>
                                            <div class="col-12">
                                                <label class="form-label">Role</label>
                                                <input type="text" class="form-control text-capitalize" value="<?= htmlspecialchars(str_replace('_', ' ', $me['role'])) ?>" disabled>
                                            </div>
                                        </div>
                                        <div class="mt-6 text-end">
                                            <button type="submit" class="btn btn-primary" id="btnSaveProfile">Save Changes</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </main>
            </div>
        </div>
    </div>

    <script src="./assets/js/main.js"></script>
    <script src="./assets/js/switcher.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/notyf@3/notyf.min.js"></script>
    <script>
        document.addEventListener("DOMContentLoaded", function () {
            const notyf = new Notyf({ duration: 4000, position: { x: 'right', y: 'top' } });
            const form = document.getElementById('profileForm');
            const btn = document.getElementById('btnSaveProfile');

            form.addEventListener('submit', async function (e) {
                e.preventDefault();
                btn.disabled = true;
                btn.innerHTML = `<span class="spinner-border spinner-border-sm me-2"></span>Saving...`;

                const formData = new FormData(form);
                formData.append('csrf_token', document.querySelector('meta[name="csrf-token"]').content);

                try {
                    const res = await fetch('./auth/update_admin_profile_auth.php', { method: 'POST', body: formData });
                    const data = await res.json();

                    if (data.success) {
                        notyf.success(data.message || 'Profile updated.');
                        setTimeout(() => window.location.reload(), 900);
                    } else {
                        notyf.error(data.message || 'Unable to update profile.');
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
</body>
</html>
