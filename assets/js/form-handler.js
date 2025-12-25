(function($) {
    'use strict';

    /**
     * DoContact Form Handler
     */
    $(document).ready(function() {
        const $form = $('#docontact-form');
        const $messageDiv = $('#docontact-message');
        const $loading = $('#docontact-loading');
        const $submitBtn = $('#submit-btn');

        // Form submission
        $form.on('submit', function(e) {
            e.preventDefault();

            // Clear previous messages
            $messageDiv.hide().removeClass('success error').html('');
            clearAllErrors();

            // Validate form
            if (!validateForm()) {
                return;
            }

            // Show loading and remember start time so we can ensure minimum display duration
            $submitBtn.hide();
            // Ensure processing text is visible
            $loading.find('span').last().text('Processing...').show();
            $loading.show();
            const _loadingStart = Date.now();

            // Prepare form data
            const formData = {
                action: 'docontact_submit',
                nonce: doContactAjax.nonce,
                first_name: $('#first_name').val().trim(),
                last_name: $('#last_name').val().trim(),
                email: $('#email').val().trim(),
                phone: $('#phone').val().trim(),
                service: $('#service').val().trim(),
                message: $('#message').val()
            };

            // Send AJAX request
            $.ajax({
                type: 'POST',
                url: doContactAjax.ajaxurl,
                data: formData,
                dataType: 'json',
                success: function(response) {
                    // Ensure loading stays visible at least 3 second
                    const hideLoading = function() {
                        $loading.hide();
                        $submitBtn.show();
                    };

                    const _elapsed = Date.now() - _loadingStart;
                    if (_elapsed >= 3000) {
                        hideLoading();
                    } else {
                        setTimeout(hideLoading, 3000 - _elapsed);
                    }

                    if (response.success) {
                        // Redirect to thank you page
                        if (response.data.redirect) {
                            window.location.href = response.data.redirect;
                        } else {
                            $messageDiv.addClass('success').html(response.data.message).show();
                            $form[0].reset();
                        }
                    } else {
                        $messageDiv.addClass('error').html(response.data.message).show();
                    }
                },
                error: function() {
                    // Ensure loading stays visible at least 1 second
                    const hideLoadingErr = function() {
                        $loading.hide();
                        $submitBtn.show();
                    };

                    const _elapsedErr = Date.now() - _loadingStart;
                    if (_elapsedErr >= 3000) {
                        hideLoadingErr();
                    } else {
                        setTimeout(hideLoadingErr, 3000 - _elapsedErr);
                    }
                    $messageDiv.addClass('error').html('An error occurred. Please try again later.').show();
                }
            });
        });

        /**
         * Validate form fields
         */
        function validateForm() {
            let isValid = true;
            const firstName = $('#first_name').val().trim();
            const email = $('#email').val().trim();
            const phone = $('#phone').val().trim();
            const message = $('#message').val();

            // Validate first name
            if (!firstName) {
                showError('first_name', 'First name is required');
                isValid = false;
            }

            // Validate email
            if (!email) {
                showError('email', 'Email is required');
                isValid = false;
            } else if (!isValidEmail(email)) {
                showError('email', 'Please enter a valid email address');
                isValid = false;
            }

            // Validate phone
            if (!phone) {
                showError('phone', 'Phone number is required');
                isValid = false;
            } else if (!isValidPhone(phone)) {
                showError('phone', 'Please enter a valid phone number');
                isValid = false;
            }

            // Validate message length (max 600 characters)
            if (message && message.length > 600) {
                showError('message', 'Your message can be up to 600 characters (spaces and dots count)');
                isValid = false;
            }

            return isValid;
        }

        /**
         * Validate email format
         */
        function isValidEmail(email) {
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return emailRegex.test(email);
        }

        /**
         * Validate phone format
         */
        function isValidPhone(phone) {
            // Remove non-numeric characters except for spaces, hyphens, parentheses, and plus
            const cleanedPhone = phone.replace(/[^0-9+\-\s\(\)]/g, '');
            // Count digits
            const digitCount = cleanedPhone.replace(/\D/g, '').length;
            return digitCount >= 7;
        }

        /**
         * Show error message for a field
         */
        function showError(fieldName, message) {
            const $field = $('#' + fieldName);
            const $errorSpan = $('#error-' + fieldName);

            $field.addClass('error');
            $errorSpan.html(message);
        }

        /**
         * Clear all error messages
         */
        function clearAllErrors() {
            $('.docontact-input').removeClass('error');
            $('.error-message').html('');
        }

        /**
         * Real-time validation
         */
        $('#first_name').on('blur', function() {
            if (!$(this).val().trim()) {
                showError('first_name', 'First name is required');
            } else {
                $(this).removeClass('error');
                $('#error-first_name').html('');
            }
        });

        $('#email').on('blur', function() {
            const email = $(this).val().trim();
            if (!email) {
                showError('email', 'Email is required');
            } else if (!isValidEmail(email)) {
                showError('email', 'Please enter a valid email address');
            } else {
                $(this).removeClass('error');
                $('#error-email').html('');
            }
        });

        $('#phone').on('blur', function() {
            const phone = $(this).val().trim();
            if (!phone) {
                showError('phone', 'Phone number is required');
            } else if (!isValidPhone(phone)) {
                showError('phone', 'Please enter a valid phone number');
            } else {
                $(this).removeClass('error');
                $('#error-phone').html('');
            }
        });

        // Real-time character counter for message (count includes spaces and dots)
        $('#message').on('input', function() {
            const len = $(this).val().length;
            $('#message-count').text(len);
            if (len > 600) {
                showError('message', 'Your message can be up to 600 characters');
            } else {
                $(this).removeClass('error');
                $('#error-message').html('');
            }
        });
    });
})(jQuery);
