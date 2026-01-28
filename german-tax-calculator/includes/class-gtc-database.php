<?php
/**
 * Database handler for German Tax Calculator
 */

if (!defined('ABSPATH')) {
    exit;
}

class GTC_Database {

    /**
     * Table name for tax year settings
     */
    public static function get_table_name() {
        global $wpdb;
        return $wpdb->prefix . 'gtc_tax_years';
    }

    /**
     * Create database tables
     */
    public static function create_tables() {
        global $wpdb;
        $table_name = self::get_table_name();
        $charset_collate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE $table_name (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            tax_year int(4) NOT NULL,

            -- Income Tax Brackets (Einkommensteuer)
            tax_zone1_limit decimal(12,2) NOT NULL DEFAULT 11604,
            tax_zone2_limit decimal(12,2) NOT NULL DEFAULT 17005,
            tax_zone3_limit decimal(12,2) NOT NULL DEFAULT 66760,
            tax_zone4_limit decimal(12,2) NOT NULL DEFAULT 277825,
            tax_zone2_start_rate decimal(6,4) NOT NULL DEFAULT 14.00,
            tax_zone2_progression decimal(10,6) NOT NULL DEFAULT 922.98,
            tax_zone3_start_rate decimal(6,4) NOT NULL DEFAULT 23.97,
            tax_zone3_progression decimal(10,6) NOT NULL DEFAULT 181.19,
            tax_zone4_rate decimal(6,4) NOT NULL DEFAULT 42.00,
            tax_zone5_rate decimal(6,4) NOT NULL DEFAULT 45.00,

            -- Solidarity Surcharge (Solidaritätszuschlag)
            soli_rate decimal(6,4) NOT NULL DEFAULT 5.50,
            soli_exemption_single decimal(12,2) NOT NULL DEFAULT 18130,
            soli_exemption_married decimal(12,2) NOT NULL DEFAULT 36260,

            -- Church Tax (Kirchensteuer)
            church_tax_rate_bavaria decimal(6,4) NOT NULL DEFAULT 8.00,
            church_tax_rate_other decimal(6,4) NOT NULL DEFAULT 9.00,

            -- Health Insurance (Krankenversicherung)
            health_insurance_rate decimal(6,4) NOT NULL DEFAULT 14.60,
            health_insurance_additional_avg decimal(6,4) NOT NULL DEFAULT 1.70,
            health_insurance_ceiling_monthly decimal(12,2) NOT NULL DEFAULT 5175.00,
            health_insurance_ceiling_yearly decimal(12,2) NOT NULL DEFAULT 62100.00,

            -- Pension Insurance (Rentenversicherung)
            pension_insurance_rate decimal(6,4) NOT NULL DEFAULT 18.60,
            pension_insurance_ceiling_west_monthly decimal(12,2) NOT NULL DEFAULT 7550.00,
            pension_insurance_ceiling_west_yearly decimal(12,2) NOT NULL DEFAULT 90600.00,
            pension_insurance_ceiling_east_monthly decimal(12,2) NOT NULL DEFAULT 7450.00,
            pension_insurance_ceiling_east_yearly decimal(12,2) NOT NULL DEFAULT 89400.00,

            -- Unemployment Insurance (Arbeitslosenversicherung)
            unemployment_insurance_rate decimal(6,4) NOT NULL DEFAULT 2.60,

            -- Long-term Care Insurance (Pflegeversicherung)
            care_insurance_rate decimal(6,4) NOT NULL DEFAULT 3.40,
            care_insurance_childless_surcharge decimal(6,4) NOT NULL DEFAULT 0.60,
            care_insurance_child_discount decimal(6,4) NOT NULL DEFAULT 0.25,
            care_insurance_max_children_discount int(2) NOT NULL DEFAULT 5,

            -- Mini-Job and Midi-Job Limits
            minijob_limit decimal(12,2) NOT NULL DEFAULT 538.00,
            midijob_limit decimal(12,2) NOT NULL DEFAULT 2000.00,

            -- Basic Allowances (Grundfreibetrag & Kinderfreibetrag)
            basic_allowance decimal(12,2) NOT NULL DEFAULT 11604,
            child_allowance decimal(12,2) NOT NULL DEFAULT 9312,
            child_benefit_monthly decimal(12,2) NOT NULL DEFAULT 250,

            -- Work-related Expenses Allowance (Werbungskostenpauschale)
            work_expenses_allowance decimal(12,2) NOT NULL DEFAULT 1230,

            -- Special Expenses Allowance (Sonderausgabenpauschale)
            special_expenses_allowance decimal(12,2) NOT NULL DEFAULT 36,

            -- Commuter Allowance (Entfernungspauschale)
            commuter_allowance_per_km decimal(6,4) NOT NULL DEFAULT 0.30,
            commuter_allowance_per_km_from_21 decimal(6,4) NOT NULL DEFAULT 0.38,
            commuter_max_days int(3) NOT NULL DEFAULT 230,

            -- Metadata
            is_active tinyint(1) NOT NULL DEFAULT 1,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

            PRIMARY KEY  (id),
            UNIQUE KEY tax_year (tax_year)
        ) $charset_collate;";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);

        // Store the database version
        update_option('gtc_db_version', GTC_VERSION);
    }

