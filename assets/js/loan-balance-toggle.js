document.addEventListener('DOMContentLoaded', function () {
    const toggleBtn = document.getElementById('toggle-balance');
    const balanceAmount = document.getElementById('balance-amount');
    const eyeIcon = document.getElementById('eye-icon');

    if (!toggleBtn || !balanceAmount || !eyeIcon) return;

    const actualBalance = balanceAmount.textContent.trim();

    // Check stored preference
    let isVisible = localStorage.getItem('showBalance') === 'true';

    // Initialize display based on saved preference
    if (!isVisible) {
        balanceAmount.textContent = '₦•••••••';
        eyeIcon.classList.remove('bi-eye');
        eyeIcon.classList.add('bi-eye-slash');
    }

    toggleBtn.addEventListener('click', function () {
        isVisible = !isVisible;
        if (isVisible) {
            balanceAmount.textContent = actualBalance;
            eyeIcon.classList.remove('bi-eye-slash');
            eyeIcon.classList.add('bi-eye');
        } else {
            balanceAmount.textContent = '₦•••••••';
            eyeIcon.classList.remove('bi-eye');
            eyeIcon.classList.add('bi-eye-slash');
        }

        // Save preference
        localStorage.setItem('showBalance', isVisible);
    });
});
