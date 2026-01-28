<?php
/**
 * Tax Calculator Engine for German Tax Calculator
 *
 * Calculates German income tax, social security contributions,
 * and net income based on configurable tax year parameters.
 */

if (!defined('ABSPATH')) {
    exit;
}

class GTC_Calculator {

    /**
     * Tax year configuration
     */
    private $config;

    /**
     * Input parameters
     */
    private $input;

    /**
     * Calculation results
     */
    private $results;

    /**
     * Constructor
     */
    public function __construct($tax_year = null) {
        if ($tax_year === null) {
            $tax_year = date('Y');
        }

        $this->config = GTC_Database::get_tax_year($tax_year);

        if (!$this->config) {
            // Fall back to most recent available year
            $available_years = GTC_Database::get_available_years();
            if (!empty($available_years)) {
                $this->config = GTC_Database::get_tax_year($available_years[0]);
            }
        }

        $this->results = array();
    }

    /**
     * Calculate net income
     */
    public function calculate($input) {
        $this->input = $this->sanitize_input($input);

        if (!$this->config) {
            return array(
                'success' => false,
                'error' => __('No tax year configuration found.', 'german-tax-calculator')
            );
        }

        // Calculate based on income type (yearly/monthly)
        $gross_yearly = $this->input['income_type'] === 'monthly'
            ? $this->input['gross_income'] * 12
            : $this->input['gross_income'];

        $gross_monthly = $gross_yearly / 12;

        // Store gross values
        $this->results['gross_yearly'] = $gross_yearly;
        $this->results['gross_monthly'] = $gross_monthly;

        // Calculate taxable income (with deductions)
        $taxable_income = $this->calculate_taxable_income($gross_yearly);
        $this->results['taxable_income'] = $taxable_income;

        // Calculate income tax
        $income_tax = $this->calculate_income_tax($taxable_income);
        $this->results['income_tax_yearly'] = $income_tax;
        $this->results['income_tax_monthly'] = $income_tax / 12;

        // Calculate solidarity surcharge
        $soli = $this->calculate_solidarity_surcharge($income_tax);
        $this->results['solidarity_surcharge_yearly'] = $soli;
        $this->results['solidarity_surcharge_monthly'] = $soli / 12;

        // Calculate church tax (if applicable)
        $church_tax = $this->calculate_church_tax($income_tax);
        $this->results['church_tax_yearly'] = $church_tax;
        $this->results['church_tax_monthly'] = $church_tax / 12;

        // Calculate social security contributions
        $social_security = $this->calculate_social_security($gross_monthly);
        $this->results['health_insurance_yearly'] = $social_security['health'] * 12;
        $this->results['health_insurance_monthly'] = $social_security['health'];
        $this->results['pension_insurance_yearly'] = $social_security['pension'] * 12;
        $this->results['pension_insurance_monthly'] = $social_security['pension'];
        $this->results['unemployment_insurance_yearly'] = $social_security['unemployment'] * 12;
        $this->results['unemployment_insurance_monthly'] = $social_security['unemployment'];
        $this->results['care_insurance_yearly'] = $social_security['care'] * 12;
        $this->results['care_insurance_monthly'] = $social_security['care'];

        // Total social security
        $total_social_security_monthly = $social_security['health'] + $social_security['pension']
            + $social_security['unemployment'] + $social_security['care'];
        $this->results['total_social_security_yearly'] = $total_social_security_monthly * 12;
        $this->results['total_social_security_monthly'] = $total_social_security_monthly;

        // Total taxes
        $total_taxes_yearly = $income_tax + $soli + $church_tax;
        $this->results['total_taxes_yearly'] = $total_taxes_yearly;
        $this->results['total_taxes_monthly'] = $total_taxes_yearly / 12;

        // Total deductions
        $total_deductions_yearly = $total_taxes_yearly + ($total_social_security_monthly * 12);
        $this->results['total_deductions_yearly'] = $total_deductions_yearly;
        $this->results['total_deductions_monthly'] = $total_deductions_yearly / 12;

        // Net income
        $net_yearly = $gross_yearly - $total_deductions_yearly;
        $this->results['net_income_yearly'] = $net_yearly;
        $this->results['net_income_monthly'] = $net_yearly / 12;

        // Calculate effective tax rate
        $this->results['effective_tax_rate'] = $gross_yearly > 0
            ? ($total_taxes_yearly / $gross_yearly) * 100
            : 0;

        // Calculate total deduction rate
        $this->results['total_deduction_rate'] = $gross_yearly > 0
            ? ($total_deductions_yearly / $gross_yearly) * 100
            : 0;

        // Add child benefit if applicable
        if ($this->input['children'] > 0) {
            $child_benefit_monthly = $this->config['child_benefit_monthly'] * $this->input['children'];
            $this->results['child_benefit_yearly'] = $child_benefit_monthly * 12;
            $this->results['child_benefit_monthly'] = $child_benefit_monthly;

            // Net income including child benefit
            $this->results['net_income_with_benefit_yearly'] = $net_yearly + ($child_benefit_monthly * 12);
            $this->results['net_income_with_benefit_monthly'] = ($net_yearly / 12) + $child_benefit_monthly;
        }

        // Round all results to 2 decimal places
        foreach ($this->results as $key => $value) {
            $this->results[$key] = round($value, 2);
        }

        return array(
            'success' => true,
            'input' => $this->input,
            'results' => $this->results,
            'config' => array(
                'tax_year' => $this->config['tax_year'],
                'basic_allowance' => $this->config['basic_allowance']
            )
        );
    }

