
/* ==========================================
   SCHOOL EVENT MANAGEMENT SYSTEM
   MAIN JAVASCRIPT
========================================== */

document.addEventListener('DOMContentLoaded', function () {

    // ======================================
    // 1. MOBILE SIDEBAR
    // ======================================

    const menuToggle = document.getElementById('menuToggle');

    // Support both main content class names.
    const portalContent = document.querySelector(
        '.portal-content, .main-content'
    );

    if (menuToggle && portalContent) {

        menuToggle.addEventListener('click', function () {

            portalContent.classList.toggle('sidebar-open');

            const isOpen = portalContent.classList.contains('sidebar-open');

            menuToggle.setAttribute('aria-expanded', isOpen);

        });

    }


    // CLOSE SIDEBAR WHEN CLICKING OUTSIDE

    document.addEventListener('click', function (event) {

        if (!portalContent || !menuToggle) {
            return;
        }

        const sidebar = document.getElementById('portalSidebar');

        if (!sidebar) {
            return;
        }

        const isMobile = window.innerWidth <= 768;

        if (
            isMobile &&
            portalContent.classList.contains('sidebar-open') &&
            !sidebar.contains(event.target) &&
            !menuToggle.contains(event.target)
        ) {

            portalContent.classList.remove('sidebar-open');

            menuToggle.setAttribute('aria-expanded', 'false');

        }

    });


    // RESET SIDEBAR ON DESKTOP

    window.addEventListener('resize', function () {

        if (window.innerWidth > 768 && portalContent) {

            portalContent.classList.remove('sidebar-open');

            if (menuToggle) {
                menuToggle.setAttribute('aria-expanded', 'false');
            }

        }

    });


    // ======================================
    // 2. PASSWORD VISIBILITY
    // ======================================

    const passwordToggles = document.querySelectorAll(
        '[data-password-toggle]'
    );

    passwordToggles.forEach(function (button) {

        button.addEventListener('click', function () {

            const inputId = button.dataset.passwordToggle;

            const passwordInput = document.getElementById(inputId);

            if (!passwordInput) {
                return;
            }

            const icon = button.querySelector('i');

            const isPassword = passwordInput.type === 'password';

            passwordInput.type = isPassword ? 'text' : 'password';

            if (icon) {

                icon.classList.toggle('fa-eye', !isPassword);

                icon.classList.toggle('fa-eye-slash', isPassword);

            }

            button.setAttribute(
                'aria-label',
                isPassword ? 'Hide password' : 'Show password'
            );

        });

    });


    // ======================================
    // 3. AUTHENTICATION MESSAGE
    // ======================================

    const authToast = document.getElementById('authToast');

    let toastTimer;

    function showAuthMessage(message) {

        if (!authToast) {
            alert(message);
            return;
        }

        authToast.textContent = message;

        authToast.classList.add('show');

        clearTimeout(toastTimer);

        toastTimer = setTimeout(function () {

            authToast.classList.remove('show');

        }, 3500);

    }


    // ======================================
    // 4. AUTHENTICATION FORM VALIDATION
    // ======================================

    const authForms = document.querySelectorAll('[data-auth-form]');

    authForms.forEach(function (form) {

        form.addEventListener('submit', function (event) {

            event.preventDefault();

            // STUDENT REGISTRATION PASSWORD CHECK

            const password = form.querySelector(
                '[name="password"]'
            );

            const confirmPassword = form.querySelector(
                '[name="confirm_password"]'
            );

            if (password && confirmPassword) {

                if (password.value !== confirmPassword.value) {

                    showAuthMessage(
                        'Your passwords do not match. Please try again.'
                    );

                    confirmPassword.focus();

                    return;

                }

                if (password.value.length < 8) {

                    showAuthMessage(
                        'Your password must contain at least 8 characters.'
                    );

                    password.focus();

                    return;

                }

            }

            // UI-ONLY NOTICE

            showAuthMessage(
                'Your form is valid. Account processing will be connected in the Business Logic Layer.'
            );

        });

    });


});