    /**
     * Drop database tables
     */
    public static function drop_tables() {
        global $wpdb;
        $table_name = self::get_table_name();
        $wpdb->query("DROP TABLE IF EXISTS $table_name");
        delete_option('gtc_db_version');
    }

    /**
     * Insert default data for current and recent tax years
     */
    public static function insert_default_data() {
        global $wpdb;
        $table_name = self::get_table_name();

        // Check if data already exists
        $exists = $wpdb->get_var("SELECT COUNT(*) FROM $table_name");
        if ($exists > 0) {
            return;
        }

        // 2024 tax year data
        $data_2024 = array(
            'tax_year' => 2024,
            'tax_zone1_limit' => 11604,
            'tax_zone2_limit' => 17005,
            'tax_zone3_limit' => 66760,
            'tax_zone4_limit' => 277825,
            'tax_zone2_start_rate' => 14.00,
            'tax_zone2_progression' => 922.98,
            'tax_zone3_start_rate' => 23.97,
            'tax_zone3_progression' => 181.19,
            'tax_zone4_rate' => 42.00,
            'tax_zone5_rate' => 45.00,
            'soli_rate' => 5.50,
            'soli_exemption_single' => 18130,
            'soli_exemption_married' => 36260,
            'church_tax_rate_bavaria' => 8.00,
            'church_tax_rate_other' => 9.00,
            'health_insurance_rate' => 14.60,
            'health_insurance_additional_avg' => 1.70,
            'health_insurance_ceiling_monthly' => 5175.00,
            'health_insurance_ceiling_yearly' => 62100.00,
            'pension_insurance_rate' => 18.60,
            'pension_insurance_ceiling_west_monthly' => 7550.00,
            'pension_insurance_ceiling_west_yearly' => 90600.00,
            'pension_insurance_ceiling_east_monthly' => 7450.00,
            'pension_insurance_ceiling_east_yearly' => 89400.00,
            'unemployment_insurance_rate' => 2.60,
            'care_insurance_rate' => 3.40,
            'care_insurance_childless_surcharge' => 0.60,
            'care_insurance_child_discount' => 0.25,
            'care_insurance_max_children_discount' => 5,
            'minijob_limit' => 538.00,
            'midijob_limit' => 2000.00,
            'basic_allowance' => 11604,
            'child_allowance' => 9312,
            'child_benefit_monthly' => 250,
            'work_expenses_allowance' => 1230,
            'special_expenses_allowance' => 36,
            'commuter_allowance_per_km' => 0.30,
            'commuter_allowance_per_km_from_21' => 0.38,
            'commuter_max_days' => 230,
            'is_active' => 1
        );

        $wpdb->insert($table_name, $data_2024);

        // 2025 tax year data (projected/estimated values)
        $data_2025 = array(
            'tax_year' => 2025,
            'tax_zone1_limit' => 12096,
            'tax_zone2_limit' => 17443,
            'tax_zone3_limit' => 68480,
            'tax_zone4_limit' => 277825,
            'tax_zone2_start_rate' => 14.00,
            'tax_zone2_progression' => 922.98,
            'tax_zone3_start_rate' => 23.97,
            'tax_zone3_progression' => 181.19,
            'tax_zone4_rate' => 42.00,
            'tax_zone5_rate' => 45.00,
            'soli_rate' => 5.50,
            'soli_exemption_single' => 18900,
            'soli_exemption_married' => 37800,
            'church_tax_rate_bavaria' => 8.00,
            'church_tax_rate_other' => 9.00,
            'health_insurance_rate' => 14.60,
            'health_insurance_additional_avg' => 2.50,
            'health_insurance_ceiling_monthly' => 5512.50,
            'health_insurance_ceiling_yearly' => 66150.00,
            'pension_insurance_rate' => 18.60,
            'pension_insurance_ceiling_west_monthly' => 8050.00,
            'pension_insurance_ceiling_west_yearly' => 96600.00,
            'pension_insurance_ceiling_east_monthly' => 7900.00,
            'pension_insurance_ceiling_east_yearly' => 94800.00,
            'unemployment_insurance_rate' => 2.60,
            'care_insurance_rate' => 3.40,
            'care_insurance_childless_surcharge' => 0.60,
            'care_insurance_child_discount' => 0.25,
            'care_insurance_max_children_discount' => 5,
            'minijob_limit' => 556.00,
            'midijob_limit' => 2000.00,
            'basic_allowance' => 12096,
            'child_allowance' => 9600,
            'child_benefit_monthly' => 255,
            'work_expenses_allowance' => 1230,
            'special_expenses_allowance' => 36,
            'commuter_allowance_per_km' => 0.30,
            'commuter_allowance_per_km_from_21' => 0.38,
            'commuter_max_days' => 230,
            'is_active' => 1
        );

        $wpdb->insert($table_name, $data_2025);

        // 2026 tax year data (projected)
        $data_2026 = array(
            'tax_year' => 2026,
            'tax_zone1_limit' => 12500,
            'tax_zone2_limit' => 18000,
            'tax_zone3_limit' => 70000,
            'tax_zone4_limit' => 280000,
            'tax_zone2_start_rate' => 14.00,
            'tax_zone2_progression' => 922.98,
            'tax_zone3_start_rate' => 23.97,
            'tax_zone3_progression' => 181.19,
            'tax_zone4_rate' => 42.00,
            'tax_zone5_rate' => 45.00,
            'soli_rate' => 5.50,
            'soli_exemption_single' => 19500,
            'soli_exemption_married' => 39000,
            'church_tax_rate_bavaria' => 8.00,
            'church_tax_rate_other' => 9.00,
            'health_insurance_rate' => 14.60,
            'health_insurance_additional_avg' => 2.70,
            'health_insurance_ceiling_monthly' => 5700.00,
            'health_insurance_ceiling_yearly' => 68400.00,
            'pension_insurance_rate' => 18.60,
            'pension_insurance_ceiling_west_monthly' => 8350.00,
            'pension_insurance_ceiling_west_yearly' => 100200.00,
            'pension_insurance_ceiling_east_monthly' => 8200.00,
            'pension_insurance_ceiling_east_yearly' => 98400.00,
            'unemployment_insurance_rate' => 2.60,
            'care_insurance_rate' => 3.40,
            'care_insurance_childless_surcharge' => 0.60,
            'care_insurance_child_discount' => 0.25,
            'care_insurance_max_children_discount' => 5,
            'minijob_limit' => 570.00,
            'midijob_limit' => 2100.00,
            'basic_allowance' => 12500,
            'child_allowance' => 9800,
            'child_benefit_monthly' => 260,
            'work_expenses_allowance' => 1250,
            'special_expenses_allowance' => 36,
            'commuter_allowance_per_km' => 0.30,
            'commuter_allowance_per_km_from_21' => 0.38,
            'commuter_max_days' => 230,
            'is_active' => 1
        );

        $wpdb->insert($table_name, $data_2026);
    }