    /**
     * Sanitize input parameters
     */
    private function sanitize_input($input) {
        return array(
            'gross_income' => floatval($input['gross_income'] ?? 0),
            'income_type' => sanitize_text_field($input['income_type'] ?? 'yearly'),
            'tax_class' => intval($input['tax_class'] ?? 1),
            'church_tax' => !empty($input['church_tax']),
            'church_tax_state' => sanitize_text_field($input['church_tax_state'] ?? 'other'),
            'children' => intval($input['children'] ?? 0),
            'children_under_25' => intval($input['children_under_25'] ?? 0),
            'age' => intval($input['age'] ?? 30),
            'region' => sanitize_text_field($input['region'] ?? 'west'),
            'health_insurance_type' => sanitize_text_field($input['health_insurance_type'] ?? 'public'),
            'health_insurance_additional' => floatval($input['health_insurance_additional'] ?? $this->config['health_insurance_additional_avg']),
            'private_health_insurance' => floatval($input['private_health_insurance'] ?? 0),
            'commute_distance' => floatval($input['commute_distance'] ?? 0),
            'work_days' => intval($input['work_days'] ?? $this->config['commuter_max_days'])
        );
    }

    /**
     * Calculate taxable income after deductions
     */
    private function calculate_taxable_income($gross_yearly) {
        $taxable = $gross_yearly;

        // Deduct work-related expenses allowance (Werbungskostenpauschale)
        $taxable -= $this->config['work_expenses_allowance'];

        // Deduct special expenses allowance (Sonderausgabenpauschale)
        $taxable -= $this->config['special_expenses_allowance'];

        // Deduct commuter allowance if applicable
        if ($this->input['commute_distance'] > 0) {
            $commuter_deduction = $this->calculate_commuter_allowance();
            // Only deduct commuter allowance if it exceeds work expenses allowance
            if ($commuter_deduction > $this->config['work_expenses_allowance']) {
                $taxable += $this->config['work_expenses_allowance']; // Add back the Werbungskosten
                $taxable -= $commuter_deduction; // Deduct actual commuter allowance
            }
        }

        // Deduct social security contributions (as special expenses)
        $gross_monthly = $gross_yearly / 12;
        $social_security = $this->calculate_social_security($gross_monthly);
        $ss_yearly = ($social_security['health'] + $social_security['pension'] + $social_security['care']) * 12;

        // Pension contributions are fully deductible
        $pension_deduction = $social_security['pension'] * 12;
        $taxable -= $pension_deduction;

        // Health and care insurance (basic coverage) are deductible
        $health_basic = $social_security['health'] * 12 * 0.96; // Approximate basic coverage
        $taxable -= $health_basic;

        // Apply married splitting if tax class 3 or 4
        if ($this->input['tax_class'] === 3 || $this->input['tax_class'] === 4) {
            // Splitting: divide by 2, calculate tax, multiply by 2
            $taxable = $taxable / 2;
        }

        return max(0, $taxable);
    }

    /**
     * Calculate commuter allowance
     */
    private function calculate_commuter_allowance() {
        $distance = $this->input['commute_distance'];
        $days = min($this->input['work_days'], $this->config['commuter_max_days']);

        if ($distance <= 0 || $days <= 0) {
            return 0;
        }

        // First 20 km
        $first_20 = min($distance, 20) * $this->config['commuter_allowance_per_km'] * $days;

        // From 21st km onwards
        $beyond_20 = 0;
        if ($distance > 20) {
            $beyond_20 = ($distance - 20) * $this->config['commuter_allowance_per_km_from_21'] * $days;
        }

        return $first_20 + $beyond_20;
    }

