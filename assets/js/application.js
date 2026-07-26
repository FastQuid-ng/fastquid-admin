document.addEventListener("DOMContentLoaded", () => {
    // === NOTYF INITIALIZATION ===
    const notyf = window.notyf || (typeof Notyf !== 'undefined' ? new Notyf() : {
        success: (message) => console.log(`SUCCESS: ${message}`),
        error: (message) => console.error(`ERROR: ${message}`)
    });

    // === 1. DOM Element Selection ===
    const form = document.getElementById('registerForm');
    const steps = document.querySelectorAll('.form-step');
    const progressSteps = document.querySelectorAll('.progressbar .step');
    const nextButtons = document.querySelectorAll('.next-step');
    const prevButtons = document.querySelectorAll('.prev-step');
    const loanDurationContainer = document.getElementById('loanDurationContainer');
    const loanTypeSelect = document.getElementById('loanType');
    const employmentStatusSelect = document.getElementById('employmentStatus');

    // Step 2 elements
    const companyNameField = document.getElementById('companyNameField');
    const workEmailField = document.getElementById('workEmailField');
    const jobTitleField = document.getElementById('jobTitleField');
    const salaryAmountField = document.getElementById('salaryAmountField');
    const payDayField = document.getElementById('payDayField');

    // OTP elements
    const sendOtpButton = document.getElementById('sendOtpButton');
    const otpVerificationField = document.getElementById('otpVerificationField');
    const otpInput = document.getElementById('otpInput') || (otpVerificationField ? otpVerificationField.querySelector('input') : null);
    const verifyOtpButton = document.getElementById('button-addon2');

    // Step 3 elements
    const bankAccountRadios = document.querySelectorAll('input[name="bank_account_id"]');
    const accNameDisplay = document.getElementById('accName');
    const accNumberDisplay = document.getElementById('accNumber');
    const accBankDisplay = document.getElementById('accBank');

    let currentStep = 0;
    let isWorkEmailVerified = false;
    let requiredFieldsMap = {
        'Employee': [companyNameField, workEmailField, jobTitleField, salaryAmountField, payDayField],
        'Self employed': [salaryAmountField],
        'Employer': [companyNameField, workEmailField, jobTitleField, salaryAmountField, payDayField],
    };

    // --- Utility Functions ---
    function updateSteps() {
        steps.forEach((step, i) => {
            step.classList.toggle('active', i === currentStep);
        });

        progressSteps.forEach((step, i) => {
            step.classList.toggle('active', i === currentStep);
            step.classList.toggle('completed', i < currentStep);
        });
    }

    function validateStep(step) {
        const inputs = step.querySelectorAll('input:required, select:required, textarea:required');
        let valid = true;

        inputs.forEach(input => {
            const isVisible = input.closest('.col-sm-6') ? !input.closest('.col-sm-6').classList.contains('d-none') : true;
            if (isVisible && !input.checkValidity()) {
                input.reportValidity();
                valid = false;
            }
        });

        return valid;
    }

    // === 2. Dynamic Step 2 Fields ===
    function updateEmploymentFields() {
        const status = employmentStatusSelect.value;
        const requiredFields = requiredFieldsMap[status] || [];

        // Hide all Step 2 fields first
        document.querySelectorAll('.step2-field').forEach(field => {
            field.classList.add('d-none');
            field.querySelectorAll('input, select').forEach(input => input.required = false);
        });

        // Show and set required for selected fields
        requiredFields.forEach(field => {
            if (field) {
                field.classList.remove('d-none');
                field.querySelectorAll('input, select').forEach(input => input.required = true);
            }
        });

        // Special handling for OTP verification field
        if (workEmailField.classList.contains('d-none')) {
            otpVerificationField.classList.add('d-none');
        }

        // Reset OTP verification status if status changes
        isWorkEmailVerified = false;
    }

    employmentStatusSelect.addEventListener('change', updateEmploymentFields);
    updateEmploymentFields(); // Initial call

    // === 3. Dynamic Loan Duration ===
    const loanDurationsMap = JSON.parse('<?= json_encode($loanDurations) ?>') || {};  // Ensure PHP generates valid JSON

    loanTypeSelect.addEventListener('change', function() {
        const loanTypeId = this.value;
        const loanDurationSelect = document.getElementById('loanDuration');
        loanDurationSelect.innerHTML = '<option selected disabled value="">Select loan duration</option>';

        if (loanTypeId && loanDurationsMap[loanTypeId]) {
            loanDurationContainer.classList.remove('d-none');
            loanDurationsMap[loanTypeId].forEach(duration => {
                const option = document.createElement('option');
                option.value = duration.id; // Use duration ID for submission
                option.textContent = `${duration.duration_months} Months`;
                loanDurationSelect.appendChild(option);
            });
        } else {
            loanDurationContainer.classList.add('d-none');
        }
    });

    // === 4. Bank Account Selection ===
    bankAccountRadios.forEach(radio => {
        radio.addEventListener('change', function() {
            if (this.checked) {
                accNameDisplay.textContent = this.dataset.name;
                accNumberDisplay.textContent = this.dataset.number;
                accBankDisplay.textContent = this.dataset.bank;
            }
        });
    });

    // === 5. Step Navigation Handlers ===
    nextButtons.forEach(button => {
        button.addEventListener('click', () => {
            const currentFormStep = steps[currentStep];

            if (currentStep === 1) { // Specific validation for Step 2 (Employment/OTP)
                const status = employmentStatusSelect.value;
                const requiresWorkEmail = requiredFieldsMap[status] && requiredFieldsMap[status].includes(workEmailField);

                if (requiresWorkEmail && !isWorkEmailVerified) {
                    notyf.error('Please verify your work email with the OTP before proceeding.');
                    return;
                }
            }

            if (validateStep(currentFormStep)) {
                if (currentStep < steps.length - 1) {
                    currentStep++;
                    updateSteps();
                }

                if (currentStep === 3) {
                    // Simulating loan offer checking (Step 4 logic)
                    document.getElementById('loading-backdrop').classList.remove('d-none');
                    setTimeout(() => {
                        document.getElementById('loading-backdrop').classList.add('d-none');
                    }, 1500);
                }
            }
        });
    });

    prevButtons.forEach(button => {
        button.addEventListener('click', () => {
            if (currentStep > 0) {
                currentStep--;
                updateSteps();
            }
        });
    });

    // === 6. OTP Verification Logic ===
    sendOtpButton.addEventListener('click', async (e) => {
        e.preventDefault();

        const currentFormStep = steps[currentStep];
        if (!validateStep(currentFormStep)) return;

        const workEmailInput = workEmailField.querySelector('input');

        if (!workEmailInput.value) {
            notyf.error('Please enter your work email.');
            return;
        }

        const formData = new FormData(form);
        formData.append('work_email', workEmailInput.value);
        formData.append('bank_account_id', document.querySelector('input[name="bank_account_id"]:checked')?.value || 0);
        formData.append('csrf_token', document.querySelector('meta[name="csrf-token"]')?.content || '');

        sendOtpButton.disabled = true;
        sendOtpButton.textContent = 'Submitting & Sending OTP...';

        try {
            const response = await fetch('./auth/loan_application_auth.php', {
                method: 'POST',
                body: formData
            });
            const data = await response.json();

            if (data.success) {
                notyf.success(`Application submitted. OTP sent to your email! ${data.message}`);
                otpVerificationField.classList.remove('d-none');
            } else {
                notyf.error(data.message);
            }
        } catch (error) {
            notyf.error('Error submitting application or sending OTP. Check network connection.');
            console.error(error);
        }

        sendOtpButton.disabled = false;
        sendOtpButton.textContent = 'Send OTP';
    });

    verifyOtpButton.addEventListener('click', async () => {
        if (!otpInput || !otpInput.value) {
            notyf.error('Please enter the OTP.');
            return;
        }

        verifyOtpButton.disabled = true;
        verifyOtpButton.textContent = 'Verifying...';

        try {
            if (otpInput.value.length === 6) {
                notyf.success('OTP Verified! You may now proceed.');
                isWorkEmailVerified = true;
                verifyOtpButton.textContent = 'Verified!';
                otpVerificationField.classList.add('d-none');
            } else {
                notyf.error('Invalid OTP. Try again.');
                isWorkEmailVerified = false;
                otpInput.value = ''; // Reset input field
                verifyOtpButton.textContent = 'Verify';
            }
        } catch (error) {
            notyf.error('Verification Error.');
            console.error(error);
        } finally {
            verifyOtpButton.disabled = false;
        }
    });

    // Initialize state
    updateSteps();
});