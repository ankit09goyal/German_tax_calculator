# German Tax Calculator - WordPress Plugin

A comprehensive German income tax and social security calculator for WordPress websites. This plugin allows visitors to calculate their net income based on German tax laws, with admin-configurable tax year settings.

## Features

- **Accurate German Tax Calculation**: Implements the official German income tax formula with all five tax zones
- **Social Security Contributions**: Calculates health, pension, unemployment, and long-term care insurance
- **Multiple Tax Years**: Admin can configure settings for different tax years
- **Tax Class Support**: All German tax classes (1-6) supported
- **Church Tax**: Optional church tax calculation with state-specific rates
- **Regional Support**: Different pension contribution ceilings for East and West Germany
- **Child Benefits**: Kindergeld calculation for families with children
- **Commuter Allowance**: Optional commute distance deduction
- **Mini/Midi-Job Support**: Reduced contributions for low-income employment
- **Responsive Design**: Works on desktop and mobile devices
- **Dark Theme**: Optional dark theme for the calculator

## Installation

1. Upload the `german-tax-calculator` folder to the `/wp-content/plugins/` directory
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Go to 'Tax Calculator' in the admin menu to configure tax year settings
4. Add the shortcode `[german_tax_calculator]` to any page or post

## Shortcode Usage

### Basic Usage
```
[german_tax_calculator]
```

### With Options
```
[german_tax_calculator year="2025" show_year_selector="true" theme="default"]
```

### Available Attributes

| Attribute | Description | Default | Options |
|-----------|-------------|---------|---------|
| `year` | Pre-selected tax year | Current year | Any configured year |
| `show_year_selector` | Show year dropdown | `true` | `true`, `false` |
| `theme` | Calculator theme | `default` | `default`, `dark` |

## Admin Configuration

### Tax Year Settings

The admin dashboard allows configuration of all parameters that change each year:

#### Income Tax Brackets
- Zone 1-5 limits and rates
- Progression factors for zones 2 and 3

#### Solidarity Surcharge
- Rate (currently 5.5%)
- Exemption limits for single and married taxpayers

#### Church Tax
- Rate for Bavaria/Baden-Württemberg (8%)
- Rate for other states (9%)

#### Health Insurance
- General contribution rate
- Average additional contribution
- Annual contribution ceiling

#### Pension Insurance
- Contribution rate
- Contribution ceilings (West and East Germany)

#### Unemployment Insurance
- Contribution rate

#### Long-term Care Insurance
- Base rate
- Childless surcharge
- Child discount (per child under 25)

#### Other Settings
- Mini-Job and Midi-Job limits
- Basic allowance (Grundfreibetrag)
- Child allowance (Kinderfreibetrag)
- Work expenses allowance (Werbungskostenpauschale)
- Commuter allowance rates

## Calculator Inputs

Users can enter the following information:

- **Gross Income**: Monthly or yearly
- **Tax Class**: 1-6
- **Region**: West or East Germany
- **Age**: For care insurance calculation
- **Number of Children**: For child benefits and care insurance discount
- **Church Tax**: Yes/No with state selection
- **Health Insurance Type**: Public or private
- **Additional Health Insurance Rate**: For public insurance
- **Private Insurance Premium**: For private insurance
- **Commute Distance**: Optional, for tax deductions

## Calculation Results

The calculator displays:

- **Summary**: Gross income, total deductions, and net income
- **Tax Breakdown**: Income tax, solidarity surcharge, church tax
- **Social Security Breakdown**: Health, pension, unemployment, and care insurance
- **Child Benefits**: If applicable
- **Effective Tax Rate**: Percentage of income going to taxes
- **Total Deduction Rate**: Percentage of all deductions

## Default Tax Years

The plugin comes pre-configured with data for:
- 2024 (based on actual values)
- 2025 (estimated values)
- 2026 (projected values)

Administrators should verify and update these values based on official announcements.

## Requirements

- WordPress 5.0 or higher
- PHP 7.4 or higher
- MySQL 5.6 or higher

## License

GPL v2 or later

## Disclaimer

This calculator is for informational purposes only. The calculations are based on standard German tax formulas and may not account for all individual circumstances. Always consult a qualified tax advisor for official tax planning.

## Support

For support and feature requests, please contact the plugin author.

## Changelog

### 1.0.0
- Initial release
- German income tax calculation
- Social security contribution calculation
- Admin dashboard for tax year configuration
- Shortcode for frontend display
- Responsive design with dark theme option