    /**
     * Calculate income tax using German tax formula
     */
    private function calculate_income_tax($taxable_income) {
        $zvE = $taxable_income; // zu versteuerndes Einkommen

        // Zone 1: Below basic allowance (tax-free)
        if ($zvE <= $this->config['tax_zone1_limit']) {
            $tax = 0;
        }
        // Zone 2: First progression zone
        elseif ($zvE <= $this->config['tax_zone2_limit']) {
            $y = ($zvE - $this->config['tax_zone1_limit']) / 10000;
            $tax = ($this->config['tax_zone2_progression'] * $y + $this->config['tax_zone2_start_rate'] * 100) * $y;
        }
        // Zone 3: Second progression zone
        elseif ($zvE <= $this->config['tax_zone3_limit']) {
            $z = ($zvE - $this->config['tax_zone2_limit']) / 10000;
            $tax = ($this->config['tax_zone3_progression'] * $z + $this->config['tax_zone3_start_rate'] * 100) * $z;

            // Add tax from Zone 2
            $y = ($this->config['tax_zone2_limit'] - $this->config['tax_zone1_limit']) / 10000;
            $tax += ($this->config['tax_zone2_progression'] * $y + $this->config['tax_zone2_start_rate'] * 100) * $y;
        }
        // Zone 4: 42% flat rate
        elseif ($zvE <= $this->config['tax_zone4_limit']) {
            $tax = ($zvE - $this->config['tax_zone3_limit']) * ($this->config['tax_zone4_rate'] / 100);

            // Add tax from Zone 3
            $z = ($this->config['tax_zone3_limit'] - $this->config['tax_zone2_limit']) / 10000;
            $tax += ($this->config['tax_zone3_progression'] * $z + $this->config['tax_zone3_start_rate'] * 100) * $z;

            // Add tax from Zone 2
            $y = ($this->config['tax_zone2_limit'] - $this->config['tax_zone1_limit']) / 10000;
            $tax += ($this->config['tax_zone2_progression'] * $y + $this->config['tax_zone2_start_rate'] * 100) * $y;
        }
        // Zone 5: 45% top rate (Reichensteuer)
        else {
            $tax = ($zvE - $this->config['tax_zone4_limit']) * ($this->config['tax_zone5_rate'] / 100);
            $tax += ($this->config['tax_zone4_limit'] - $this->config['tax_zone3_limit']) * ($this->config['tax_zone4_rate'] / 100);

            // Add tax from Zone 3
            $z = ($this->config['tax_zone3_limit'] - $this->config['tax_zone2_limit']) / 10000;
            $tax += ($this->config['tax_zone3_progression'] * $z + $this->config['tax_zone3_start_rate'] * 100) * $z;

            // Add tax from Zone 2
            $y = ($this->config['tax_zone2_limit'] - $this->config['tax_zone1_limit']) / 10000;
            $tax += ($this->config['tax_zone2_progression'] * $y + $this->config['tax_zone2_start_rate'] * 100) * $y;
        }

        // Apply married splitting (multiply by 2 if tax class 3 or 4)
        if ($this->input['tax_class'] === 3 || $this->input['tax_class'] === 4) {
            $tax *= 2;
        }

        // Adjust for tax class
        $tax = $this->adjust_for_tax_class($tax);

        return max(0, floor($tax));
    }

    /**
     * Adjust tax based on tax class
     */
    private function adjust_for_tax_class($base_tax) {
        switch ($this->input['tax_class']) {
            case 1: // Single
                return $base_tax;

            case 2: // Single parent
                // Additional allowance for single parents (Entlastungsbetrag)
                return max(0, $base_tax - 4260);

            case 3: // Married (main earner)
                // Already calculated with splitting
                return $base_tax;

            case 4: // Married (equal income)
                // Already calculated with splitting
                return $base_tax;

            case 5: // Married (lower earner)
                // Higher tax rate, no splitting benefit
                return $base_tax * 1.1; // Simplified approximation

            case 6: // Second job
                // No allowances, higher taxation
                return $base_tax * 1.15; // Simplified approximation

            default:
                return $base_tax;
        }
    }

    /**
     * Calculate solidarity surcharge
     */
    private function calculate_solidarity_surcharge($income_tax) {
        // Determine exemption limit based on marital status
        $exemption = ($this->input['tax_class'] === 3 || $this->input['tax_class'] === 4)
            ? $this->config['soli_exemption_married']
            : $this->config['soli_exemption_single'];

        if ($income_tax <= $exemption) {
            return 0;
        }

        // Calculate Soli with gliding zone
        $soli_rate = $this->config['soli_rate'] / 100;

        // Gliding zone: 11.9% of the income tax exceeding the exemption limit
        // until the full 5.5% is reached
        $soli = $income_tax * $soli_rate;
        $max_gliding = ($income_tax - $exemption) * 0.119;

        return min($soli, max(0, $max_gliding));
    }

