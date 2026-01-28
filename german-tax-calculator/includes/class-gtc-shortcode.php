<?php
/**
 * Shortcode handler for German Tax Calculator
 */

if (!defined('ABSPATH')) {
    exit;
}

class GTC_Shortcode {

    /**
     * Single instance
     */
    private static $instance = null;

    /**
     * Get single instance
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor
     */
    private function __construct() {
        add_shortcode('german_tax_calculator', array($this, 'render_calculator'));
    }

    /**
     * Render calculator shortcode
     */
    public function render_calculator($atts) {
        $atts = shortcode_atts(array(
            'year' => date('Y'),
            'show_year_selector' => 'true',
            'theme' => 'default'
        ), $atts, 'german_tax_calculator');

        // Enqueue assets
        wp_enqueue_style('gtc-calculator-style');
        wp_enqueue_script('gtc-calculator-script');

        // Get available years
        $available_years = GTC_Database::get_available_years();

        if (empty($available_years)) {
            return '<div class="gtc-error">' . __('Tax calculator is not configured. Please contact the administrator.', 'german-tax-calculator') . '</div>';
        }

        // Use default year if specified year is not available
        $selected_year = in_array($atts['year'], $available_years) ? $atts['year'] : $available_years[0];

        $show_year_selector = filter_var($atts['show_year_selector'], FILTER_VALIDATE_BOOLEAN);
        $theme_class = 'gtc-theme-' . sanitize_html_class($atts['theme']);

        ob_start();
        ?>
        <div class="gtc-calculator <?php echo esc_attr($theme_class); ?>" id="gtc-calculator">
            <form id="gtc-calculator-form" class="gtc-form">
                <input type="hidden" name="action" value="gtc_calculate">
                <input type="hidden" name="nonce" value="<?php echo wp_create_nonce('gtc_calculate_nonce'); ?>">

                <!-- Tax Year Selection -->
                <?php if ($show_year_selector && count($available_years) > 1): ?>
                <div class="gtc-section gtc-year-section">
                    <div class="gtc-field">
                        <label for="gtc-tax-year"><?php _e('Tax Year', 'german-tax-calculator'); ?></label>
                        <select name="tax_year" id="gtc-tax-year">
                            <?php foreach ($available_years as $year): ?>
                                <option value="<?php echo esc_attr($year); ?>" <?php selected($year, $selected_year); ?>>
                                    <?php echo esc_html($year); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <?php else: ?>
                <input type="hidden" name="tax_year" value="<?php echo esc_attr($selected_year); ?>">
                <?php endif; ?>

                <!-- Income Section -->
                <div class="gtc-section">
                    <h3 class="gtc-section-title"><?php _e('Income Information', 'german-tax-calculator'); ?></h3>

                    <div class="gtc-field-row">
                        <div class="gtc-field gtc-field-large">
                            <label for="gtc-gross-income"><?php _e('Gross Income', 'german-tax-calculator'); ?></label>
                            <div class="gtc-input-group">
                                <span class="gtc-input-prefix">&euro;</span>
                                <input type="number" name="gross_income" id="gtc-gross-income" step="0.01" min="0" value="50000" required>
                            </div>
                        </div>
                        <div class="gtc-field">
                            <label for="gtc-income-type"><?php _e('Period', 'german-tax-calculator'); ?></label>
                            <select name="income_type" id="gtc-income-type">
                                <option value="yearly"><?php _e('Yearly', 'german-tax-calculator'); ?></option>
                                <option value="monthly"><?php _e('Monthly', 'german-tax-calculator'); ?></option>
                            </select>
                        </div>
                    </div>

                    <div class="gtc-field-row">
                        <div class="gtc-field">
                            <label for="gtc-tax-class"><?php _e('Tax Class', 'german-tax-calculator'); ?></label>
                            <select name="tax_class" id="gtc-tax-class">
                                <option value="1"><?php _e('Class 1 - Single', 'german-tax-calculator'); ?></option>
                                <option value="2"><?php _e('Class 2 - Single Parent', 'german-tax-calculator'); ?></option>
                                <option value="3"><?php _e('Class 3 - Married (Main Earner)', 'german-tax-calculator'); ?></option>
                                <option value="4"><?php _e('Class 4 - Married (Equal Income)', 'german-tax-calculator'); ?></option>
                                <option value="5"><?php _e('Class 5 - Married (Lower Earner)', 'german-tax-calculator'); ?></option>
                                <option value="6"><?php _e('Class 6 - Second Job', 'german-tax-calculator'); ?></option>
                            </select>
                        </div>
                        <div class="gtc-field">
                            <label for="gtc-region"><?php _e('Region', 'german-tax-calculator'); ?></label>
                            <select name="region" id="gtc-region">
                                <option value="west"><?php _e('West Germany', 'german-tax-calculator'); ?></option>
                                <option value="east"><?php _e('East Germany', 'german-tax-calculator'); ?></option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Personal Information -->
                <div class="gtc-section">
                    <h3 class="gtc-section-title"><?php _e('Personal Information', 'german-tax-calculator'); ?></h3>

                    <div class="gtc-field-row">
                        <div class="gtc-field">
                            <label for="gtc-age"><?php _e('Age', 'german-tax-calculator'); ?></label>
                            <input type="number" name="age" id="gtc-age" min="16" max="100" value="30">
                        </div>
                        <div class="gtc-field">
                            <label for="gtc-children"><?php _e('Number of Children', 'german-tax-calculator'); ?></label>
                            <input type="number" name="children" id="gtc-children" min="0" max="20" value="0">
                        </div>
                        <div class="gtc-field">
                            <label for="gtc-children-under-25"><?php _e('Children Under 25', 'german-tax-calculator'); ?></label>
                            <input type="number" name="children_under_25" id="gtc-children-under-25" min="0" max="20" value="0">
                            <span class="gtc-field-hint"><?php _e('For care insurance discount', 'german-tax-calculator'); ?></span>
                        </div>
                    </div>
                </div>

                <!-- Church Tax Section -->
                <div class="gtc-section">
                    <h3 class="gtc-section-title"><?php _e('Church Tax', 'german-tax-calculator'); ?></h3>

                    <div class="gtc-field-row">
                        <div class="gtc-field gtc-field-checkbox">
                            <label>
                                <input type="checkbox" name="church_tax" id="gtc-church-tax" value="1">
                                <?php _e('I pay church tax', 'german-tax-calculator'); ?>
                            </label>
                        </div>
                        <div class="gtc-field gtc-church-tax-options" style="display: none;">
                            <label for="gtc-church-tax-state"><?php _e('State', 'german-tax-calculator'); ?></label>
                            <select name="church_tax_state" id="gtc-church-tax-state">
                                <option value="other"><?php _e('Other States (9%)', 'german-tax-calculator'); ?></option>
                                <option value="bavaria"><?php _e('Bavaria / Baden-Württemberg (8%)', 'german-tax-calculator'); ?></option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Health Insurance Section -->
                <div class="gtc-section">
                    <h3 class="gtc-section-title"><?php _e('Health Insurance', 'german-tax-calculator'); ?></h3>

                    <div class="gtc-field-row">
                        <div class="gtc-field">
                            <label for="gtc-health-insurance-type"><?php _e('Insurance Type', 'german-tax-calculator'); ?></label>
                            <select name="health_insurance_type" id="gtc-health-insurance-type">
                                <option value="public"><?php _e('Public (Gesetzlich)', 'german-tax-calculator'); ?></option>
                                <option value="private"><?php _e('Private (Privat)', 'german-tax-calculator'); ?></option>
                            </select>
                        </div>
                        <div class="gtc-field gtc-public-insurance-options">
                            <label for="gtc-health-additional"><?php _e('Additional Contribution Rate', 'german-tax-calculator'); ?></label>
                            <div class="gtc-input-group">
                                <input type="number" name="health_insurance_additional" id="gtc-health-additional" step="0.1" min="0" max="5" value="1.7">
                                <span class="gtc-input-suffix">%</span>
                            </div>
                            <span class="gtc-field-hint"><?php _e('Varies by health insurance provider', 'german-tax-calculator'); ?></span>
                        </div>
                        <div class="gtc-field gtc-private-insurance-options" style="display: none;">
                            <label for="gtc-private-health"><?php _e('Monthly Premium', 'german-tax-calculator'); ?></label>
                            <div class="gtc-input-group">
                                <span class="gtc-input-prefix">&euro;</span>
                                <input type="number" name="private_health_insurance" id="gtc-private-health" step="0.01" min="0" value="400">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Commute Section -->
                <div class="gtc-section gtc-section-collapsible">
                    <h3 class="gtc-section-title gtc-section-toggle">
                        <?php _e('Commute (Optional)', 'german-tax-calculator'); ?>
                        <span class="gtc-toggle-icon">+</span>
                    </h3>

                    <div class="gtc-section-content" style="display: none;">
                        <div class="gtc-field-row">
                            <div class="gtc-field">
                                <label for="gtc-commute-distance"><?php _e('Distance to Work (one way)', 'german-tax-calculator'); ?></label>
                                <div class="gtc-input-group">
                                    <input type="number" name="commute_distance" id="gtc-commute-distance" step="1" min="0" value="0">
                                    <span class="gtc-input-suffix">km</span>
                                </div>
                            </div>
                            <div class="gtc-field">
                                <label for="gtc-work-days"><?php _e('Work Days per Year', 'german-tax-calculator'); ?></label>
                                <input type="number" name="work_days" id="gtc-work-days" min="0" max="365" value="230">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Calculate Button -->
                <div class="gtc-actions">
                    <button type="submit" class="gtc-btn gtc-btn-primary" id="gtc-calculate-btn">
                        <span class="gtc-btn-text"><?php _e('Calculate Net Income', 'german-tax-calculator'); ?></span>
                        <span class="gtc-btn-loading" style="display: none;"><?php _e('Calculating...', 'german-tax-calculator'); ?></span>
                    </button>
                </div>
            </form>

            <!-- Results Section -->
            <div id="gtc-results" class="gtc-results" style="display: none;">
                <h3 class="gtc-results-title"><?php _e('Calculation Results', 'german-tax-calculator'); ?></h3>

                <!-- Summary Cards -->
                <div class="gtc-summary-cards">
                    <div class="gtc-card gtc-card-gross">
                        <div class="gtc-card-label"><?php _e('Gross Income', 'german-tax-calculator'); ?></div>
                        <div class="gtc-card-value" id="gtc-result-gross">-</div>
                        <div class="gtc-card-sub" id="gtc-result-gross-monthly">-</div>
                    </div>
                    <div class="gtc-card gtc-card-deductions">
                        <div class="gtc-card-label"><?php _e('Total Deductions', 'german-tax-calculator'); ?></div>
                        <div class="gtc-card-value" id="gtc-result-deductions">-</div>
                        <div class="gtc-card-sub" id="gtc-result-deduction-rate">-</div>
                    </div>
                    <div class="gtc-card gtc-card-net">
                        <div class="gtc-card-label"><?php _e('Net Income', 'german-tax-calculator'); ?></div>
                        <div class="gtc-card-value" id="gtc-result-net">-</div>
                        <div class="gtc-card-sub" id="gtc-result-net-monthly">-</div>
                    </div>
                </div>

                <!-- Detailed Breakdown -->
                <div class="gtc-breakdown">
                    <h4 class="gtc-breakdown-title"><?php _e('Detailed Breakdown', 'german-tax-calculator'); ?></h4>

                    <div class="gtc-breakdown-section">
                        <h5><?php _e('Taxes', 'german-tax-calculator'); ?></h5>
                        <table class="gtc-breakdown-table">
                            <thead>
                                <tr>
                                    <th><?php _e('Item', 'german-tax-calculator'); ?></th>
                                    <th><?php _e('Monthly', 'german-tax-calculator'); ?></th>
                                    <th><?php _e('Yearly', 'german-tax-calculator'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td><?php _e('Income Tax', 'german-tax-calculator'); ?></td>
                                    <td id="gtc-result-income-tax-monthly">-</td>
                                    <td id="gtc-result-income-tax-yearly">-</td>
                                </tr>
                                <tr>
                                    <td><?php _e('Solidarity Surcharge', 'german-tax-calculator'); ?></td>
                                    <td id="gtc-result-soli-monthly">-</td>
                                    <td id="gtc-result-soli-yearly">-</td>
                                </tr>
                                <tr class="gtc-church-tax-row" style="display: none;">
                                    <td><?php _e('Church Tax', 'german-tax-calculator'); ?></td>
                                    <td id="gtc-result-church-monthly">-</td>
                                    <td id="gtc-result-church-yearly">-</td>
                                </tr>
                                <tr class="gtc-breakdown-subtotal">
                                    <td><strong><?php _e('Total Taxes', 'german-tax-calculator'); ?></strong></td>
                                    <td id="gtc-result-total-taxes-monthly">-</td>
                                    <td id="gtc-result-total-taxes-yearly">-</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="gtc-breakdown-section">
                        <h5><?php _e('Social Security Contributions', 'german-tax-calculator'); ?></h5>
                        <table class="gtc-breakdown-table">
                            <thead>
                                <tr>
                                    <th><?php _e('Item', 'german-tax-calculator'); ?></th>
                                    <th><?php _e('Monthly', 'german-tax-calculator'); ?></th>
                                    <th><?php _e('Yearly', 'german-tax-calculator'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td><?php _e('Health Insurance', 'german-tax-calculator'); ?></td>
                                    <td id="gtc-result-health-monthly">-</td>
                                    <td id="gtc-result-health-yearly">-</td>
                                </tr>
                                <tr>
                                    <td><?php _e('Pension Insurance', 'german-tax-calculator'); ?></td>
                                    <td id="gtc-result-pension-monthly">-</td>
                                    <td id="gtc-result-pension-yearly">-</td>
                                </tr>
                                <tr>
                                    <td><?php _e('Unemployment Insurance', 'german-tax-calculator'); ?></td>
                                    <td id="gtc-result-unemployment-monthly">-</td>
                                    <td id="gtc-result-unemployment-yearly">-</td>
                                </tr>
                                <tr>
                                    <td><?php _e('Long-term Care Insurance', 'german-tax-calculator'); ?></td>
                                    <td id="gtc-result-care-monthly">-</td>
                                    <td id="gtc-result-care-yearly">-</td>
                                </tr>
                                <tr class="gtc-breakdown-subtotal">
                                    <td><strong><?php _e('Total Social Security', 'german-tax-calculator'); ?></strong></td>
                                    <td id="gtc-result-total-ss-monthly">-</td>
                                    <td id="gtc-result-total-ss-yearly">-</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Child Benefit Section -->
                    <div class="gtc-breakdown-section gtc-child-benefit-section" style="display: none;">
                        <h5><?php _e('Child Benefit (Kindergeld)', 'german-tax-calculator'); ?></h5>
                        <table class="gtc-breakdown-table">
                            <tbody>
                                <tr>
                                    <td><?php _e('Child Benefit', 'german-tax-calculator'); ?></td>
                                    <td id="gtc-result-child-benefit-monthly">-</td>
                                    <td id="gtc-result-child-benefit-yearly">-</td>
                                </tr>
                                <tr class="gtc-breakdown-total">
                                    <td><strong><?php _e('Net Income + Child Benefit', 'german-tax-calculator'); ?></strong></td>
                                    <td id="gtc-result-net-with-benefit-monthly">-</td>
                                    <td id="gtc-result-net-with-benefit-yearly">-</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Final Summary -->
                    <div class="gtc-breakdown-section gtc-breakdown-final">
                        <table class="gtc-breakdown-table">
                            <tbody>
                                <tr class="gtc-breakdown-total">
                                    <td><strong><?php _e('Total Deductions', 'german-tax-calculator'); ?></strong></td>
                                    <td id="gtc-result-total-deductions-monthly">-</td>
                                    <td id="gtc-result-total-deductions-yearly">-</td>
                                </tr>
                                <tr class="gtc-breakdown-net">
                                    <td><strong><?php _e('Net Income', 'german-tax-calculator'); ?></strong></td>
                                    <td id="gtc-result-final-net-monthly">-</td>
                                    <td id="gtc-result-final-net-yearly">-</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Tax Rate Info -->
                <div class="gtc-tax-rates">
                    <div class="gtc-rate-item">
                        <span class="gtc-rate-label"><?php _e('Effective Tax Rate:', 'german-tax-calculator'); ?></span>
                        <span class="gtc-rate-value" id="gtc-result-effective-rate">-</span>
                    </div>
                    <div class="gtc-rate-item">
                        <span class="gtc-rate-label"><?php _e('Total Deduction Rate:', 'german-tax-calculator'); ?></span>
                        <span class="gtc-rate-value" id="gtc-result-total-rate">-</span>
                    </div>
                </div>

                <!-- Disclaimer -->
                <div class="gtc-disclaimer">
                    <p><?php _e('This calculation is for informational purposes only and may not reflect your actual tax liability. Please consult a tax advisor for accurate tax planning.', 'german-tax-calculator'); ?></p>
                </div>
            </div>

            <!-- Error Message -->
            <div id="gtc-error" class="gtc-error" style="display: none;">
                <p id="gtc-error-message"></p>
            </div>
        </div>
        <?php

        return ob_get_clean();
    }
}
