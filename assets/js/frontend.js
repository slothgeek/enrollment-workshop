/**
 * Frontend JavaScript for Enrollment Workshop
 */

(function($) {
    'use strict';

    /**
     * Student Search Handler
     */
    var EWStudentSearch = {
        currentRequest: null,
        highlightedIndex: -1,

        init: function() {
            this.bindEvents();
        },

        bindEvents: function() {
            // Search button click
            $(document).on('click', '.ew-search-button', this.onSearchButtonClick.bind(this));

            // Enter key triggers search
            $(document).on('keydown', '.ew-student-search', this.onSearchKeydown.bind(this));

            // Select student from results
            $(document).on('click', '.ew-student-result-item', this.selectStudent.bind(this));

            // Clear selected student
            $(document).on('click', '.ew-clear-student', this.clearStudent.bind(this));

            // Close results when clicking outside
            $(document).on('click', function(e) {
                if (!$(e.target).closest('.ew-student-search-field').length) {
                    $('.ew-student-results').removeClass('ew-active');
                }
            });
        },

        onSearchButtonClick: function(e) {
            e.preventDefault();
            var $button = $(e.target).closest('.ew-search-button');
            var $field = $button.closest('.ew-student-search-field');
            var $input = $field.find('.ew-student-search');
            var searchTerm = $input.val();

            this.highlightedIndex = -1;
            this.performSearch($field, searchTerm);
        },

        onSearchKeydown: function(e) {
            var $input = $(e.target);
            var $field = $input.closest('.ew-student-search-field');
            var $results = $field.find('.ew-student-results');
            var $items = $results.find('.ew-student-result-item');

            switch (e.key) {
                case 'Enter':
                    e.preventDefault();
                    if ($results.hasClass('ew-active') && this.highlightedIndex >= 0 && $items.length > 0) {
                        $items.eq(this.highlightedIndex).trigger('click');
                    } else {
                        // Trigger search on Enter immediately
                        this.highlightedIndex = -1;
                        this.performSearch($field, $input.val());
                    }
                    break;

                case 'ArrowDown':
                    if ($results.hasClass('ew-active') && $items.length > 0) {
                        e.preventDefault();
                        this.highlightedIndex = Math.min(this.highlightedIndex + 1, $items.length - 1);
                        this.updateHighlight($items);
                    }
                    break;

                case 'ArrowUp':
                    if ($results.hasClass('ew-active') && $items.length > 0) {
                        e.preventDefault();
                        this.highlightedIndex = Math.max(this.highlightedIndex - 1, 0);
                        this.updateHighlight($items);
                    }
                    break;

                case 'Escape':
                    $results.removeClass('ew-active');
                    this.highlightedIndex = -1;
                    break;
            }
        },

        updateHighlight: function($items) {
            $items.removeClass('ew-highlighted');
            if (this.highlightedIndex >= 0) {
                var $highlighted = $items.eq(this.highlightedIndex);
                $highlighted.addClass('ew-highlighted');

                // Scroll into view if needed
                var $results = $highlighted.closest('.ew-student-results');
                var itemTop = $highlighted.position().top;
                var itemBottom = itemTop + $highlighted.outerHeight();
                var resultsHeight = $results.height();

                if (itemBottom > resultsHeight) {
                    $results.scrollTop($results.scrollTop() + itemBottom - resultsHeight);
                } else if (itemTop < 0) {
                    $results.scrollTop($results.scrollTop() + itemTop);
                }
            }
        },

        performSearch: function($field, searchTerm) {
            var $results = $field.find('.ew-student-results');
            var $wrapper = $field.closest('.ew-enrollment-wrapper');
            var enrollmentId = $wrapper.data('enrollment-id');

            // Cancel previous request if still in progress
            if (this.currentRequest && this.currentRequest.readyState !== 4) {
                this.currentRequest.abort();
                this.currentRequest = null;
            }

            // Show loading
            $results.html('<div class="ew-student-results-loading">' + ew_ajax.strings.loading + '</div>');
            $results.addClass('ew-active');

            // Perform AJAX search
            this.currentRequest = $.ajax({
                url: ew_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'ew_search_students',
                    nonce: ew_ajax.nonce,
                    enrollment_id: enrollmentId,
                    search: searchTerm
                },
                success: function(response) {
                    if (response.success && response.data.students) {
                        EWStudentSearch.renderResults($results, response.data.students);
                    } else {
                        $results.html('<div class="ew-student-results-empty">' + ew_ajax.strings.no_results + '</div>');
                    }
                },
                error: function(xhr, status) {
                    if (status !== 'abort') {
                        $results.html('<div class="ew-student-results-empty">' + ew_ajax.strings.error + '</div>');
                    }
                }
            });
        },

        renderResults: function($results, students) {
            if (students.length === 0) {
                $results.html('<div class="ew-student-results-empty">' + ew_ajax.strings.no_results + '</div>');
                return;
            }

            var selfEnrollment = $results.closest('.ew-enrollment-wrapper').data('self-enrollment') === 1;
            var html = '';

            students.forEach(function(student) {
                html += '<div class="ew-student-result-item" data-cedula="' + EWStudentSearch.escapeHtml(student.cedula) + '" data-name="' + EWStudentSearch.escapeHtml(student.name) + '">';
                html += '<span class="ew-student-name">' + EWStudentSearch.escapeHtml(student.name) + '</span>';
                if (!selfEnrollment) {
                    html += '<span class="ew-student-cedula">(' + EWStudentSearch.escapeHtml(student.cedula) + ')</span>';
                }
                html += '</div>';
            });

            $results.html(html);
            this.highlightedIndex = -1;
        },

        selectStudent: function(e) {
            var $item = $(e.currentTarget);
            var $field = $item.closest('.ew-student-search-field');
            var $results = $field.find('.ew-student-results');
            var $hiddenInput = $field.find('input[name="student_cedula"]');
            var $searchInput = $field.find('.ew-student-search');
            var $selected = $field.find('.ew-student-selected');

            var cedula = $item.data('cedula');
            var name = $item.data('name');

            // Set hidden input value
            $hiddenInput.val(cedula);

            // Auto-fill guardian_name with student name in self-enrollment mode
            var $wrapper = $field.closest('.ew-enrollment-wrapper');
            if ($wrapper.data('self-enrollment') === 1) {
                $wrapper.find('[name="guardian_name"]').val(name);
            }

            // Show selected student
            $selected.html(
                '<span class="ew-selected-name">' + this.escapeHtml(name) + ' (' + this.escapeHtml(cedula) + ')</span>' +
                '<button type="button" class="ew-clear-student" aria-label="' + ew_ajax.strings.clear + '">&times;</button>'
            );
            $selected.addClass('ew-active');

            // Hide search input and results
            $field.addClass('ew-has-selection');
            $results.removeClass('ew-active');
            $searchInput.val('');

            this.highlightedIndex = -1;
        },

        clearStudent: function(e) {
            e.preventDefault();

            var $field = $(e.target).closest('.ew-student-search-field');
            var $hiddenInput = $field.find('input[name="student_cedula"]');
            var $searchInput = $field.find('.ew-student-search');
            var $selected = $field.find('.ew-student-selected');

            // Clear values
            $hiddenInput.val('');

            // Clear auto-filled guardian_name in self-enrollment mode
            var $wrapper = $field.closest('.ew-enrollment-wrapper');
            if ($wrapper.data('self-enrollment') === 1) {
                $wrapper.find('[name="guardian_name"]').val('');
            }

            $selected.removeClass('ew-active').empty();
            $field.removeClass('ew-has-selection');

            // Focus search input
            $searchInput.focus();
        },

        escapeHtml: function(text) {
            var div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
    };

    /**
     * Enrollment Modal Handler
     */
    var EWModal = {
        init: function() {
            this.bindEvents();
        },

        bindEvents: function() {
            // Open modal
            $(document).on('click', '.ew-enrollment-button:not(.ew-disabled)', this.openModal);

            // Close modal
            $(document).on('click', '.ew-modal-close, .ew-modal-overlay, .ew-cancel-button', this.closeModal);

            // Close on escape key
            $(document).on('keydown', function(e) {
                if (e.key === 'Escape') {
                    EWModal.closeModal();
                }
            });

            // Form submission
            $(document).on('submit', '.ew-enrollment-form', this.submitForm);

            // Confirmation step actions
            $(document).on('click', '.ew-confirm-submit-button', this.confirmSubmit);
            $(document).on('click', '.ew-back-button', this.cancelConfirmation);
        },

        openModal: function(e) {
            e.preventDefault();

            var $wrapper = $(this).closest('.ew-enrollment-wrapper');
            var enrollmentId = $wrapper.data('enrollment-id');
            var $modal = $('#ew-modal-' + enrollmentId);

            $modal.addClass('ew-active');
            $('body').css('overflow', 'hidden');

            // Focus search input
            $modal.find('.ew-student-search').focus();
        },

        closeModal: function(e) {
            if (e) {
                e.preventDefault();
            }

            var $modal = $('.ew-modal.ew-active');

            // Reset form state
            $modal.find('.ew-enrollment-form')[0]?.reset();
            $modal.find('.ew-student-selected').removeClass('ew-active').empty();
            $modal.find('.ew-student-search-field').removeClass('ew-has-selection');
            $modal.find('input[name="student_cedula"]').val('');
            $modal.find('.ew-student-results').removeClass('ew-active');
            $modal.find('.ew-form-messages').empty();

            $modal.removeClass('ew-active');
            $('body').css('overflow', '');
        },

        submitForm: function(e) {
            e.preventDefault();

            var $form = $(this);
            var $messages = $form.find('.ew-form-messages');
            var $submitBtn = $form.find('.ew-submit-button');

            // Clear previous messages
            $messages.empty();

            // Validate student selection
            var studentCedula = $form.find('[name="student_cedula"]').val();
            if (!studentCedula) {
                EWModal.showMessage($messages, ew_ajax.strings.select_student, 'error');
                return;
            }

            // Basic validation for other fields
            var isValid = true;
            $form.find('input[required]:visible').each(function() {
                if (!$(this).val()) {
                    isValid = false;
                }
            });

            if (!isValid) {
                EWModal.showMessage($messages, ew_ajax.strings.required_fields, 'error');
                return;
            }

            // If this is the first submit, show confirmation instead of sending
            if (!$form.data('confirmed')) {
                EWModal.showConfirmation($form);
                return;
            }

            // Disable form while sending
            $form.addClass('ew-loading');
            $submitBtn.prop('disabled', true);

            // Prepare data
            var formData = {
                action: 'ew_submit_enrollment',
                nonce: ew_ajax.nonce,
                enrollment_id: $form.find('[name="enrollment_id"]').val(),
                course_id: $form.find('[name="course_id"]').val(),
                student_cedula: studentCedula,
                guardian_name: $form.find('[name="guardian_name"]').val(),
                guardian_cedula: $form.find('[name="guardian_cedula"]').val(),
                guardian_email: $form.find('[name="guardian_email"]').val()
            };

            // Submit via AJAX
            $.ajax({
                url: ew_ajax.ajax_url,
                type: 'POST',
                data: formData,
                success: function(response) {
                    if (response.success) {
                        EWModal.showMessage($messages, response.data.message, 'success');

                        // Close modal after success
                        setTimeout(function() {
                            EWModal.closeModal();
                        }, 10000);
                    } else {
                        EWModal.showMessage($messages, response.data.message || ew_ajax.strings.error, 'error');
                        EWModal.showMainForm($form);
                    }
                },
                error: function() {
                    EWModal.showMessage($messages, ew_ajax.strings.error, 'error');
                    EWModal.showMainForm($form);
                },
                complete: function() {
                    $form.removeClass('ew-loading');
                    $submitBtn.prop('disabled', false);
                }
            });
        },

        showConfirmation: function($form) {
            var $modalContent = $form.closest('.ew-modal-content');

            var studentText = $modalContent.find('.ew-selected-name').text() || '';
            var guardianName = $form.find('[name="guardian_name"]').val() || '';
            var guardianCedula = $form.find('[name="guardian_cedula"]').val() || '';
            var guardianEmail = $form.find('[name="guardian_email"]').val() || '';

            var $confirmation = $form.find('.ew-confirmation-step');

            $confirmation.find('.ew-summary-student').text(studentText);
            $confirmation.find('.ew-summary-guardian-name').text(guardianName);
            $confirmation.find('.ew-summary-guardian-cedula').text(guardianCedula);
            $confirmation.find('.ew-summary-guardian-email').text(guardianEmail);

            // Mostrar solo el paso de confirmación
            $form.find('.ew-form-main-step').hide();
            $confirmation.show();

            // Marcar formulario como listo para envío definitivo
            $form.data('confirmed', true);
        },

        showMainForm: function($form) {
            $form.data('confirmed', false);
            $form.find('.ew-confirmation-step').hide();
            $form.find('.ew-form-main-step').show();
        },

        confirmSubmit: function(e) {
            e.preventDefault();

            var $form = $(e.currentTarget).closest('.ew-enrollment-form');

            // Asegurar bandera de confirmación y reenviar formulario
            $form.data('confirmed', true);
            $form.trigger('submit');
        },

        cancelConfirmation: function(e) {
            e.preventDefault();

            var $form = $(e.currentTarget).closest('.ew-enrollment-form');
            EWModal.showMainForm($form);
        },

        showMessage: function($container, message, type) {
            var cssClass = type === 'success' ? 'ew-message-success' : 'ew-message-error';
            $container.html('<div class="ew-message ' + cssClass + '">' + message + '</div>');
        }
    };

    /**
     * Nonce auto-refresh (every 10 minutes to prevent expiration on long-lived forms)
     */
    var EWNonceRefresh = {
        interval: null,

        init: function() {
            this.interval = setInterval(this.refresh, 10 * 60 * 1000);
        },

        refresh: function() {
            $.post(ew_ajax.ajax_url, { action: 'ew_refresh_nonce' }, function(response) {
                if (response && response.success && response.data && response.data.nonce) {
                    ew_ajax.nonce = response.data.nonce;
                }
            });
        }
    };

    /**
     * Initialize on document ready
     */
    $(document).ready(function() {
        EWStudentSearch.init();
        EWModal.init();
        EWNonceRefresh.init();
    });

})(jQuery);
