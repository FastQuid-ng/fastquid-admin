        <?php
            $currentPage = basename($_SERVER['PHP_SELF'], ".php");
            $settingsSection = in_array($currentPage, ['profile', 'security', 'email-templates']);
        ?>
        <nav class="flex-none navbar navbar-vertical navbar-expand-lg navbar-light bg-transparent show vh-lg-100 px-0 py-2" id="sidebar">
            <div class="container-fluid px-3 px-md-4 px-lg-6">
                <button class="navbar-toggler ms-n2" type="button" data-bs-toggle="collapse" data-bs-target="#sidebarCollapse" aria-controls="sidebarCollapse" aria-expanded="false" aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <a class="navbar-brand d-inline-block py-lg-1 mb-lg-5" href="dashboard">
                    <img src="./assets/img/logo-dark.svg" class="logo-dark h-rem-8 h-rem-md-10" alt="...">
                    <img src="./assets/img/logo-light.svg" class="logo-light h-rem-8 h-rem-md-10" alt="...">
                </a>
                <div class="navbar-user d-lg-none">
                    <div class="dropdown">
                        <a class="d-flex align-items-center" href="#" role="button" data-bs-toggle="dropdown" aria-haspopup="false" aria-expanded="false">
                            <div>
                                <div class="avatar avatar-sm text-bg-dark rounded-circle">
                                    <i class="bi bi-person-fill"></i>
                                </div>
                            </div>
                            <div class="d-none d-sm-block ms-3"><span class="h6"><?= $firstName ?></span></div>
                            <div class="d-none d-md-block ms-md-2"><i class="bi bi-chevron-down text-muted text-xs"></i></div>
                        </a>
                        <div class="dropdown-menu dropdown-menu-end">
                            <div class="dropdown-header">
                                <span class="d-block text-sm text-muted mb-1">Signed in as</span>
                                <span class="d-block text-heading fw-semibold"><?= $adminName ?></span>
                            </div>
                            <div class="dropdown-divider"></div>
                            <a class="dropdown-item" href="profile"><i class="bi bi-person me-3"></i>Profile</a>
                            <a class="dropdown-item" href="security"><i class="bi bi-gear me-3"></i>Security</a>
                            <a class="dropdown-item" href="email-templates"><i class="bi bi-envelope me-3"></i>Email Templates</a>
                            <div class="dropdown-divider"></div>
                            <a class="dropdown-item" href="logout"><i class="bi bi-power me-3"></i>Log Out</a>
                        </div>
                    </div>
                </div>

                <div class="collapse navbar-collapse overflow-x-hidden mt-10" id="sidebarCollapse">
                    <ul class="navbar-nav">
                        <li class="nav-item my-1">
                            <a class="nav-link d-flex align-items-center rounded-pill <?= ($currentPage === 'dashboard') ? 'active' : '' ?>" href="dashboard">
                                <i class="bi bi-grid-1x2-fill"></i> <span>Dashboard</span>
                            </a>
                        </li>

                        <li class="nav-item my-1 mt-3">
                            <a class="nav-link d-flex align-items-center rounded-pill <?= (in_array($currentPage, ['users', 'user-detail'])) ? 'active' : '' ?>" href="users">
                                <i class="bi bi-people-fill"></i> <span>Users</span>
                            </a>
                        </li>

                        <li class="nav-item my-1 mt-3">
                            <a class="nav-link d-flex align-items-center rounded-pill <?= (in_array($currentPage, ['loans', 'loan-detail'])) ? 'active' : '' ?>" href="loans">
                                <i class="bi bi-currency-exchange"></i> <span>Loans</span>
                            </a>
                        </li>

                        <li class="nav-item my-1 mt-3">
                            <a class="nav-link d-flex align-items-center rounded-pill <?= ($currentPage === 'loan-types') ? 'active' : '' ?>" href="loan-types">
                                <i class="bi bi-tags-fill"></i> <span>Loan Types</span>
                            </a>
                        </li>

                        <li class="nav-item my-1 mt-3">
                            <a class="nav-link d-flex align-items-center rounded-pill <?= ($currentPage === 'repayments') ? 'active' : '' ?>" href="repayments">
                                <i class="bi bi-calendar-check-fill"></i> <span>Repayments</span>
                            </a>
                        </li>

                        <li class="nav-item my-1 mt-3">
                            <a class="nav-link d-flex align-items-center rounded-pill <?= ($currentPage === 'payment-proofs') ? 'active' : '' ?>" href="payment-proofs">
                                <i class="bi bi-receipt"></i> <span>Payment Proofs</span>
                            </a>
                        </li>

                        <li class="nav-item my-1 mt-3">
                            <a class="nav-link d-flex align-items-center rounded-pill <?= (in_array($currentPage, ['tickets', 'view-ticket'])) ? 'active' : '' ?>" href="tickets">
                                <i class="bi bi-chat-left-text-fill"></i> <span>Support Tickets</span>
                            </a>
                        </li>

                        <li class="nav-item my-1 mt-3">
                            <a class="nav-link d-flex align-items-center rounded-pill <?= $settingsSection ? '' : 'collapsed' ?>" href="#sidebarSettings" role="button"
                                data-bs-toggle="collapse" aria-expanded="<?= $settingsSection ? 'true' : 'false' ?>" aria-controls="sidebarSettings">
                                <i class="bi bi-gear-fill"></i> <span>Settings</span>
                            </a>
                            <div class="collapse <?= $settingsSection ? 'show' : '' ?>" id="sidebarSettings">
                                <ul class="nav nav-sm flex-column">
                                    <li class="nav-item">
                                        <a class="nav-link <?= ($currentPage === 'profile') ? 'active' : '' ?>" href="profile">Profile</a>
                                    </li>
                                    <li class="nav-item">
                                        <a class="nav-link <?= ($currentPage === 'security') ? 'active' : '' ?>" href="security">Security</a>
                                    </li>
                                    <li class="nav-item">
                                        <a class="nav-link <?= ($currentPage === 'email-templates') ? 'active' : '' ?>" href="email-templates">Email Templates</a>
                                    </li>
                                </ul>
                            </div>
                        </li>
                    </ul>

                    <div class="mt-auto"></div>

                    <div class="card bg-dark border-0 mt-5 mb-3">
                        <div class="card-body">
                            <div class="vstack gap-4">
                                <a href="logout" class="btn btn-sm btn-primary w-100">Log Out<i class="bi bi-power ms-2"></i></a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </nav>