    /**
     * Calculate church tax
     */
    private function calculate_church_tax($income_tax) {
        if (!$this->input['church_tax']) {
            return 0;
        }

        $rate = $this->input['church_tax_state'] === 'bavaria'
            ? $this->config['church_tax_rate_bavaria']
            : $this->config['church_tax_rate_other'];

        return $income_tax * ($rate / 100);
    }

    /**
     * Calculate social security contributions
     */
    private function calculate_social_security($gross_monthly) {
        // Check for mini-job
        if ($gross_monthly <= $this->config['minijob_limit']) {
            return array(
                'health' => 0,
                'pension' => 0,
                'unemployment' => 0,
                'care' => 0
            );
        }

        $contributions = array();

        // Health Insurance
        if ($this->input['health_insurance_type'] === 'public') {
            $health_base = min($gross_monthly, $this->config['health_insurance_ceiling_monthly']);
            $health_rate = ($this->config['health_insurance_rate'] + $this->input['health_insurance_additional']) / 100;
            $contributions['health'] = $health_base * ($health_rate / 2); // Employee share
        } else {
            // Private insurance: use provided amount
            $contributions['health'] = $this->input['private_health_insurance'];
        }

        // Pension Insurance
        $pension_ceiling = $this->input['region'] === 'east'
            ? $this->config['pension_insurance_ceiling_east_monthly']
            : $this->config['pension_insurance_ceiling_west_monthly'];
        $pension_base = min($gross_monthly, $pension_ceiling);
        $contributions['pension'] = $pension_base * (($this->config['pension_insurance_rate'] / 100) / 2);

        // Unemployment Insurance
        $unemployment_base = min($gross_monthly, $pension_ceiling); // Same ceiling as pension
        $contributions['unemployment'] = $unemployment_base * (($this->config['unemployment_insurance_rate'] / 100) / 2);

        // Long-term Care Insurance
        $care_base = min($gross_monthly, $this->config['health_insurance_ceiling_monthly']);
        $care_rate = $this->config['care_insurance_rate'] / 100;

        // Adjust care insurance rate based on children and age
        if ($this->input['children'] === 0 && $this->input['age'] >= 23) {
            // Childless surcharge
            $care_rate += $this->config['care_insurance_childless_surcharge'] / 100;
            $contributions['care'] = $care_base * ($care_rate / 2);
        } elseif ($this->input['children_under_25'] > 1) {
            // Discount for multiple children under 25
            $discount_children = min(
                $this->input['children_under_25'] - 1,
                $this->config['care_insurance_max_children_discount'] - 1
            );
            $discount = $discount_children * ($this->config['care_insurance_child_discount'] / 100);
            $care_rate -= $discount;
            $contributions['care'] = $care_base * (max($care_rate, 0) / 2);
        } else {
            $contributions['care'] = $care_base * ($care_rate / 2);
        }

        // Handle Midi-Job reduced contributions
        if ($gross_monthly > $this->config['minijob_limit'] && $gross_monthly <= $this->config['midijob_limit']) {
            $factor = $this->calculate_midijob_factor($gross_monthly);
            $contributions['pension'] *= $factor;
            $contributions['unemployment'] *= $factor;
            $contributions['health'] *= $factor;
            $contributions['care'] *= $factor;
        }

        return $contributions;
    }

    /**
     * Calculate Midi-Job contribution factor
     */
    private function calculate_midijob_factor($gross_monthly) {
        $minijob = $this->config['minijob_limit'];
        $midijob = $this->config['midijob_limit'];

        // Gliding zone formula
        $factor = ($gross_monthly - $minijob) / ($midijob - $minijob);

        return max(0, min(1, $factor));
    }

    /**
     * Get tax year configuration
     */
    public function get_config() {
        return $this->config;
    }

    /**
     * Check if configuration is loaded
     */
    public function has_config() {
        return !empty($this->config);
    }
}

// AJAX handler for calculations
add_action('wp_ajax_gtc_calculate', 'gtc_ajax_calculate');
add_action('wp_ajax_nopriv_gtc_calculate', 'gtc_ajax_calculate');

function gtc_ajax_calculate() {
    // Verify nonce
    if (!wp_verify_nonce($_POST['nonce'] ?? '', 'gtc_calculate_nonce')) {
        wp_send_json_error(array('message' => __('Security check failed.', 'german-tax-calculator')));
    }

    $tax_year = intval($_POST['tax_year'] ?? date('Y'));
    $calculator = new GTC_Calculator($tax_year);

    if (!$calculator->has_config()) {
        wp_send_json_error(array('message' => __('Tax year configuration not found.', 'german-tax-calculator')));
    }

    $result = $calculator->calculate($_POST);

    if ($result['success']) {
        wp_send_json_success($result);
    } else {
        wp_send_json_error($result);
    }
}
