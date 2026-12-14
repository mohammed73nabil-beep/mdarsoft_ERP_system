<?php

return [

    /*
    |--------------------------------------------------------------------------
    | ZATCA Phase 2 (FATOORA) Integration Configuration
    |--------------------------------------------------------------------------
    |
    | Strictly separates Sandbox (developer), Simulation, and Production (core)
    | environments, certificate template names, and API endpoints.
    |
    */

    'default_environment' => env('ZATCA_ENVIRONMENT', 'developer'),

    /*
    |--------------------------------------------------------------------------
    | Production Safety Guard
    |--------------------------------------------------------------------------
    |
    | Prevents accidental live calls to ZATCA Production (core) unless
    | explicitly enabled in production configuration.
    |
    */
    'allow_production_calls' => (bool) env('ZATCA_ALLOW_PRODUCTION_CALLS', false),

    'http' => [
        'accept_version'  => env('ZATCA_ACCEPT_VERSION', 'V2'),
        'accept_language' => env('ZATCA_ACCEPT_LANGUAGE', 'ar'),
        'timeout'         => (int) env('ZATCA_HTTP_TIMEOUT', 25),
        'connect_timeout' => (int) env('ZATCA_HTTP_CONNECT_TIMEOUT', 10),
    ],

    'crypto' => [
        'curve'                    => 'secp256k1',
        'digest_alg'               => 'sha256',
        'certificate_template_oid' => '1.3.6.1.4.1.311.20.2',
    ],

    'environments' => [
        'developer' => [
            'label'         => 'Sandbox / Developer Portal',
            'base_url'      => env('ZATCA_DEVELOPER_URL', 'https://gw-fatoora.zatca.gov.sa/e-invoicing/developer-portal'),
            'template_name' => 'TSTZATCA-Code-Signing',
        ],
        'simulation' => [
            'label'         => 'Simulation Portal',
            'base_url'      => env('ZATCA_SIMULATION_URL', 'https://gw-fatoora.zatca.gov.sa/e-invoicing/simulation'),
            'template_name' => 'PREZATCA-Code-Signing',
        ],
        'core' => [
            'label'         => 'Production Portal (Core)',
            'base_url'      => env('ZATCA_CORE_URL', 'https://gw-fatoora.zatca.gov.sa/e-invoicing/core'),
            'template_name' => 'ZATCA-Code-Signing',
        ],
    ],

    'paths' => [
        'compliance_csid'     => '/compliance',
        'compliance_invoices' => '/compliance/invoices',
        'production_csids'    => '/production/csids',
        'clearance_single'    => '/invoices/clearance/single',
        'reporting_single'    => '/invoices/reporting/single',
    ],

    /*
    |--------------------------------------------------------------------------
    | Required Compliance Checks per Invoice Type 4-bit Mask
    |--------------------------------------------------------------------------
    |
    | Bit 1 (1xxx): Standard (B2B) Tax Invoices
    | Bit 2 (x1xx): Simplified (B2C) Tax Invoices
    |
    */
    'compliance_checks_by_mask' => [
        '1000' => [
            'standard_invoice',
            'standard_credit_note',
            'standard_debit_note',
        ],
        '0100' => [
            'simplified_invoice',
            'simplified_credit_note',
            'simplified_debit_note',
        ],
        '1100' => [
            'standard_invoice',
            'standard_credit_note',
            'standard_debit_note',
            'simplified_invoice',
            'simplified_credit_note',
            'simplified_debit_note',
        ],
    ],

];
