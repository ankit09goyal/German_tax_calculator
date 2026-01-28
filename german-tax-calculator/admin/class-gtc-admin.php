<?php
/**
 * Admin functionality for German Tax Calculator
 */

if (!defined('ABSPATH')) {
    exit;
}

class GTC_Admin {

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
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_init', array($this, 'handle_form_submissions'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_assets'));
    }

    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        add_menu_page(
            __('German Tax Calculator', 'german-tax-calculator'),
            __('Tax Calculator', 'german-tax-calculator'),
            'manage_options',
            'german-tax-calculator',
            array($this, 'render_admin_page'),
            'dashicons-calculator',
            30
        );

        add_submenu_page(
            'german-tax-calculator',
            __('Tax Year Settings', 'german-tax-calculator'),
            __('Tax Year Settings', 'german-tax-calculator'),
            'manage_options',
            'german-tax-calculator',
            array($this, 'render_admin_page')
        );

        add_submenu_page(
            'german-tax-calculator',
            __('Add New Tax Year', 'german-tax-calculator'),
            __('Add New Year', 'german-tax-calculator'),
            'manage_options',
            'gtc-add-year',
            array($this, 'render_add_year_page')
        );

        add_submenu_page(
            'german-tax-calculator',
            __('Shortcode Help', 'german-tax-calculator'),
            __('Shortcode Help', 'german-tax-calculator'),
            'manage_options',
            'gtc-shortcode-help',
            array($this, 'render_shortcode_help')
        );
    }

    /**
     * Enqueue admin assets
     */
    public function enqueue_admin_assets($hook) {
        if (strpos($hook, 'german-tax-calculator') === false && strpos($hook, 'gtc-') === false) {
            return;
        }

        wp_enqueue_style(
            'gtc-admin-style',
            GTC_PLUGIN_URL . 'admin/css/admin.css',
            array(),
            GTC_VERSION
        );

        wp_enqueue_script(
            'gtc-admin-script',
            GTC_PLUGIN_URL . 'admin/js/admin.js',
            array('jquery'),
            GTC_VERSION,
            true
        );
    }

    /**
     * Handle form submissions
     */
    public function handle_form_submissions() {
        // Handle save tax year
        if (isset($_POST['gtc_save_tax_year']) && check_admin_referer('gtc_save_tax_year_nonce')) {
            $result = GTC_Database::save_tax_year($_POST);
            if ($result !== false) {
                add_settings_error(
                    'gtc_messages',
                    'gtc_message',
                    __('Tax year settings saved successfully.', 'german-tax-calculator'),
                    'updated'
                );
            } else {
                add_settings_error(
                    'gtc_messages',
                    'gtc_message',
                    __('Error saving tax year settings.', 'german-tax-calculator'),
                    'error'
                );
            }
        }

        // Handle delete tax year
        if (isset($_POST['gtc_delete_tax_year']) && check_admin_referer('gtc_delete_tax_year_nonce')) {
            $year = intval($_POST['delete_year']);
            $result = GTC_Database::delete_tax_year($year);
            if ($result) {
                add_settings_error(
                    'gtc_messages',
                    'gtc_message',
                    sprintf(__('Tax year %d deleted successfully.', 'german-tax-calculator'), $year),
                    'updated'
                );
            }
        }
    }

    /**
     * Render main admin page
     */
    public function render_admin_page() {
        $tax_years = GTC_Database::get_all_tax_years();
        $edit_year = isset($_GET['edit_year']) ? intval($_GET['edit_year']) : null;
        $year_data = $edit_year ? GTC_Database::get_tax_year($edit_year) : null;

        ?>
        <div class="wrap gtc-admin-wrap">
            <h1><?php echo esc_html(get_admin_page_title()); ?></h1>

            <?php settings_errors('gtc_messages'); ?>

            <?php if ($year_data): ?>
                <!-- Edit Tax Year Form -->
                <div class="gtc-edit-form">
                    <h2><?php printf(__('Edit Tax Year %d', 'german-tax-calculator'), $edit_year); ?></h2>
                    <a href="<?php echo admin_url('admin.php?page=german-tax-calculator'); ?>" class="button">&larr; <?php _e('Back to Overview', 'german-tax-calculator'); ?></a>

                    <form method="post" action="" class="gtc-tax-year-form">
                        <?php wp_nonce_field('gtc_save_tax_year_nonce'); ?>
                        <input type="hidden" name="tax_year" value="<?php echo esc_attr($edit_year); ?>">
                        <input type="hidden" name="is_active" value="1">

                        <?php $this->render_tax_year_form_fields($year_data); ?>

                        <p class="submit">
                            <input type="submit" name="gtc_save_tax_year" class="button button-primary" value="<?php _e('Save Changes', 'german-tax-calculator'); ?>">
                        </p>
                    </form>
                </div>

            <?php else: ?>
                <!-- Tax Years Overview -->
                <div class="gtc-overview">
                    <h2><?php _e('Configured Tax Years', 'german-tax-calculator'); ?></h2>

                    <?php if (empty($tax_years)): ?>
                        <p><?php _e('No tax years configured yet.', 'german-tax-calculator'); ?></p>
                    <?php else: ?>
                        <table class="wp-list-table widefat fixed striped">
                            <thead>
                                <tr>
                                    <th><?php _e('Tax Year', 'german-tax-calculator'); ?></th>
                                    <th><?php _e('Basic Allowance', 'german-tax-calculator'); ?></th>
                                    <th><?php _e('Health Insurance Rate', 'german-tax-calculator'); ?></th>
                                    <th><?php _e('Pension Rate', 'german-tax-calculator'); ?></th>
                                    <th><?php _e('Status', 'german-tax-calculator'); ?></th>
                                    <th><?php _e('Actions', 'german-tax-calculator'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($tax_years as $year): ?>
                                    <tr>
                                        <td><strong><?php echo esc_html($year['tax_year']); ?></strong></td>
                                        <td><?php echo number_format($year['basic_allowance'], 2, ',', '.'); ?> &euro;</td>
                                        <td><?php echo number_format($year['health_insurance_rate'], 2, ',', '.'); ?>%</td>
                                        <td><?php echo number_format($year['pension_insurance_rate'], 2, ',', '.'); ?>%</td>
                                        <td>
                                            <?php if ($year['is_active']): ?>
                                                <span class="gtc-status-active"><?php _e('Active', 'german-tax-calculator'); ?></span>
                                            <?php else: ?>
                                                <span class="gtc-status-inactive"><?php _e('Inactive', 'german-tax-calculator'); ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <a href="<?php echo admin_url('admin.php?page=german-tax-calculator&edit_year=' . $year['tax_year']); ?>" class="button button-small"><?php _e('Edit', 'german-tax-calculator'); ?></a>
                                            <form method="post" action="" style="display: inline;">
                                                <?php wp_nonce_field('gtc_delete_tax_year_nonce'); ?>
                                                <input type="hidden" name="delete_year" value="<?php echo esc_attr($year['tax_year']); ?>">
                                                <input type="submit" name="gtc_delete_tax_year" class="button button-small button-link-delete" value="<?php _e('Delete', 'german-tax-calculator'); ?>" onclick="return confirm('<?php _e('Are you sure you want to delete this tax year?', 'german-tax-calculator'); ?>');">
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>

                    <p style="margin-top: 20px;">
                        <a href="<?php echo admin_url('admin.php?page=gtc-add-year'); ?>" class="button button-primary"><?php _e('Add New Tax Year', 'german-tax-calculator'); ?></a>
                    </p>
                </div>
            <?php endif; ?>
        </div>
        <?php
    }

    /**
     * Render add year page
     */
    public function render_add_year_page() {
        $current_year = date('Y');
        $default_data = array(
            'tax_year' => $current_year + 1,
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
            'health_insurance_additional_avg' => 2.50,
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
            'commuter_max_days' => 230
        );

        ?>
        <div class="wrap gtc-admin-wrap">
            <h1><?php _e('Add New Tax Year', 'german-tax-calculator'); ?></h1>
            <a href="<?php echo admin_url('admin.php?page=german-tax-calculator'); ?>" class="button">&larr; <?php _e('Back to Overview', 'german-tax-calculator'); ?></a>

            <?php settings_errors('gtc_messages'); ?>

            <form method="post" action="" class="gtc-tax-year-form">
                <?php wp_nonce_field('gtc_save_tax_year_nonce'); ?>
                <input type="hidden" name="is_active" value="1">

                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="tax_year"><?php _e('Tax Year', 'german-tax-calculator'); ?></label>
                        </th>
                        <td>
                            <input type="number" name="tax_year" id="tax_year" value="<?php echo esc_attr($default_data['tax_year']); ?>" class="small-text" min="2000" max="2100" required>
                        </td>
                    </tr>
                </table>

                <?php $this->render_tax_year_form_fields($default_data, false); ?>

                <p class="submit">
                    <input type="submit" name="gtc_save_tax_year" class="button button-primary" value="<?php _e('Add Tax Year', 'german-tax-calculator'); ?>">
                </p>
            </form>
        </div>
        <?php
    }

    /**
     * Render tax year form fields
     */
    private function render_tax_year_form_fields($data, $hide_year = true) {
        ?>
        <!-- Income Tax Brackets -->
        <h3 class="gtc-section-title"><?php _e('Income Tax Brackets (Einkommensteuer)', 'german-tax-calculator'); ?></h3>
        <p class="description"><?php _e('Configure the progressive income tax zones and rates according to German tax law.', 'german-tax-calculator'); ?></p>
        <table class="form-table">
            <tr>
                <th scope="row"><label for="tax_zone1_limit"><?php _e('Zone 1 Limit (Basic Allowance)', 'german-tax-calculator'); ?></label></th>
                <td>
                    <input type="number" step="0.01" name="tax_zone1_limit" id="tax_zone1_limit" value="<?php echo esc_attr($data['tax_zone1_limit']); ?>" class="regular-text"> &euro;
                    <p class="description"><?php _e('Income up to this amount is tax-free (Grundfreibetrag).', 'german-tax-calculator'); ?></p>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="tax_zone2_limit"><?php _e('Zone 2 Limit', 'german-tax-calculator'); ?></label></th>
                <td>
                    <input type="number" step="0.01" name="tax_zone2_limit" id="tax_zone2_limit" value="<?php echo esc_attr($data['tax_zone2_limit']); ?>" class="regular-text"> &euro;
                    <p class="description"><?php _e('Upper limit of the first progression zone.', 'german-tax-calculator'); ?></p>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="tax_zone2_start_rate"><?php _e('Zone 2 Start Rate', 'german-tax-calculator'); ?></label></th>
                <td>
                    <input type="number" step="0.01" name="tax_zone2_start_rate" id="tax_zone2_start_rate" value="<?php echo esc_attr($data['tax_zone2_start_rate']); ?>" class="small-text"> %
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="tax_zone2_progression"><?php _e('Zone 2 Progression Factor', 'german-tax-calculator'); ?></label></th>
                <td>
                    <input type="number" step="0.000001" name="tax_zone2_progression" id="tax_zone2_progression" value="<?php echo esc_attr($data['tax_zone2_progression']); ?>" class="regular-text">
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="tax_zone3_limit"><?php _e('Zone 3 Limit', 'german-tax-calculator'); ?></label></th>
                <td>
                    <input type="number" step="0.01" name="tax_zone3_limit" id="tax_zone3_limit" value="<?php echo esc_attr($data['tax_zone3_limit']); ?>" class="regular-text"> &euro;
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="tax_zone3_start_rate"><?php _e('Zone 3 Start Rate', 'german-tax-calculator'); ?></label></th>
                <td>
                    <input type="number" step="0.01" name="tax_zone3_start_rate" id="tax_zone3_start_rate" value="<?php echo esc_attr($data['tax_zone3_start_rate']); ?>" class="small-text"> %
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="tax_zone3_progression"><?php _e('Zone 3 Progression Factor', 'german-tax-calculator'); ?></label></th>
                <td>
                    <input type="number" step="0.000001" name="tax_zone3_progression" id="tax_zone3_progression" value="<?php echo esc_attr($data['tax_zone3_progression']); ?>" class="regular-text">
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="tax_zone4_limit"><?php _e('Zone 4 Limit', 'german-tax-calculator'); ?></label></th>
                <td>
                    <input type="number" step="0.01" name="tax_zone4_limit" id="tax_zone4_limit" value="<?php echo esc_attr($data['tax_zone4_limit']); ?>" class="regular-text"> &euro;
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="tax_zone4_rate"><?php _e('Zone 4 Rate', 'german-tax-calculator'); ?></label></th>
                <td>
                    <input type="number" step="0.01" name="tax_zone4_rate" id="tax_zone4_rate" value="<?php echo esc_attr($data['tax_zone4_rate']); ?>" class="small-text"> %
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="tax_zone5_rate"><?php _e('Zone 5 Rate (Top Rate)', 'german-tax-calculator'); ?></label></th>
                <td>
                    <input type="number" step="0.01" name="tax_zone5_rate" id="tax_zone5_rate" value="<?php echo esc_attr($data['tax_zone5_rate']); ?>" class="small-text"> %
                    <p class="description"><?php _e('Rate for income above Zone 4 limit (Reichensteuer).', 'german-tax-calculator'); ?></p>
                </td>
            </tr>
        </table>

        <!-- Solidarity Surcharge -->
        <h3 class="gtc-section-title"><?php _e('Solidarity Surcharge (Solidarit&auml;tszuschlag)', 'german-tax-calculator'); ?></h3>
        <table class="form-table">
            <tr>
                <th scope="row"><label for="soli_rate"><?php _e('Solidarity Rate', 'german-tax-calculator'); ?></label></th>
                <td>
                    <input type="number" step="0.01" name="soli_rate" id="soli_rate" value="<?php echo esc_attr($data['soli_rate']); ?>" class="small-text"> %
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="soli_exemption_single"><?php _e('Exemption (Single)', 'german-tax-calculator'); ?></label></th>
                <td>
                    <input type="number" step="0.01" name="soli_exemption_single" id="soli_exemption_single" value="<?php echo esc_attr($data['soli_exemption_single']); ?>" class="regular-text"> &euro;
                    <p class="description"><?php _e('Income tax amount below which no Soli is charged (single taxpayers).', 'german-tax-calculator'); ?></p>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="soli_exemption_married"><?php _e('Exemption (Married)', 'german-tax-calculator'); ?></label></th>
                <td>
                    <input type="number" step="0.01" name="soli_exemption_married" id="soli_exemption_married" value="<?php echo esc_attr($data['soli_exemption_married']); ?>" class="regular-text"> &euro;
                </td>
            </tr>
        </table>

        <!-- Church Tax -->
        <h3 class="gtc-section-title"><?php _e('Church Tax (Kirchensteuer)', 'german-tax-calculator'); ?></h3>
        <table class="form-table">
            <tr>
                <th scope="row"><label for="church_tax_rate_bavaria"><?php _e('Rate in Bavaria/Baden-W&uuml;rttemberg', 'german-tax-calculator'); ?></label></th>
                <td>
                    <input type="number" step="0.01" name="church_tax_rate_bavaria" id="church_tax_rate_bavaria" value="<?php echo esc_attr($data['church_tax_rate_bavaria']); ?>" class="small-text"> %
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="church_tax_rate_other"><?php _e('Rate in Other States', 'german-tax-calculator'); ?></label></th>
                <td>
                    <input type="number" step="0.01" name="church_tax_rate_other" id="church_tax_rate_other" value="<?php echo esc_attr($data['church_tax_rate_other']); ?>" class="small-text"> %
                </td>
            </tr>
        </table>

        <!-- Health Insurance -->
        <h3 class="gtc-section-title"><?php _e('Health Insurance (Krankenversicherung)', 'german-tax-calculator'); ?></h3>
        <table class="form-table">
            <tr>
                <th scope="row"><label for="health_insurance_rate"><?php _e('General Rate', 'german-tax-calculator'); ?></label></th>
                <td>
                    <input type="number" step="0.01" name="health_insurance_rate" id="health_insurance_rate" value="<?php echo esc_attr($data['health_insurance_rate']); ?>" class="small-text"> %
                    <p class="description"><?php _e('Split equally between employer and employee.', 'german-tax-calculator'); ?></p>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="health_insurance_additional_avg"><?php _e('Average Additional Contribution', 'german-tax-calculator'); ?></label></th>
                <td>
                    <input type="number" step="0.01" name="health_insurance_additional_avg" id="health_insurance_additional_avg" value="<?php echo esc_attr($data['health_insurance_additional_avg']); ?>" class="small-text"> %
                    <p class="description"><?php _e('Kassenindividueller Zusatzbeitrag (average).', 'german-tax-calculator'); ?></p>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="health_insurance_ceiling_monthly"><?php _e('Contribution Ceiling (Monthly)', 'german-tax-calculator'); ?></label></th>
                <td>
                    <input type="number" step="0.01" name="health_insurance_ceiling_monthly" id="health_insurance_ceiling_monthly" value="<?php echo esc_attr($data['health_insurance_ceiling_monthly']); ?>" class="regular-text"> &euro;
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="health_insurance_ceiling_yearly"><?php _e('Contribution Ceiling (Yearly)', 'german-tax-calculator'); ?></label></th>
                <td>
                    <input type="number" step="0.01" name="health_insurance_ceiling_yearly" id="health_insurance_ceiling_yearly" value="<?php echo esc_attr($data['health_insurance_ceiling_yearly']); ?>" class="regular-text"> &euro;
                </td>
            </tr>
        </table>

        <!-- Pension Insurance -->
        <h3 class="gtc-section-title"><?php _e('Pension Insurance (Rentenversicherung)', 'german-tax-calculator'); ?></h3>
        <table class="form-table">
            <tr>
                <th scope="row"><label for="pension_insurance_rate"><?php _e('Contribution Rate', 'german-tax-calculator'); ?></label></th>
                <td>
                    <input type="number" step="0.01" name="pension_insurance_rate" id="pension_insurance_rate" value="<?php echo esc_attr($data['pension_insurance_rate']); ?>" class="small-text"> %
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="pension_insurance_ceiling_west_monthly"><?php _e('Ceiling West (Monthly)', 'german-tax-calculator'); ?></label></th>
                <td>
                    <input type="number" step="0.01" name="pension_insurance_ceiling_west_monthly" id="pension_insurance_ceiling_west_monthly" value="<?php echo esc_attr($data['pension_insurance_ceiling_west_monthly']); ?>" class="regular-text"> &euro;
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="pension_insurance_ceiling_west_yearly"><?php _e('Ceiling West (Yearly)', 'german-tax-calculator'); ?></label></th>
                <td>
                    <input type="number" step="0.01" name="pension_insurance_ceiling_west_yearly" id="pension_insurance_ceiling_west_yearly" value="<?php echo esc_attr($data['pension_insurance_ceiling_west_yearly']); ?>" class="regular-text"> &euro;
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="pension_insurance_ceiling_east_monthly"><?php _e('Ceiling East (Monthly)', 'german-tax-calculator'); ?></label></th>
                <td>
                    <input type="number" step="0.01" name="pension_insurance_ceiling_east_monthly" id="pension_insurance_ceiling_east_monthly" value="<?php echo esc_attr($data['pension_insurance_ceiling_east_monthly']); ?>" class="regular-text"> &euro;
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="pension_insurance_ceiling_east_yearly"><?php _e('Ceiling East (Yearly)', 'german-tax-calculator'); ?></label></th>
                <td>
                    <input type="number" step="0.01" name="pension_insurance_ceiling_east_yearly" id="pension_insurance_ceiling_east_yearly" value="<?php echo esc_attr($data['pension_insurance_ceiling_east_yearly']); ?>" class="regular-text"> &euro;
                </td>
            </tr>
        </table>

        <!-- Unemployment Insurance -->
        <h3 class="gtc-section-title"><?php _e('Unemployment Insurance (Arbeitslosenversicherung)', 'german-tax-calculator'); ?></h3>
        <table class="form-table">
            <tr>
                <th scope="row"><label for="unemployment_insurance_rate"><?php _e('Contribution Rate', 'german-tax-calculator'); ?></label></th>
                <td>
                    <input type="number" step="0.01" name="unemployment_insurance_rate" id="unemployment_insurance_rate" value="<?php echo esc_attr($data['unemployment_insurance_rate']); ?>" class="small-text"> %
                </td>
            </tr>
        </table>

        <!-- Care Insurance -->
        <h3 class="gtc-section-title"><?php _e('Long-term Care Insurance (Pflegeversicherung)', 'german-tax-calculator'); ?></h3>
        <table class="form-table">
            <tr>
                <th scope="row"><label for="care_insurance_rate"><?php _e('Base Rate', 'german-tax-calculator'); ?></label></th>
                <td>
                    <input type="number" step="0.01" name="care_insurance_rate" id="care_insurance_rate" value="<?php echo esc_attr($data['care_insurance_rate']); ?>" class="small-text"> %
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="care_insurance_childless_surcharge"><?php _e('Childless Surcharge', 'german-tax-calculator'); ?></label></th>
                <td>
                    <input type="number" step="0.01" name="care_insurance_childless_surcharge" id="care_insurance_childless_surcharge" value="<?php echo esc_attr($data['care_insurance_childless_surcharge']); ?>" class="small-text"> %
                    <p class="description"><?php _e('Additional rate for childless persons over 23.', 'german-tax-calculator'); ?></p>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="care_insurance_child_discount"><?php _e('Discount per Child', 'german-tax-calculator'); ?></label></th>
                <td>
                    <input type="number" step="0.01" name="care_insurance_child_discount" id="care_insurance_child_discount" value="<?php echo esc_attr($data['care_insurance_child_discount']); ?>" class="small-text"> %
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="care_insurance_max_children_discount"><?php _e('Max Children for Discount', 'german-tax-calculator'); ?></label></th>
                <td>
                    <input type="number" name="care_insurance_max_children_discount" id="care_insurance_max_children_discount" value="<?php echo esc_attr($data['care_insurance_max_children_discount']); ?>" class="small-text">
                </td>
            </tr>
        </table>

        <!-- Mini/Midi-Job Limits -->
        <h3 class="gtc-section-title"><?php _e('Mini-Job and Midi-Job Limits', 'german-tax-calculator'); ?></h3>
        <table class="form-table">
            <tr>
                <th scope="row"><label for="minijob_limit"><?php _e('Mini-Job Monthly Limit', 'german-tax-calculator'); ?></label></th>
                <td>
                    <input type="number" step="0.01" name="minijob_limit" id="minijob_limit" value="<?php echo esc_attr($data['minijob_limit']); ?>" class="regular-text"> &euro;
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="midijob_limit"><?php _e('Midi-Job Upper Limit', 'german-tax-calculator'); ?></label></th>
                <td>
                    <input type="number" step="0.01" name="midijob_limit" id="midijob_limit" value="<?php echo esc_attr($data['midijob_limit']); ?>" class="regular-text"> &euro;
                </td>
            </tr>
        </table>

        <!-- Allowances -->
        <h3 class="gtc-section-title"><?php _e('Tax Allowances', 'german-tax-calculator'); ?></h3>
        <table class="form-table">
            <tr>
                <th scope="row"><label for="basic_allowance"><?php _e('Basic Allowance (Grundfreibetrag)', 'german-tax-calculator'); ?></label></th>
                <td>
                    <input type="number" step="0.01" name="basic_allowance" id="basic_allowance" value="<?php echo esc_attr($data['basic_allowance']); ?>" class="regular-text"> &euro;
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="child_allowance"><?php _e('Child Allowance (Kinderfreibetrag)', 'german-tax-calculator'); ?></label></th>
                <td>
                    <input type="number" step="0.01" name="child_allowance" id="child_allowance" value="<?php echo esc_attr($data['child_allowance']); ?>" class="regular-text"> &euro;
                    <p class="description"><?php _e('Combined child and care allowance per child.', 'german-tax-calculator'); ?></p>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="child_benefit_monthly"><?php _e('Child Benefit Monthly (Kindergeld)', 'german-tax-calculator'); ?></label></th>
                <td>
                    <input type="number" step="0.01" name="child_benefit_monthly" id="child_benefit_monthly" value="<?php echo esc_attr($data['child_benefit_monthly']); ?>" class="regular-text"> &euro;
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="work_expenses_allowance"><?php _e('Work Expenses Allowance', 'german-tax-calculator'); ?></label></th>
                <td>
                    <input type="number" step="0.01" name="work_expenses_allowance" id="work_expenses_allowance" value="<?php echo esc_attr($data['work_expenses_allowance']); ?>" class="regular-text"> &euro;
                    <p class="description"><?php _e('Werbungskostenpauschale - automatic deduction for employees.', 'german-tax-calculator'); ?></p>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="special_expenses_allowance"><?php _e('Special Expenses Allowance', 'german-tax-calculator'); ?></label></th>
                <td>
                    <input type="number" step="0.01" name="special_expenses_allowance" id="special_expenses_allowance" value="<?php echo esc_attr($data['special_expenses_allowance']); ?>" class="regular-text"> &euro;
                    <p class="description"><?php _e('Sonderausgabenpauschale.', 'german-tax-calculator'); ?></p>
                </td>
            </tr>
        </table>

        <!-- Commuter Allowance -->
        <h3 class="gtc-section-title"><?php _e('Commuter Allowance (Entfernungspauschale)', 'german-tax-calculator'); ?></h3>
        <table class="form-table">
            <tr>
                <th scope="row"><label for="commuter_allowance_per_km"><?php _e('Rate per km (first 20 km)', 'german-tax-calculator'); ?></label></th>
                <td>
                    <input type="number" step="0.01" name="commuter_allowance_per_km" id="commuter_allowance_per_km" value="<?php echo esc_attr($data['commuter_allowance_per_km']); ?>" class="small-text"> &euro;
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="commuter_allowance_per_km_from_21"><?php _e('Rate per km (from 21st km)', 'german-tax-calculator'); ?></label></th>
                <td>
                    <input type="number" step="0.01" name="commuter_allowance_per_km_from_21" id="commuter_allowance_per_km_from_21" value="<?php echo esc_attr($data['commuter_allowance_per_km_from_21']); ?>" class="small-text"> &euro;
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="commuter_max_days"><?php _e('Maximum Work Days per Year', 'german-tax-calculator'); ?></label></th>
                <td>
                    <input type="number" name="commuter_max_days" id="commuter_max_days" value="<?php echo esc_attr($data['commuter_max_days']); ?>" class="small-text">
                </td>
            </tr>
        </table>
        <?php
    }

    /**
     * Render shortcode help page
     */
    public function render_shortcode_help() {
        ?>
        <div class="wrap gtc-admin-wrap">
            <h1><?php _e('Shortcode Usage', 'german-tax-calculator'); ?></h1>

            <div class="gtc-help-section">
                <h2><?php _e('Basic Usage', 'german-tax-calculator'); ?></h2>
                <p><?php _e('Use the following shortcode to display the tax calculator on any page or post:', 'german-tax-calculator'); ?></p>
                <code>[german_tax_calculator]</code>

                <h2><?php _e('Shortcode Options', 'german-tax-calculator'); ?></h2>
                <table class="wp-list-table widefat fixed striped">
                    <thead>
                        <tr>
                            <th><?php _e('Attribute', 'german-tax-calculator'); ?></th>
                            <th><?php _e('Description', 'german-tax-calculator'); ?></th>
                            <th><?php _e('Default', 'german-tax-calculator'); ?></th>
                            <th><?php _e('Example', 'german-tax-calculator'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><code>year</code></td>
                            <td><?php _e('Pre-select a specific tax year', 'german-tax-calculator'); ?></td>
                            <td><?php _e('Current year', 'german-tax-calculator'); ?></td>
                            <td><code>[german_tax_calculator year="2024"]</code></td>
                        </tr>
                        <tr>
                            <td><code>show_year_selector</code></td>
                            <td><?php _e('Show or hide the year selector dropdown', 'german-tax-calculator'); ?></td>
                            <td><code>true</code></td>
                            <td><code>[german_tax_calculator show_year_selector="false"]</code></td>
                        </tr>
                        <tr>
                            <td><code>theme</code></td>
                            <td><?php _e('Color theme for the calculator', 'german-tax-calculator'); ?></td>
                            <td><code>default</code></td>
                            <td><code>[german_tax_calculator theme="dark"]</code></td>
                        </tr>
                    </tbody>
                </table>

                <h2><?php _e('Full Example', 'german-tax-calculator'); ?></h2>
                <code>[german_tax_calculator year="2025" show_year_selector="true" theme="default"]</code>

                <h2><?php _e('Configured Tax Years', 'german-tax-calculator'); ?></h2>
                <?php
                $years = GTC_Database::get_available_years();
                if (!empty($years)) {
                    echo '<p>' . __('The following tax years are available for calculation:', 'german-tax-calculator') . '</p>';
                    echo '<ul>';
                    foreach ($years as $year) {
                        echo '<li><strong>' . esc_html($year) . '</strong></li>';
                    }
                    echo '</ul>';
                } else {
                    echo '<p>' . __('No tax years configured. Please add tax year settings first.', 'german-tax-calculator') . '</p>';
                }
                ?>
            </div>
        </div>
        <?php
    }
}