    /**
     * Get tax year data
     */
    public static function get_tax_year($year) {
        global $wpdb;
        $table_name = self::get_table_name();

        return $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM $table_name WHERE tax_year = %d AND is_active = 1",
                $year
            ),
            ARRAY_A
        );
    }

    /**
     * Get all tax years
     */
    public static function get_all_tax_years() {
        global $wpdb;
        $table_name = self::get_table_name();

        return $wpdb->get_results(
            "SELECT * FROM $table_name ORDER BY tax_year DESC",
            ARRAY_A
        );
    }

    /**
     * Get available tax years (just the year numbers)
     */
    public static function get_available_years() {
        global $wpdb;
        $table_name = self::get_table_name();

        return $wpdb->get_col(
            "SELECT tax_year FROM $table_name WHERE is_active = 1 ORDER BY tax_year DESC"
        );
    }

    /**
     * Save tax year data
     */
    public static function save_tax_year($data) {
        global $wpdb;
        $table_name = self::get_table_name();

        $year = intval($data['tax_year']);

        // Check if year already exists
        $exists = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT id FROM $table_name WHERE tax_year = %d",
                $year
            )
        );

        // Sanitize all numeric values
        $sanitized_data = self::sanitize_tax_data($data);

        if ($exists) {
            return $wpdb->update(
                $table_name,
                $sanitized_data,
                array('tax_year' => $year)
            );
        } else {
            return $wpdb->insert($table_name, $sanitized_data);
        }
    }

    /**
     * Delete tax year
     */
    public static function delete_tax_year($year) {
        global $wpdb;
        $table_name = self::get_table_name();

        return $wpdb->delete(
            $table_name,
            array('tax_year' => intval($year))
        );
    }

    /**
     * Sanitize tax data
     */
    private static function sanitize_tax_data($data) {
        $sanitized = array();

        $decimal_fields = array(
            'tax_zone1_limit', 'tax_zone2_limit', 'tax_zone3_limit', 'tax_zone4_limit',
            'tax_zone2_start_rate', 'tax_zone2_progression', 'tax_zone3_start_rate',
            'tax_zone3_progression', 'tax_zone4_rate', 'tax_zone5_rate',
            'soli_rate', 'soli_exemption_single', 'soli_exemption_married',
            'church_tax_rate_bavaria', 'church_tax_rate_other',
            'health_insurance_rate', 'health_insurance_additional_avg',
            'health_insurance_ceiling_monthly', 'health_insurance_ceiling_yearly',
            'pension_insurance_rate', 'pension_insurance_ceiling_west_monthly',
            'pension_insurance_ceiling_west_yearly', 'pension_insurance_ceiling_east_monthly',
            'pension_insurance_ceiling_east_yearly', 'unemployment_insurance_rate',
            'care_insurance_rate', 'care_insurance_childless_surcharge',
            'care_insurance_child_discount', 'minijob_limit', 'midijob_limit',
            'basic_allowance', 'child_allowance', 'child_benefit_monthly',
            'work_expenses_allowance', 'special_expenses_allowance',
            'commuter_allowance_per_km', 'commuter_allowance_per_km_from_21'
        );

        $int_fields = array(
            'tax_year', 'care_insurance_max_children_discount', 'commuter_max_days', 'is_active'
        );

        foreach ($decimal_fields as $field) {
            if (isset($data[$field])) {
                $sanitized[$field] = floatval(str_replace(',', '.', $data[$field]));
            }
        }

        foreach ($int_fields as $field) {
            if (isset($data[$field])) {
                $sanitized[$field] = intval($data[$field]);
            }
        }

        return $sanitized;
    }
}
