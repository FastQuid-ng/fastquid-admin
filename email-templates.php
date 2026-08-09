<?php
$pageTitle = 'email-templates';
include "./components/header.php";
require_once __DIR__ . '/config/db.php';

$templates = $pdo->query("SELECT * FROM email_templates ORDER BY category ASC, name ASC")->fetchAll(PDO::FETCH_ASSOC);

$templatesByCategory = [];
foreach ($templates as $t) {
    $templatesByCategory[$t['category']][] = $t;
}

$categoryIcons = [
    'Admin Account' => 'bi-shield-lock',
    'Loans'         => 'bi-cash-coin',
    'Support'       => 'bi-headset',
    'User Account'  => 'bi-person-circle',
];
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
                                <h1 class="ls-tight">Email Templates</h1>
                            </div>
                        </div>
                    </header>

                    <div class="row g-6 align-items-end justify-content-between mb-6">
                        <div class="col">
                            <h4 class="fw-semibold mb-1">Customize outbound emails</h4>
                            <p class="text-sm text-muted mb-0">Every email FastQuid sends &mdash; to admins and users &mdash; lives here. Edit the subject and body, then save. Changes apply to the next email sent.</p>
                        </div>
                    </div>

                    <?php if (empty($templates)): ?>
                        <div class="alert alert-warning">
                            No email templates found. Run <code>php database/seed_email_templates.php</code> to seed the default set.
                        </div>
                    <?php else: ?>
                    <style>
                        .email-template-nav-search {
                            padding: .75rem;
                            border-bottom: 1px solid var(--x-border-color);
                        }
                        .email-template-nav {
                            max-height: 75vh;
                            overflow-y: auto;
                        }
                        @media (max-width: 991.98px) {
                            .email-template-nav { max-height: 40vh; }
                        }
                        .email-template-nav-category {
                            position: sticky;
                            top: 0;
                            z-index: 1;
                            padding: .5rem .9rem;
                            font-size: .7rem;
                            font-weight: 600;
                            text-transform: uppercase;
                            letter-spacing: .04em;
                            color: var(--x-secondary-color);
                            background: var(--x-tertiary-bg);
                            border-bottom: 1px solid var(--x-border-color);
                        }
                        .email-template-nav-item {
                            display: block;
                            padding: .6rem .9rem .6rem calc(.9rem - 3px);
                            border-left: 3px solid transparent;
                            border-bottom: 1px solid var(--x-border-color-translucent);
                            text-decoration: none;
                            color: inherit;
                            transition: background-color .12s ease, border-color .12s ease;
                        }
                        .email-template-nav-item:hover {
                            background: var(--x-tertiary-bg);
                        }
                        .email-template-nav-item.active {
                            background: rgba(239, 44, 90, .08);
                            border-left-color: #ef2c5a;
                        }
                        .email-template-nav-item.active .email-template-nav-item-name {
                            color: #ef2c5a;
                        }
                        .email-template-nav-item-name {
                            font-size: .8125rem;
                            font-weight: 600;
                            white-space: nowrap;
                            overflow: hidden;
                            text-overflow: ellipsis;
                        }
                        .email-template-nav-item-subject {
                            font-size: .75rem;
                            color: var(--x-secondary-color);
                            white-space: nowrap;
                            overflow: hidden;
                            text-overflow: ellipsis;
                        }
                        .email-template-nav-empty {
                            padding: 1.5rem .9rem;
                            font-size: .8125rem;
                            color: var(--x-secondary-color);
                            text-align: center;
                        }
                    </style>
                    <div class="row g-6">
                        <div class="col-lg-4">
                            <div class="card">
                                <div class="email-template-nav-search">
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text bg-body-tertiary border-end-0"><i class="bi bi-search"></i></span>
                                        <input type="search" id="templateSearch" class="form-control border-start-0 ps-0" placeholder="Search templates&hellip;">
                                    </div>
                                </div>
                                <div class="card-body p-0">
                                    <div id="templateList" class="email-template-nav">
                                        <?php foreach ($templatesByCategory as $category => $items): ?>
                                            <div class="email-template-nav-group" data-category-group>
                                                <div class="email-template-nav-category">
                                                    <i class="bi <?= htmlspecialchars($categoryIcons[$category] ?? 'bi-envelope') ?> me-1"></i>
                                                    <?= htmlspecialchars($category) ?>
                                                </div>
                                                <?php foreach ($items as $t): ?>
                                                    <a href="#" class="email-template-nav-item template-list-item"
                                                        data-key="<?= htmlspecialchars($t['template_key'], ENT_QUOTES) ?>"
                                                        data-search="<?= htmlspecialchars(mb_strtolower($t['name'] . ' ' . $t['subject']), ENT_QUOTES) ?>">
                                                        <div class="email-template-nav-item-name"><?= htmlspecialchars($t['name']) ?></div>
                                                        <div class="email-template-nav-item-subject"><?= htmlspecialchars($t['subject']) ?></div>
                                                    </a>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endforeach; ?>
                                        <div class="email-template-nav-empty d-none" id="templateSearchEmpty">No templates match your search.</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-8">
                            <div class="card">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-start mb-4">
                                        <div>
                                            <h5 class="mb-1" id="editorName">&nbsp;</h5>
                                            <p class="text-sm text-muted mb-0" id="editorDescription"></p>
                                        </div>
                                        <span class="badge bg-body-secondary text-dark text-xs" id="editorUpdatedAt"></span>
                                    </div>

                                    <form id="templateForm">
                                        <input type="hidden" name="template_key" id="editorKey">

                                        <div class="mb-4">
                                            <label class="form-label">Subject</label>
                                            <input type="text" class="form-control" name="subject" id="editorSubject" required>
                                        </div>

                                        <div class="mb-2">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <label class="form-label mb-0">Body (HTML)</label>
                                                <div class="btn-group btn-group-sm" role="group">
                                                    <button type="button" class="btn btn-outline-secondary active" id="btnTabEdit">Edit</button>
                                                    <button type="button" class="btn btn-outline-secondary" id="btnTabPreview">Preview</button>
                                                </div>
                                            </div>
                                        </div>

                                        <textarea class="form-control" name="body_html" id="editorBody" rows="16" style="font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 13px;" required></textarea>
                                        <iframe id="editorPreview" class="d-none border rounded w-100" style="height: 420px; background: #fff;"></iframe>

                                        <div class="mt-2">
                                            <span class="text-xs text-muted">Available variables:</span>
                                            <span id="editorVariables"></span>
                                        </div>

                                        <div class="mt-6 text-end">
                                            <button type="submit" class="btn btn-primary" id="btnSaveTemplate">Save Changes</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </main>
            </div>
        </div>
    </div>

    <script type="application/json" id="templatesData"><?= json_encode($templates, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?></script>

    <script src="./assets/js/main.js"></script>
    <script src="./assets/js/switcher.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/notyf@3/notyf.min.js"></script>
    <script>
        document.addEventListener("DOMContentLoaded", function () {
            const notyf = new Notyf({ duration: 4000, position: { x: 'right', y: 'top' } });
            const dataEl = document.getElementById('templatesData');
            if (!dataEl) return;

            const templates = JSON.parse(dataEl.textContent);
            const byKey = {};
            templates.forEach(t => byKey[t.template_key] = t);

            // Realistic stand-ins for common {{tokens}} so the preview reads naturally;
            // anything not listed here falls back to a bracketed placeholder.
            const SAMPLE_VALUES = {
                name: 'Jane Doe', first_name: 'Jane',
                otp: '482913',
                reset_link: 'https://app.fastquid.ng/reset-password?token=sample',
                year: new Date().getFullYear(),
                time: 'Monday, 1st January 2026 at 10:00 AM',
                ip: '197.210.54.12', location: 'Lagos, Nigeria', device: 'Chrome on macOS',
                amount: '150,000.00', loan_type: 'Personal Loan', duration: '6 months',
                total_repayment: '175,000.00', status: 'disbursed',
                ticket_number: 'FQS-573947', ticket_subject: 'Unable to complete KYC',
                reply_message: 'Thanks for reaching out — this has been resolved on our end.',
                message: 'Thanks for reaching out — this has been resolved on our end.',
                repayment_table: '<tr><td style="padding:10px 12px;font-size:13px;">1</td><td style="padding:10px 12px;font-size:13px;">Feb 1, 2026</td><td style="padding:10px 12px;font-size:13px;text-align:right;">&#8358;29,166.67</td></tr>',
                bank_details_block: '<tr><td style="padding:4px 0;color:#666;">Bank Name</td><td style="padding:4px 0;text-align:right;font-weight:bold;">Access Bank</td></tr>',
            };

            function renderPreview(html) {
                return html.replace(/\{\{(\w+)\}\}/g, (match, key) => {
                    return key in SAMPLE_VALUES ? SAMPLE_VALUES[key] : `[${key}]`;
                });
            }

            const listItems = document.querySelectorAll('.template-list-item');
            const editorKey = document.getElementById('editorKey');
            const editorName = document.getElementById('editorName');
            const editorDescription = document.getElementById('editorDescription');
            const editorUpdatedAt = document.getElementById('editorUpdatedAt');
            const editorSubject = document.getElementById('editorSubject');
            const editorBody = document.getElementById('editorBody');
            const editorPreview = document.getElementById('editorPreview');
            const editorVariables = document.getElementById('editorVariables');
            const btnTabEdit = document.getElementById('btnTabEdit');
            const btnTabPreview = document.getElementById('btnTabPreview');
            const form = document.getElementById('templateForm');
            const btnSave = document.getElementById('btnSaveTemplate');

            function formatDate(iso) {
                if (!iso) return '';
                const d = new Date(iso.replace(' ', 'T'));
                if (isNaN(d)) return '';
                return 'Updated ' + d.toLocaleDateString(undefined, { year: 'numeric', month: 'short', day: 'numeric' });
            }

            function selectTemplate(key) {
                const t = byKey[key];
                if (!t) return;

                listItems.forEach(el => el.classList.toggle('active', el.dataset.key === key));

                editorKey.value = t.template_key;
                editorName.textContent = t.name;
                editorDescription.textContent = t.description || '';
                editorUpdatedAt.textContent = formatDate(t.updated_at);
                editorSubject.value = t.subject;
                editorBody.value = t.body_html;
                editorVariables.innerHTML = (t.variables || '').split(',').map(v => v.trim()).filter(Boolean)
                    .map(v => `<code class="text-xs me-1">{{${v}}}</code>`).join('');

                if (!editorPreview.classList.contains('d-none')) {
                    editorPreview.srcdoc = renderPreview(editorBody.value);
                }
            }

            listItems.forEach(el => {
                el.addEventListener('click', function (e) {
                    e.preventDefault();
                    selectTemplate(this.dataset.key);

                    // On stacked (mobile/tablet) layouts the editor sits below the
                    // nav list, so bring it into view once a template is picked.
                    if (window.innerWidth < 992) {
                        document.getElementById('editorName').scrollIntoView({ behavior: 'smooth', block: 'start' });
                    }
                });
            });

            const searchInput = document.getElementById('templateSearch');
            const searchEmpty = document.getElementById('templateSearchEmpty');
            const navGroups = document.querySelectorAll('[data-category-group]');

            searchInput.addEventListener('input', function () {
                const query = this.value.trim().toLowerCase();
                let anyVisible = false;

                navGroups.forEach(group => {
                    let groupHasMatch = false;
                    group.querySelectorAll('.template-list-item').forEach(item => {
                        const matches = !query || item.dataset.search.includes(query);
                        item.classList.toggle('d-none', !matches);
                        if (matches) groupHasMatch = true;
                    });
                    group.querySelector('.email-template-nav-category').classList.toggle('d-none', !groupHasMatch);
                    if (groupHasMatch) anyVisible = true;
                });

                searchEmpty.classList.toggle('d-none', anyVisible);
            });

            btnTabEdit.addEventListener('click', function () {
                btnTabEdit.classList.add('active');
                btnTabPreview.classList.remove('active');
                editorPreview.classList.add('d-none');
                editorBody.classList.remove('d-none');
            });

            btnTabPreview.addEventListener('click', function () {
                btnTabPreview.classList.add('active');
                btnTabEdit.classList.remove('active');
                editorBody.classList.add('d-none');
                editorPreview.classList.remove('d-none');
                editorPreview.srcdoc = renderPreview(editorBody.value);
            });

            form.addEventListener('submit', async function (e) {
                e.preventDefault();
                btnSave.disabled = true;
                btnSave.innerHTML = `<span class="spinner-border spinner-border-sm me-2"></span>Saving...`;

                const formData = new FormData(form);
                formData.append('csrf_token', document.querySelector('meta[name="csrf-token"]').content);

                try {
                    const res = await fetch('./auth/update_email_template_auth.php', { method: 'POST', body: formData });
                    const data = await res.json();

                    if (data.success) {
                        notyf.success(data.message || 'Template saved.');
                        const key = editorKey.value;
                        byKey[key].subject = editorSubject.value;
                        byKey[key].body_html = editorBody.value;
                        byKey[key].updated_at = data.updated_at;
                        editorUpdatedAt.textContent = formatDate(data.updated_at);
                        const listItem = document.querySelector(`.template-list-item[data-key="${key}"]`);
                        if (listItem) {
                            listItem.querySelector('.email-template-nav-item-subject').textContent = editorSubject.value;
                            listItem.dataset.search = (byKey[key].name + ' ' + editorSubject.value).toLowerCase();
                        }
                    } else {
                        notyf.error(data.message || 'Unable to save template.');
                    }
                } catch (err) {
                    console.error(err);
                    notyf.error('Something went wrong. Please try again.');
                } finally {
                    btnSave.disabled = false;
                    btnSave.textContent = 'Save Changes';
                }
            });

            // Deep-link support (?key=user_signup_otp), falling back to the first template.
            const params = new URLSearchParams(window.location.search);
            const initialKey = params.get('key') && byKey[params.get('key')] ? params.get('key') : templates[0].template_key;
            selectTemplate(initialKey);
        });
    </script>
</body>
</html>
