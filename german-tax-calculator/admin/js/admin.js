/**
 * German Tax Calculator - Admin JavaScript
 */

(function($) {
    'use strict';

    $(document).ready(function() {
        // Auto-calculate yearly from monthly values
        $('#health_insurance_ceiling_monthly').on('change', function() {
            var monthly = parseFloat($(this).val()) || 0;
            $('#health_insurance_ceiling_yearly').val((monthly * 12).toFixed(2));
        });

        $('#pension_insurance_ceiling_west_monthly').on('change', function() {
            var monthly = parseFloat($(this).val()) || 0;
            $('#pension_insurance_ceiling_west_yearly').val((monthly * 12).toFixed(2));
        });

        $('#pension_insurance_ceiling_east_monthly').on('change', function() {
            var monthly = parseFloat($(this).val()) || 0;
            $('#pension_insurance_ceiling_east_yearly').val((monthly * 12).toFixed(2));
        });

        // Sync basic allowance with tax zone 1 limit
        $('#basic_allowance').on('change', function() {
            var value = parseFloat($(this).val()) || 0;
            $('#tax_zone1_limit').val(value.toFixed(2));
        });

        $('#tax_zone1_limit').on('change', function() {
            var value = parseFloat($(this).val()) || 0;
            $('#basic_allowance').val(value.toFixed(2));
        });

        // Confirm before deleting
        $('.button-link-delete').on('click', function(e) {
            if (!confirm('Are you sure you want to delete this tax year? This action cannot be undone.')) {
                e.preventDefault();
                return false;
            }
        });

        // Highlight changed fields
        $('.gtc-tax-year-form input').each(function() {
            var $input = $(this);
            var originalValue = $input.val();

            $input.on('change', function() {
                if ($input.val() !== originalValue) {
                    $input.css('background-color', '#fff8e5');
                } else {
                    $input.css('background-color', '');
                }
            });
        });
    });

})(jQuery);
