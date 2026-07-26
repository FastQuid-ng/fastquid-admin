    document.addEventListener('DOMContentLoaded', function () {
        const steps = document.querySelectorAll('.form-step');
        let currentStep = 0;

        const employmentStatus = document.getElementById('employmentStatus');
        const step2Fields = document.querySelectorAll('.step2-field');
        const nextButtons = document.querySelectorAll('.next-step');
        
        const sendOtpButton = document.getElementById('sendOtpButton');
        const otpVerificationField = document.getElementById('otpVerificationField');
        
        // Initially hide the OTP verification field
        otpVerificationField.classList.add('d-none');
        
        // Hide the Next button initially if the "Unemployed" option is selected
        const nextButton = document.querySelector('.next-step');
        nextButton.classList.add('d-none');

        // Function to toggle visibility of step 2 fields based on employment status
        function updateStep2Fields() {
            if (employmentStatus.value === 'Unemployed') {
                step2Fields.forEach(field => {
                    field.classList.add('d-none'); // Hide fields
                    field.querySelectorAll('input, select').forEach(input => {
                        input.required = false; // Remove required validation
                    });
                });
                nextButton.classList.add('d-none'); // Hide Next button
            } else {
                step2Fields.forEach(field => {
                    field.classList.remove('d-none'); // Show fields
                    field.querySelectorAll('input, select').forEach(input => {
                        input.required = true; // Add required validation
                    });
                });
                nextButton.classList.remove('d-none'); // Show Next button
            }
        }

        // Show OTP field when "Send OTP" button is clicked
        sendOtpButton.addEventListener('click', function () {
            alert('OTP sent to your email!'); // Simulating OTP sent alert (replace with actual logic in production)
            
            // Show the OTP verification field
            otpVerificationField.classList.remove('d-none');
        });

        // Function to update the active step
        function updateSteps() {
            steps.forEach((step, i) => {
                step.classList.toggle('active', i === currentStep);
            });
        }

        // Validate the current step before moving to the next step
        function validateStep(step) {
            const inputs = step.querySelectorAll('input, select, textarea');
            let valid = true;

            inputs.forEach(input => {
                if (!input.checkValidity()) {
                    input.reportValidity(); // Show browser validation message
                    valid = false;
                }
            });

            return valid;
        }

        // Event listener for next step button
        nextButtons.forEach(btn => {
            btn.addEventListener('click', () => {
                const currentFormStep = steps[currentStep];

                // Validate current step before moving forward
                if (validateStep(currentFormStep) && currentStep < steps.length - 1) {
                    currentStep++;
                    updateSteps();
                }
            });
        });

        // Event listener for previous step button
        document.querySelectorAll('.prev-step').forEach(btn => {
            btn.addEventListener('click', () => {
                if (currentStep > 0) {
                    currentStep--;
                    updateSteps();
                }
            });
        });

        // Event listener for employment status change
        employmentStatus.addEventListener('change', function () {
            updateStep2Fields(); // Update visibility of step 2 based on employment status

            // Disable the Next button if validation fails or fields are hidden
            nextButtons.forEach(btn => {
                const currentFormStep = steps[currentStep];
                btn.disabled = !validateStep(currentFormStep) || btn.classList.contains('d-none');
            });
        });

        // Call updateStep2Fields initially to set the correct visibility for step 2
        updateStep2Fields();

        // Initialize the first step as active
        updateSteps();
    });




//Loan offer calculations
document.addEventListener('DOMContentLoaded', function () {
    const steps = document.querySelectorAll('.form-step');
    let currentStep = 0;

    const salaryAmountField = document.getElementById('salaryAmount');
    const loanAmountField = document.getElementById('loanAmount');
    const loanSlider = document.getElementById('loanSlider');
    const loanTypeSelect = document.getElementById('loanType');
    const loanDurationSelect = document.getElementById('loanDuration');
    const offerAmountDisplay = document.getElementById('offerAmount');
    const repaymentAmountDisplay = document.getElementById('repaymentAmount');
    const dueDateDisplay = document.getElementById('dueDate');
    const interestPercentDisplay = document.getElementById('interestPercent');
    const interestAmountDisplay = document.getElementById('interestAmount');
    
    const nextButtons = document.querySelectorAll('.next-step');

    const loanTypes = [
        { id: 1, name: "Personal Loan", interestRate: 0.1 }, // 10% interest
        { id: 2, name: "Education Loan", interestRate: 0.08 }, // 8% interest
        { id: 3, name: "Business Loan", interestRate: 0.12 }, // 12% interest
    ]; // Example loan types with interest rates

    // Set up initial loan amount slider and display
    loanSlider.addEventListener('input', function () {
        updateLoanOffer();
    });

    // Function to calculate loan offer and repayment amount
    function updateLoanOffer() {
        const salaryAmount = parseFloat(salaryAmountField.value);
        const loanTypeId = loanTypeSelect.value;
        const loanType = loanTypes.find(type => type.id == loanTypeId);
        const loanAmount = parseFloat(loanAmountField.value) || 0;
        const loanDuration = parseInt(loanDurationSelect.value) || 1; // Default to 1 month if not selected

        if (!salaryAmount || !loanType || !loanAmount) return;

        // Maximum loan amount: 50% of the salary
        const maxLoanAmount = salaryAmount * 0.5;
        loanSlider.max = maxLoanAmount;
        loanSlider.value = Math.min(loanSlider.value, maxLoanAmount);
        
        // Update the loan offer amount
        offerAmountDisplay.textContent = `₦${loanSlider.value.toFixed(2)}`;

        // Calculate interest and repayment
        const loan = parseFloat(loanSlider.value);
        const interestAmount = loan * loanType.interestRate;
        const repaymentAmount = loan + interestAmount;

        interestPercentDisplay.textContent = `${(loanType.interestRate * 100).toFixed(0)}%`;
        interestAmountDisplay.textContent = `₦${interestAmount.toFixed(2)}`;
        repaymentAmountDisplay.textContent = `₦${repaymentAmount.toFixed(2)}`;

        // Calculate the loan due date based on the selected duration
        const dueDate = new Date();
        dueDate.setMonth(dueDate.getMonth() + loanDuration);
        dueDateDisplay.textContent = dueDate.toLocaleDateString();
    }

    // When the loan type changes, we need to recalculate the loan offer
    loanTypeSelect.addEventListener('change', updateLoanOffer);
    loanDurationSelect.addEventListener('change', updateLoanOffer);

    // Function to update the active step
    function updateSteps() {
        steps.forEach((step, i) => {
            step.classList.toggle('active', i === currentStep);
        });
    }

    // Validate the current step before moving to the next step
    function validateStep(step) {
        const inputs = step.querySelectorAll('input, select, textarea');
        let valid = true;

        inputs.forEach(input => {
            if (!input.checkValidity()) {
                input.reportValidity(); // Show browser validation message
                valid = false;
            }
        });

        return valid;
    }

    // Event listener for next step button
    nextButtons.forEach(btn => {
        btn.addEventListener('click', () => {
            const currentFormStep = steps[currentStep];

            // Validate current step before moving forward
            if (validateStep(currentFormStep) && currentStep < steps.length - 1) {
                currentStep++;
                updateSteps();
            }
        });
    });

    // Event listener for previous step button
    document.querySelectorAll('.prev-step').forEach(btn => {
        btn.addEventListener('click', () => {
            if (currentStep > 0) {
                currentStep--;
                updateSteps();
            }
        });
    });

    // Initialize the first step as active
    updateSteps();
    updateLoanOffer(); // Initialize loan offer calculation
});