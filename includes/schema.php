<?php
/**
 * Schema.org structured data (JSON-LD) for local SEO.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Selectable schema.org business types (type => label).
 */
function localhours_get_schema_types(): array {
    return [
        'LocalBusiness'               => __('Local business (generic)', 'localhours-business-hours-local-seo-schema'),
        'Store'                       => __('Store / shop', 'localhours-business-hours-local-seo-schema'),
        'Restaurant'                  => __('Restaurant', 'localhours-business-hours-local-seo-schema'),
        'CafeOrCoffeeShop'            => __('Café', 'localhours-business-hours-local-seo-schema'),
        'Bakery'                      => __('Bakery', 'localhours-business-hours-local-seo-schema'),
        'BarOrPub'                    => __('Bar / pub', 'localhours-business-hours-local-seo-schema'),
        'FoodEstablishment'           => __('Food establishment (other)', 'localhours-business-hours-local-seo-schema'),
        'HairSalon'                   => __('Hair salon', 'localhours-business-hours-local-seo-schema'),
        'BeautySalon'                 => __('Beauty salon', 'localhours-business-hours-local-seo-schema'),
        'HealthAndBeautyBusiness'     => __('Health & beauty business', 'localhours-business-hours-local-seo-schema'),
        'MedicalBusiness'             => __('Medical practice', 'localhours-business-hours-local-seo-schema'),
        'Dentist'                     => __('Dentist', 'localhours-business-hours-local-seo-schema'),
        'Pharmacy'                    => __('Pharmacy', 'localhours-business-hours-local-seo-schema'),
        'AutoRepair'                  => __('Car repair / garage', 'localhours-business-hours-local-seo-schema'),
        'HomeAndConstructionBusiness' => __('Trades & construction', 'localhours-business-hours-local-seo-schema'),
        'ProfessionalService'         => __('Professional service', 'localhours-business-hours-local-seo-schema'),
        'LegalService'                => __('Legal service', 'localhours-business-hours-local-seo-schema'),
        'FinancialService'            => __('Financial service', 'localhours-business-hours-local-seo-schema'),
        'RealEstateAgent'             => __('Real estate agent', 'localhours-business-hours-local-seo-schema'),
        'SportsActivityLocation'      => __('Sports / fitness', 'localhours-business-hours-local-seo-schema'),
        'LodgingBusiness'             => __('Hotel / lodging', 'localhours-business-hours-local-seo-schema'),
        'Library'                     => __('Library', 'localhours-business-hours-local-seo-schema'),
        'GovernmentOffice'            => __('Government office', 'localhours-business-hours-local-seo-schema'),
    ];
}

/**
 * Active plugins that output their own LocalBusiness data (name => true).
 */
function localhours_get_schema_conflicts(): array {
    $conflicts = [];
    if (defined('WPSEO_LOCAL_VERSION') || class_exists('WPSEO_Local_Core')) {
        $conflicts[] = 'Yoast Local SEO';
    }
    if (class_exists('RankMath') && method_exists('RankMath\\Helper', 'is_module_active') && \RankMath\Helper::is_module_active('local-seo')) {
        $conflicts[] = 'Rank Math (Local SEO)';
    }
    /**
     * Filter the list of detected plugins that output LocalBusiness structured data.
     *
     * @param string[] $conflicts Plugin names.
     */
    return (array) apply_filters('localhours_schema_conflicts', $conflicts);
}

/**
 * Admin hint when another plugin already outputs LocalBusiness data.
 */
function localhours_render_schema_conflict_notice(): void {
    $conflicts = localhours_get_schema_conflicts();
    if (!$conflicts) {
        return;
    }
    ?>
    <div class="notice notice-warning inline localhours-schema-conflict">
        <p>
            <?php
            printf(
                /* translators: %s: plugin name(s), e.g. "Yoast Local SEO" */
                esc_html__('%s is active and may already output LocalBusiness structured data. To avoid duplicate data for search engines, enable only one of them – or keep ours disabled and add your opening hours there.', 'localhours-business-hours-local-seo-schema'),
                esc_html(implode(', ', $conflicts))
            );
            ?>
        </p>
    </div>
    <?php
}

