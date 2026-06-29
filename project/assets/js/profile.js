$(function () {
    const $form = $('#profileForm');
    const $alert = $('#profileAlert');
    const $saveButton = $('#profileButton');
    const $logoutButton = $('#logoutButton');
    const $loading = $('#profileLoading');
    const $developerBadge = $('#developerBadge');

    const sessionToken = localStorage.getItem('session_token');
    let hasLoadedRealData = false;

    function showAlert(type, message) {
        $alert
            .removeClass('d-none alert-success alert-danger')
            .addClass('alert-' + type)
            .text(message);
    }

    function setButtonLoading($button, isLoading) {
        $button.prop('disabled', isLoading);
        $button.find('.button-text').toggleClass('d-none', isLoading);
        $button.find('.spinner-border').toggleClass('d-none', !isLoading);
    }

    function protectedAjax(options) {
        return $.ajax($.extend(true, {}, options, {
            headers: {
                'X-Session-Token': sessionToken
            },
            dataType: 'json'
        })).fail(function (xhr) {
            if (xhr.status === 401) {
                localStorage.removeItem('session_token');
                window.location.href = 'login.html';
            }
        });
    }

    function updateProfilePreview(profile) {
        const fullName = profile.full_name || 'Suman Panigrahi';
        const initials = fullName
            .split(/\s+/)
            .filter(Boolean)
            .slice(0, 2)
            .map(function (namePart) {
                return namePart.charAt(0).toUpperCase();
            })
            .join('');

        $('#profileDisplayName').text(fullName);
        $('#profileInitials').text(initials || 'SP');

        // Show developer badge only when no real user data exists
        const isUsingDefaults = !profile.full_name || profile.full_name.trim() === '';
        $developerBadge.toggleClass('d-none', !isUsingDefaults);

        if (profile.profile_photo_url) {
            $('#profilePreview').attr('src', profile.profile_photo_url).removeClass('d-none');
            $('#profileInitials').addClass('d-none');
        } else {
            $('#profilePreview').attr('src', '').addClass('d-none');
            $('#profileInitials').removeClass('d-none');
        }
    }

    function fillProfileForm(profile) {
        $('#fullName').val(profile.full_name || '');
        $('#age').val(profile.age || '');
        $('#dateOfBirth').val(profile.date_of_birth || '');
        $('#contactNumber').val(profile.contact_number || '');
        $('#address').val(profile.address || '');
        $('#bio').val(profile.bio || '');
        $('#profilePhotoUrl').val(profile.profile_photo_url || '');
        
        // Track if we loaded real data
        hasLoadedRealData = !!(profile.full_name && profile.full_name.trim());
        
        updateProfilePreview(profile);
    }

    function loadProfile() {
        $loading.removeClass('d-none');
        $alert.addClass('d-none');

        protectedAjax({
            url: 'php/get_profile.php',
            method: 'GET'
        })
            .done(function (response) {
                if (response.success) {
                    fillProfileForm(response.profile || {});
                    return;
                }

                showAlert('danger', response.message || 'Unable to load profile.');
            })
            .fail(function (xhr) {
                if (xhr.status !== 401) {
                    const response = xhr.responseJSON || {};
                    showAlert('danger', response.message || 'Unable to load profile.');
                }
            })
            .always(function () {
                $loading.addClass('d-none');
            });
    }

    function validateForm() {
        const age = Number($('#age').val());
        const contactNumber = $('#contactNumber').val().trim();
        const dateOfBirth = $('#dateOfBirth').val();
        const profilePhotoUrl = $('#profilePhotoUrl').val().trim();
        let isValid = true;

        $form.find('.form-control').each(function () {
            const fieldIsValid = this.checkValidity();
            $(this).toggleClass('is-invalid', !fieldIsValid);
            isValid = isValid && fieldIsValid;
        });

        if (!Number.isInteger(age) || age < 1 || age > 120) {
            $('#age').addClass('is-invalid');
            isValid = false;
        }

        if (!/^[6-9][0-9]{9}$/.test(contactNumber)) {
            $('#contactNumber').addClass('is-invalid');
            isValid = false;
        }

        if (!dateOfBirth || new Date(dateOfBirth) > new Date()) {
            $('#dateOfBirth').addClass('is-invalid');
            isValid = false;
        }

        if (profilePhotoUrl !== '') {
            try {
                new URL(profilePhotoUrl);
            } catch (error) {
                $('#profilePhotoUrl').addClass('is-invalid');
                isValid = false;
            }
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

        setButtonLoading($saveButton, true);

        const profilePayload = {
            full_name: $('#fullName').val().trim(),
            age: $('#age').val(),
            date_of_birth: $('#dateOfBirth').val(),
            contact_number: $('#contactNumber').val().trim(),
            address: $('#address').val().trim(),
            bio: $('#bio').val().trim(),
            profile_photo_url: $('#profilePhotoUrl').val().trim()
        };

        protectedAjax({
            url: 'php/update_profile.php',
            method: 'POST',
            data: profilePayload
        })
            .done(function (response) {
                if (response.success) {
                    showAlert('success', response.message);
                    hasLoadedRealData = true;
                    $developerBadge.addClass('d-none');
                    updateProfilePreview(profilePayload);
                    return;
                }

                showAlert('danger', response.message || 'Unable to update profile.');
            })
            .fail(function (xhr) {
                if (xhr.status !== 401) {
                    const response = xhr.responseJSON || {};
                    showAlert('danger', response.message || 'Unable to update profile.');
                }
            })
            .always(function () {
                setButtonLoading($saveButton, false);
            });
    });

    $logoutButton.on('click', function () {
        setButtonLoading($logoutButton, true);

        protectedAjax({
            url: 'php/logout.php',
            method: 'POST'
        })
            .always(function () {
                localStorage.removeItem('session_token');
                window.location.href = 'login.html';
            });
    });

    $form.find('.form-control').on('input change', function () {
        $(this).removeClass('is-invalid');
    });

    loadProfile();
});
