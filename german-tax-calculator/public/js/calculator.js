/**
 * German Tax Calculator - Frontend JavaScript
 */

(function($) {
    'use strict';

    // Format currency
    function formatCurrency(amount) {
        return new Intl.NumberFormat('de-DE', {
            style: 'currency',
            currency: 'EUR',
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }).format(amount);
    }

    // Format percentage
    function formatPercentage(value) {
        return new Intl.NumberFormat('de-DE', {
            style: 'percent',
            minimumFractionDigits: 1,
            maximumFractionDigits: 1
        }).format(value / 100);
    }

    // Initialize calculator
    function initCalculator() {
        var $calculator = $('#gtc-calculator');
        if (!$calculator.length) return;

        var $form = $('#gtc-calculator-form');
        var $results = $('#gtc-results');
        var $error = $('#gtc-error');
        var $calculateBtn = $('#gtc-calculate-btn');

        // Church tax toggle
        $('#gtc-church-tax').on('change', function() {
            if ($(this).is(':checked')) {
                $('.gtc-church-tax-options').slideDown(200);
            } else {
                $('.gtc-church-tax-options').slideUp(200);
            }
        });

        // Health insurance type toggle
        $('#gtc-health-insurance-type').on('change', function() {
            if ($(this).val() === 'private') {
                $('.gtc-public-insurance-options').slideUp(200);
                $('.gtc-private-insurance-options').slideDown(200);
            } else {
                $('.gtc-public-insurance-options').slideDown(200);
                $('.gtc-private-insurance-options').slideUp(200);
            }
        });

        // Collapsible sections
        $('.gtc-section-toggle').on('click', function() {
            var $section = $(this).closest('.gtc-section-collapsible');
            var $content = $section.find('.gtc-section-content');

            $section.toggleClass('gtc-section-open');

            if ($section.hasClass('gtc-section-open')) {
                $content.slideDown(200);
            } else {
                $content.slideUp(200);
            }
        });

        // Income type change - update placeholder
        $('#gtc-income-type').on('change', function() {
            var $grossInput = $('#gtc-gross-income');
            if ($(this).val() === 'monthly') {
                $grossInput.attr('placeholder', 'e.g., 4166.67');
                if ($grossInput.val() === '50000') {
                    $grossInput.val('4166.67');
                }
            } else {
                $grossInput.attr('placeholder', 'e.g., 50000');
                if ($grossInput.val() === '4166.67') {
                    $grossInput.val('50000');
                }
            }
        });

        // Sync children fields
        $('#gtc-children').on('change', function() {
            var children = parseInt($(this).val()) || 0;
            var $childrenUnder25 = $('#gtc-children-under-25');
            if (parseInt($childrenUnder25.val()) > children) {
                $childrenUnder25.val(children);
            }
            $childrenUnder25.attr('max', children);
        });

        // Form submission
        $form.on('submit', function(e) {
            e.preventDefault();

            // Show loading state
            $calculateBtn.prop('disabled', true);
            $calculateBtn.find('.gtc-btn-text').hide();
            $calculateBtn.find('.gtc-btn-loading').show();
            $results.hide();
            $error.hide();

            // Collect form data
            var formData = $form.serializeArray();
            var data = {};
            $.each(formData, function(i, field) {
                data[field.name] = field.value;
            });

            // Make sure checkbox is included
            data.church_tax = $('#gtc-church-tax').is(':checked') ? '1' : '';

            // AJAX request
            $.ajax({
                url: gtcData.ajaxUrl,
                type: 'POST',
                data: data,
                success: function(response) {
                    if (response.success) {
                        displayResults(response.data, data);
                    } else {
                        showError(response.data.message || gtcData.strings.error);
                    }
                },
                error: function() {
                    showError(gtcData.strings.error);
                },
                complete: function() {
                    // Reset button state
                    $calculateBtn.prop('disabled', false);
                    $calculateBtn.find('.gtc-btn-text').show();
                    $calculateBtn.find('.gtc-btn-loading').hide();
                }
            });
        });

        // Display results
        function displayResults(data, input) {
            var results = data.results;

            // Summary cards
            $('#gtc-result-gross').text(formatCurrency(results.gross_yearly));
            $('#gtc-result-gross-monthly').text(formatCurrency(results.gross_monthly) + ' / month');
            $('#gtc-result-deductions').text(formatCurrency(results.total_deductions_yearly));
            $('#gtc-result-deduction-rate').text(formatPercentage(results.total_deduction_rate) + ' of gross');
            $('#gtc-result-net').text(formatCurrency(results.net_income_yearly));
            $('#gtc-result-net-monthly').text(formatCurrency(results.net_income_monthly) + ' / month');

            // Taxes breakdown
            $('#gtc-result-income-tax-monthly').text(formatCurrency(results.income_tax_monthly));
            $('#gtc-result-income-tax-yearly').text(formatCurrency(results.income_tax_yearly));
            $('#gtc-result-soli-monthly').text(formatCurrency(results.solidarity_surcharge_monthly));
            $('#gtc-result-soli-yearly').text(formatCurrency(results.solidarity_surcharge_yearly));

            // Church tax
            if (input.church_tax) {
                $('#gtc-result-church-monthly').text(formatCurrency(results.church_tax_monthly));
                $('#gtc-result-church-yearly').text(formatCurrency(results.church_tax_yearly));
                $('.gtc-church-tax-row').show();
            } else {
                $('.gtc-church-tax-row').hide();
            }

            $('#gtc-result-total-taxes-monthly').text(formatCurrency(results.total_taxes_monthly));
            $('#gtc-result-total-taxes-yearly').text(formatCurrency(results.total_taxes_yearly));

            // Social security breakdown
            $('#gtc-result-health-monthly').text(formatCurrency(results.health_insurance_monthly));
            $('#gtc-result-health-yearly').text(formatCurrency(results.health_insurance_yearly));
            $('#gtc-result-pension-monthly').text(formatCurrency(results.pension_insurance_monthly));
            $('#gtc-result-pension-yearly').text(formatCurrency(results.pension_insurance_yearly));
            $('#gtc-result-unemployment-monthly').text(formatCurrency(results.unemployment_insurance_monthly));
            $('#gtc-result-unemployment-yearly').text(formatCurrency(results.unemployment_insurance_yearly));
            $('#gtc-result-care-monthly').text(formatCurrency(results.care_insurance_monthly));
            $('#gtc-result-care-yearly').text(formatCurrency(results.care_insurance_yearly));
            $('#gtc-result-total-ss-monthly').text(formatCurrency(results.total_social_security_monthly));
            $('#gtc-result-total-ss-yearly').text(formatCurrency(results.total_social_security_yearly));

            // Child benefit
            if (results.child_benefit_yearly && results.child_benefit_yearly > 0) {
                $('#gtc-result-child-benefit-monthly').text('+' + formatCurrency(results.child_benefit_monthly));
                $('#gtc-result-child-benefit-yearly').text('+' + formatCurrency(results.child_benefit_yearly));
                $('#gtc-result-net-with-benefit-monthly').text(formatCurrency(results.net_income_with_benefit_monthly));
                $('#gtc-result-net-with-benefit-yearly').text(formatCurrency(results.net_income_with_benefit_yearly));
                $('.gtc-child-benefit-section').show();
            } else {
                $('.gtc-child-benefit-section').hide();
            }

            // Final summary
            $('#gtc-result-total-deductions-monthly').text(formatCurrency(results.total_deductions_monthly));
            $('#gtc-result-total-deductions-yearly').text(formatCurrency(results.total_deductions_yearly));
            $('#gtc-result-final-net-monthly').text(formatCurrency(results.net_income_monthly));
            $('#gtc-result-final-net-yearly').text(formatCurrency(results.net_income_yearly));

            // Tax rates
            $('#gtc-result-effective-rate').text(formatPercentage(results.effective_tax_rate));
            $('#gtc-result-total-rate').text(formatPercentage(results.total_deduction_rate));

            // Show results with animation
            $results.slideDown(300);

            // Scroll to results
            $('html, body').animate({
                scrollTop: $results.offset().top - 50
            }, 300);
        }

        // Show error message
        function showError(message) {
            $('#gtc-error-message').text(message);
            $error.slideDown(200);
        }

        // Auto-calculate on significant changes (optional - can be enabled)
        // var calculateTimeout;
        // $form.find('input, select').on('change', function() {
        //     clearTimeout(calculateTimeout);
        //     calculateTimeout = setTimeout(function() {
        //         $form.trigger('submit');
        //     }, 500);
        // });
    }

    // Initialize on document ready
    $(document).ready(function() {
        initCalculator();
    });

})(jQuery);