/**
 * Build the LocalBusiness schema array.
 */
function localhours_get_schema_data(): array {
    $options = localhours_get_options();

    // Regular hours: one spec per identical time window, days grouped.
    $windows_by_day = [];
    foreach (localhours_get_hours() as $key => $day) {
        if (empty($day['open'])) {
            continue;
        }
        foreach (localhours_get_windows($day) as $window) {
            $windows_by_day[$window[0] . '|' . $window[1]][] = ucfirst($key);
        }
    }

    $specs = [];
    foreach ($windows_by_day as $window => $days) {
        list($opens, $closes) = explode('|', $window);
        $specs[]              = [
            '@type'     => 'OpeningHoursSpecification',
            'dayOfWeek' => $days,
            'opens'     => $opens,
            'closes'    => $closes,
        ];
    }

    // Holiday exceptions for the next 90 days.
    $today    = localhours_today();
    $specials = [];
    foreach (localhours_get_holiday_occurrences($today, localhours_add_days($today, 90)) as $occ) {
        $entry   = $occ['entry'];
        $windows = $entry['status'] === 'modified' ? localhours_get_windows($entry) : [];
        if (!$windows) {
            // "00:00 – 00:00" is the documented way to mark a day as closed.
            $windows = [['00:00', '00:00']];
        }
        foreach ($windows as $window) {
            $specials[] = [
                '@type'        => 'OpeningHoursSpecification',
                'validFrom'    => $occ['start'],
                'validThrough' => $occ['end'],
                'opens'        => $window[0],
                'closes'       => $window[1],
            ];
        }
    }

    $schema = [
        '@context'                  => 'https://schema.org',
        '@type'                     => $options['schema_type'] ?: 'LocalBusiness',
        '@id'                       => home_url('/#localbusiness'),
        'name'                      => $options['schema_name'] !== '' ? $options['schema_name'] : get_bloginfo('name'),
        'url'                       => home_url('/'),
        'openingHoursSpecification' => $specs,
    ];

    $address = array_filter([
        'streetAddress'   => $options['schema_street'],
        'postalCode'      => $options['schema_postal_code'],
        'addressLocality' => $options['schema_city'],
        'addressRegion'   => $options['schema_region'],
        'addressCountry'  => $options['schema_country'],
    ], 'strlen');
    if ($address) {
        $schema['address'] = ['@type' => 'PostalAddress'] + $address;
    }
    if ($options['schema_telephone'] !== '') {
        $schema['telephone'] = $options['schema_telephone'];
    }
    if ($specials) {
        $schema['specialOpeningHoursSpecification'] = $specials;
    }

    /**
     * Filter the LocalBusiness schema array before output,
     * e.g. to add geo coordinates, a logo or price range.
     *
     * @param array $schema The schema.org data.
     */
    return (array) apply_filters('localhours_schema_data', $schema);
}

/**
 * Print LocalBusiness JSON-LD with opening hours in the site head.
 */
function localhours_output_schema(): void {
    $options = localhours_get_options();
    $enabled = !empty($options['schema_enabled'])
        && ($options['schema_scope'] !== 'front' || is_front_page());

    /**
     * Filter whether the JSON-LD block is printed on the current page.
     *
     * @param bool $enabled Whether to output the schema.
     */
    if (!apply_filters('localhours_output_schema', $enabled)) {
        return;
    }

    // Slashes stay escaped and <, >, & are hex-encoded, so no value can close the script tag.
    echo '<script type="application/ld+json">' . wp_json_encode(localhours_get_schema_data(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) . '</script>' . "\n";
}
add_action('wp_head', 'localhours_output_schema');
