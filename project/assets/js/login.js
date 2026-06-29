$(function () {
    const $form = $('#loginForm');
    const $alert = $('#loginAlert');
    const $button = $('#loginButton');

    if (localStorage.getItem('session_token')) {
        window.location.href = 'profile.html';
        return;
    }

    function showAlert(type, message) {
        $alert
            .removeClass('d-none alert-success alert-danger')
            .addClass('alert-' + type)
            .text(message);
    }

    function setLoading(isLoading) {
        $button.prop('disabled', isLoading);
        $button.find('.button-text').toggleClass('d-none', isLoading);
        $button.find('.spinner-border').toggleClass('d-none', !isLoading);
    }

    function validateForm() {
        const email = $('#email').val().trim();
        const password = $('#password').val();
        let isValid = true;

        $form.find('.form-control').each(function () {
            const fieldIsValid = this.checkValidity();
            $(this).toggleClass('is-invalid', !fieldIsValid);
            isValid = isValid && fieldIsValid;
        });

        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            $('#email').addClass('is-invalid');
            isValid = false;
        }

        if (password.length < 8) {
            $('#password').addClass('is-invalid');
            isValid = false;
        }

        return isValid;
    }

    $form.on('submit', function (event) {
        event.preventDefault();
        $alert.addClass('d-none');

        if (!validateForm()) {
            showAlert('danger', 'Please correct the highlighted fields.');
            return;
        }

        setLoading(true);

        $.ajax({
            url: 'php/login.php',
            method: 'POST',
            dataType: 'json',
            data: {
                email: $('#email').val().trim(),
                password: $('#password').val()
            }
        })
            .done(function (response) {
                if (response.success && response.token) {
                    localStorage.setItem('session_token', response.token);
                    showAlert('success', response.message);
                    window.setTimeout(function () {
                        window.location.href = 'profile.html';
                    }, 500);
                    return;
                }

                showAlert('danger', response.message || 'Login failed.');
            })
            .fail(function (xhr) {
                const response = xhr.responseJSON || {};
                showAlert('danger', response.message || 'Login failed.');
            })
            .always(function () {
                setLoading(false);
            });
    });

    $form.find('.form-control').on('input', function () {
        $(this).removeClass('is-invalid');
    });
});
