# Visa Guide

An interactive visa guide for travel agency websites. Visitors search a country, see visa type, processing time, cost and a document checklist, and request a free consultation — without a page reload.

## Features

- **Countries** post type with a clean admin form: flag, region, visa type, processing time, cost, validity, document list, tips
- `[visa_guide]` shortcode renders a modern RTL app: gradient header, live search, region chips, country cards with hover effects, skeleton loading
- Detail **modal** with facts, a checkmarked document list and a consultation form (keyboard and screen-reader friendly, closes with Esc)
- **REST API** powered front end:
  - `GET /wp-json/visa-guide/v1/countries` — public list, cached for 12 hours with the Transients API and cleared when a country changes
  - `POST /wp-json/visa-guide/v1/leads` — consultation request with schema validation
- Consultation requests are stored as a private **Leads** post type with phone, country and travel date columns
- Persian digits in phone numbers are converted automatically
- Anti-spam for guest forms: nonce, honeypot field, rate limit of 5 requests per IP per hour
- Output escaped on the server and in JavaScript (XSS-safe)

## Usage

1. Activate the plugin → **راهنمای ویزا → افزودن کشور** and add a few countries.
2. Put `[visa_guide]` on any page.

## Developer hooks

```php
// Send each new lead to an SMS service or CRM.
add_action( 'vg_lead_created', function ( $lead_id, $country_id ) { /* ... */ }, 10, 2 );
```

## Structure

```
visa-guide/
├── visa-guide.php
├── includes/
│   ├── class-vg-post-types.php   Countries + Leads post types, meta box, admin columns
│   ├── class-vg-rest.php         REST routes, caching, validation, anti-spam
│   └── class-vg-shortcode.php    App shell + script data
└── assets/ (css, js)
```

**Requirements:** WordPress 6.0+, PHP 7.4+
