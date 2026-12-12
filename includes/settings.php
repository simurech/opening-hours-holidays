<?php
/**
 * Settings: opening hours, holidays, options, design.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Admin menu.
 */
function localhours_admin_menu() {
    add_menu_page(
        __('Opening Hours', 'localhours-business-hours-local-seo-schema'),
        __('Opening Hours', 'localhours-business-hours-local-seo-schema'),
        'manage_options',
        'localhours-settings',
        'localhours_settings_page',
        'dashicons-clock',
        26
    );
}
add_action('admin_menu', 'localhours_admin_menu');

/**
 * Register settings.
 */
function localhours_register_settings(): void {
    $settings = [
        'localhours_hours'    => 'localhours_sanitize_hours',
        'localhours_holidays' => 'localhours_sanitize_holidays',
        'localhours_options'  => 'localhours_sanitize_options',
        'localhours_design'   => 'localhours_sanitize_design',
    ];
    foreach ($settings as $option => $callback) {
        register_setting('localhours_settings', $option, [
            'type'              => 'array',
            'default'           => [],
            'show_in_rest'      => false,
            'sanitize_callback' => $callback,
        ]);
    }
}
add_action('admin_init', 'localhours_register_settings');

/**
 * Add a settings error once per request (sanitize callbacks can run twice
 * when an option is created for the first time).
 */
function localhours_add_settings_notice(string $code, string $message): void {
    static $added = [];
    if (isset($added[$code])) {
        return;
    }
    $added[$code] = true;
    add_settings_error('localhours_settings', $code, $message, 'warning');
}

/**
 * Weekdays ordered according to "Week Starts On" (Settings → General).
 */
function localhours_get_weekdays_ordered(): array {
    $weekdays = localhours_get_weekdays();
    $keys     = ['sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday'];
    $start    = (int) get_option('start_of_week', 1);
    $start    = ($start >= 0 && $start <= 6) ? $start : 1;

    $ordered = [];
    for ($i = 0; $i < 7; $i++) {
        $key           = $keys[($start + $i) % 7];
        $ordered[$key] = $weekdays[$key];
    }
    return $ordered;
}

/**
 * Normalize two time windows.
 *
 * A window needs both times and must not start and end at the same time.
 * A closing time earlier than the opening time means the window ends on the
 * following day (e.g. 22:00 – 02:00). Incomplete windows are cleared and
 * reported via $had_issue; a lone second window moves up to the first slot.
 */
function localhours_normalize_windows(array $input, bool &$had_issue = false): array {
    $windows = [];
    foreach ([1, 2] as $n) {
        $open  = localhours_sanitize_time($input['open' . $n] ?? '');
        $close = localhours_sanitize_time($input['close' . $n] ?? '');
        if ($open === '' && $close === '') {
            continue;
        }
        if ($open === '' || $close === '' || $open === $close) {
            $had_issue = true;
            continue;
        }
        $windows[] = [$open, $close];
    }

    return [
        'open1'  => $windows[0][0] ?? '',
        'close1' => $windows[0][1] ?? '',
        'open2'  => $windows[1][0] ?? '',
        'close2' => $windows[1][1] ?? '',
    ];
}

/**
 * Weekday keys in display order with translated labels.
 */
function localhours_get_weekdays(): array {
    return [
        'monday'    => __('Monday', 'localhours-business-hours-local-seo-schema'),
        'tuesday'   => __('Tuesday', 'localhours-business-hours-local-seo-schema'),
        'wednesday' => __('Wednesday', 'localhours-business-hours-local-seo-schema'),
        'thursday'  => __('Thursday', 'localhours-business-hours-local-seo-schema'),
        'friday'    => __('Friday', 'localhours-business-hours-local-seo-schema'),
        'saturday'  => __('Saturday', 'localhours-business-hours-local-seo-schema'),
        'sunday'    => __('Sunday', 'localhours-business-hours-local-seo-schema'),
    ];
}

/**
 * Default weekly hours.
 */
function localhours_get_hours_defaults() {
    $defaults = [];
    foreach (array_keys(localhours_get_weekdays()) as $key) {
        $defaults[$key] = [
            'open'   => ($key !== 'sunday') ? 1 : 0,
            'open1'  => '09:00',
            'close1' => '12:00',
            'open2'  => '13:30',
            'close2' => '18:00',
        ];
    }
    return $defaults;
}

/**
 * Weekly hours (cached per request).
 */
function localhours_get_hours() {
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }
    $saved  = get_option('localhours_hours', []);
    $cached = wp_parse_args($saved, localhours_get_hours_defaults());
    return $cached;
}

/**
 * Holiday entries (cached per request).
 */
function localhours_get_holidays(): array {
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }
    $cached = [];
    foreach ((array) get_option('localhours_holidays', []) as $entry) {
        if (is_array($entry) && !empty($entry['date'])) {
            $cached[] = wp_parse_args($entry, localhours_get_holiday_defaults());
        }
    }
    return $cached;
}

/**
 * General options (cached per request).
 */
function localhours_get_options(): array {
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }
    $cached = wp_parse_args(get_option('localhours_options', []), localhours_get_options_defaults());
    return $cached;
}

/**
 * Default general options.
 */
function localhours_get_options_defaults(): array {
    return [
        'show_status'        => 0,
        'soon_minutes'       => 30,
        'schema_enabled'     => 0,
        'schema_name'        => '',
        'schema_type'        => 'LocalBusiness',
        'schema_scope'       => 'all',
        'schema_street'      => '',
        'schema_postal_code' => '',
        'schema_city'        => '',
        'schema_region'      => '',
        'schema_country'     => '',
        'schema_telephone'   => '',
    ];
}

/**
 * Default design values.
 */
function localhours_get_design_defaults() {
    return [
        'today_bg'      => '#000000',
        'today_text'    => '#ffffff',
        'zebra_color'   => '#f9f9f9',
        'zebra_enabled' => 1,
        'text_muted'    => '#666666',
        'text_faint'    => '#999999',
        'closed_color'  => '#c62828',
        'open_bg'       => '#e8f5e9',
        'open_text'     => '#2e7d32',
        'open_dot'      => '#4caf50',
        'closed_bg'     => '#ffebee',
        'closed_text'   => '#c62828',
        'closed_dot'    => '#f44336',
    ];
}

/**
 * Design settings (cached per request).
 */
function localhours_get_design() {
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }
    $cached = wp_parse_args(get_option('localhours_design', []), localhours_get_design_defaults());
    return $cached;
}

/**
 * Sanitize: weekly hours.
 */
function localhours_sanitize_hours($input) {
    $input     = is_array($input) ? $input : [];
    $sanitized = [];
    $had_issue = false;
    foreach (array_keys(localhours_get_weekdays()) as $key) {
        $day             = is_array($input[$key] ?? null) ? $input[$key] : [];
        $sanitized[$key] = ['open' => isset($day['open']) ? 1 : 0] + localhours_normalize_windows($day, $had_issue);
    }
    if ($had_issue) {
        localhours_add_settings_notice(
            'localhours_hours_incomplete',
            __('Some opening hours were incomplete or started and ended at the same time and have been removed. Please check your weekly hours.', 'localhours-business-hours-local-seo-schema')
        );
    }
    return $sanitized;
}

/**
 * Sanitize: holiday entries.
 *
 * Validates dates, deduplicates by date and drops entries
 * that are more than 90 days in the past.
 */
function localhours_sanitize_holidays($input) {
    if (!is_array($input)) {
        return [];
    }

    $cutoff    = wp_date('Y-m-d', time() - 90 * DAY_IN_SECONDS);
    $sanitized = [];
    $had_issue = false;

    foreach ($input as $item) {
        if (!is_array($item)) {
            continue;
        }
        $date = localhours_sanitize_date($item['date'] ?? '');
        if ($date === '') {
            continue;
        }
        $status = (isset($item['status']) && in_array($item['status'], ['closed', 'modified'], true))
            ? $item['status']
            : 'closed';

        $recurring = !empty($item['recurring']) ? 1 : 0;
        $date_end  = localhours_sanitize_date($item['date_end'] ?? '');
        if ($date_end !== '' && $date_end <= $date) {
            $date_end = '';
        }
        if ($date_end !== '' && localhours_days_between($date, $date_end) > LOCALHOURS_MAX_RANGE_DAYS) {
            $date_end  = localhours_add_days($date, LOCALHOURS_MAX_RANGE_DAYS);
            $had_issue = true;
        }
        // One-off entries are cleaned up 90 days after their last day.
        if (!$recurring && ($date_end ?: $date) < $cutoff) {
            continue;
        }

        $windows = $status === 'modified'
            ? localhours_normalize_windows($item, $had_issue)
            : ['open1' => '', 'close1' => '', 'open2' => '', 'close2' => ''];

        // Last entry for a start date wins.
        $sanitized[$date . '|' . $recurring] = [
            'date'      => $date,
            'date_end'  => $date_end,
            'recurring' => $recurring,
            'status'    => $status,
        ] + $windows + [
            'note' => sanitize_text_field($item['note'] ?? ''),
        ];
    }

    if ($had_issue) {
        localhours_add_settings_notice(
            'localhours_holidays_incomplete',
            __('Some holiday entries were incomplete or too long (maximum one year) and have been adjusted. Please check your exceptions.', 'localhours-business-hours-local-seo-schema')
        );
    }

    ksort($sanitized);
    return array_values($sanitized);
}

/**
 * Sanitize: general options.
 */
function localhours_sanitize_options($input): array {
    $input = is_array($input) ? $input : [];
    $type  = sanitize_text_field($input['schema_type'] ?? 'LocalBusiness');

    return [
        'show_status'        => isset($input['show_status']) ? 1 : 0,
        'soon_minutes'       => min(240, max(0, absint($input['soon_minutes'] ?? 30))),
        'schema_enabled'     => isset($input['schema_enabled']) ? 1 : 0,
        'schema_name'        => sanitize_text_field($input['schema_name'] ?? ''),
        'schema_type'        => array_key_exists($type, localhours_get_schema_types()) ? $type : 'LocalBusiness',
        'schema_scope'       => (($input['schema_scope'] ?? 'all') === 'front') ? 'front' : 'all',
        'schema_street'      => sanitize_text_field($input['schema_street'] ?? ''),
        'schema_postal_code' => sanitize_text_field($input['schema_postal_code'] ?? ''),
        'schema_city'        => sanitize_text_field($input['schema_city'] ?? ''),
        'schema_region'      => sanitize_text_field($input['schema_region'] ?? ''),
        'schema_country'     => strtoupper(substr(preg_replace('/[^A-Za-z]/', '', (string) ($input['schema_country'] ?? '')), 0, 2)),
        'schema_telephone'   => preg_replace('/[^0-9+()\/ .-]/', '', sanitize_text_field($input['schema_telephone'] ?? '')),
    ];
}

/**
 * Sanitize: design settings.
 */
function localhours_sanitize_design($input) {
    $input     = is_array($input) ? $input : [];
    $sanitized = [];
    $defaults  = localhours_get_design_defaults();

    foreach ($defaults as $field => $default) {
        if ($field === 'zebra_enabled') {
            continue;
        }
        if (isset($input[$field])) {
            $color             = sanitize_hex_color($input[$field]);
            $sanitized[$field] = $color ?: $default;
        }
    }

    $sanitized['zebra_enabled'] = isset($input['zebra_enabled']) ? 1 : 0;
    return $sanitized;
}

/**
 * Sanitize a time string (HH:MM, 24h).
 */
function localhours_sanitize_time($time) {
    $time = sanitize_text_field((string) $time);
    if (preg_match('/^([01]?[0-9]|2[0-3]):([0-5][0-9])$/', $time, $m)) {
        // Zero-pad so times compare correctly as strings ("09:00" < "10:00").
        return sprintf('%02d:%s', (int) $m[1], $m[2]);
    }
    return '';
}

/**
 * Sanitize a date string (Y-m-d). Returns '' if invalid.
 */
function localhours_sanitize_date($date) {
    $date = sanitize_text_field($date);
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $m)) {
        return '';
    }
    if (!checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
        return '';
    }
    return $date;
}

/**
 * Render one holiday table row (used for saved entries; the JS template
 * for new rows lives in admin/admin.js and must be kept in sync).
 */
function localhours_render_holiday_row(int $index, array $entry, bool $is_past): void {
    $n = 'localhours_holidays[' . $index . ']';
    ?>
    <tr class="<?php echo $is_past ? 'localhours-past' : ''; ?>">
        <td class="localhours-holiday-dates">
            <input type="date" name="<?php echo esc_attr($n); ?>[date]" value="<?php echo esc_attr($entry['date']); ?>" aria-label="<?php esc_attr_e('From', 'localhours-business-hours-local-seo-schema'); ?>" required>
            <span>–</span>
            <input type="date" name="<?php echo esc_attr($n); ?>[date_end]" value="<?php echo esc_attr($entry['date_end']); ?>" aria-label="<?php esc_attr_e('To (optional)', 'localhours-business-hours-local-seo-schema'); ?>">
        </td>
        <td class="localhours-col-recurring">
            <input type="checkbox" name="<?php echo esc_attr($n); ?>[recurring]" value="1" <?php checked($entry['recurring'], 1); ?> aria-label="<?php esc_attr_e('Every year', 'localhours-business-hours-local-seo-schema'); ?>">
        </td>
        <td>
            <select name="<?php echo esc_attr($n); ?>[status]" class="localhours-status-select">
                <option value="closed" <?php selected($entry['status'], 'closed'); ?>><?php esc_html_e('Closed', 'localhours-business-hours-local-seo-schema'); ?></option>
                <option value="modified" <?php selected($entry['status'], 'modified'); ?>><?php esc_html_e('Modified hours', 'localhours-business-hours-local-seo-schema'); ?></option>
            </select>
        </td>
        <td class="localhours-holiday-times">
            <input type="time" name="<?php echo esc_attr($n); ?>[open1]" value="<?php echo esc_attr($entry['open1']); ?>" class="localhours-time-input">
            <span>–</span>
            <input type="time" name="<?php echo esc_attr($n); ?>[close1]" value="<?php echo esc_attr($entry['close1']); ?>" class="localhours-time-input">
            <span class="localhours-window-sep">/</span>
            <input type="time" name="<?php echo esc_attr($n); ?>[open2]" value="<?php echo esc_attr($entry['open2']); ?>" class="localhours-time-input">
            <span>–</span>
            <input type="time" name="<?php echo esc_attr($n); ?>[close2]" value="<?php echo esc_attr($entry['close2']); ?>" class="localhours-time-input">
        </td>
        <td>
            <input type="text" name="<?php echo esc_attr($n); ?>[note]" value="<?php echo esc_attr($entry['note']); ?>" placeholder="<?php echo esc_attr__('e.g. Public holiday', 'localhours-business-hours-local-seo-schema'); ?>" class="regular-text">
        </td>
        <td>
            <button type="button" class="button localhours-remove-row" aria-label="<?php echo esc_attr__('Remove entry', 'localhours-business-hours-local-seo-schema'); ?>">×</button>
        </td>
    </tr>
    <?php
}

/**
 * Settings page.
 */
function localhours_settings_page() {
    if (!current_user_can('manage_options')) {
        return;
    }

    $weekdays = localhours_get_weekdays_ordered();
    $hours    = localhours_get_hours();
    $holidays = localhours_get_holidays();
    $options  = localhours_get_options();
    $design   = localhours_get_design();
    $today    = current_time('Y-m-d');
    ?>
    <div class="wrap">
        <h1><?php esc_html_e('Opening Hours', 'localhours-business-hours-local-seo-schema'); ?></h1>
        <?php settings_errors(); ?>

        <form method="post" action="options.php">
            <?php settings_fields('localhours_settings'); ?>

            <h2><?php esc_html_e('Regular opening hours', 'localhours-business-hours-local-seo-schema'); ?></h2>
            <p class="description"><?php esc_html_e('Times are shown in the time format and week order configured under Settings → General. A closing time earlier than the opening time ends on the following day (e.g. 22:00 – 02:00).', 'localhours-business-hours-local-seo-schema'); ?></p>
            <table class="widefat localhours-hours-table">
                <thead>
                    <tr>
                        <th class="localhours-col-day"><?php esc_html_e('Day', 'localhours-business-hours-local-seo-schema'); ?></th>
                        <th class="localhours-col-open"><?php esc_html_e('Open', 'localhours-business-hours-local-seo-schema'); ?></th>
                        <th><?php esc_html_e('Time window 1 (e.g. morning)', 'localhours-business-hours-local-seo-schema'); ?></th>
                        <th><?php esc_html_e('Time window 2 (e.g. afternoon)', 'localhours-business-hours-local-seo-schema'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($weekdays as $key => $label):
                        $day = $hours[$key];
                    ?>
                    <tr>
                        <td><strong><?php echo esc_html($label); ?></strong></td>
                        <td>
                            <input type="checkbox"
                                   name="localhours_hours[<?php echo esc_attr($key); ?>][open]"
                                   value="1"
                                   class="localhours-open-toggle"
                                   data-day="<?php echo esc_attr($key); ?>"
                                   <?php checked($day['open'], 1); ?>>
                        </td>
                        <td class="localhours-times-cell" data-day="<?php echo esc_attr($key); ?>">
                            <input type="time"
                                   name="localhours_hours[<?php echo esc_attr($key); ?>][open1]"
                                   value="<?php echo esc_attr($day['open1']); ?>"
                                   class="localhours-time-input">
                            <span>–</span>
                            <input type="time"
                                   name="localhours_hours[<?php echo esc_attr($key); ?>][close1]"
                                   value="<?php echo esc_attr($day['close1']); ?>"
                                   class="localhours-time-input">
                        </td>
                        <td class="localhours-times-cell" data-day="<?php echo esc_attr($key); ?>">
                            <input type="time"
                                   name="localhours_hours[<?php echo esc_attr($key); ?>][open2]"
                                   value="<?php echo esc_attr($day['open2']); ?>"
                                   class="localhours-time-input">
                            <span>–</span>
                            <input type="time"
                                   name="localhours_hours[<?php echo esc_attr($key); ?>][close2]"
                                   value="<?php echo esc_attr($day['close2']); ?>"
                                   class="localhours-time-input">
                            <span class="description localhours-hint"><?php esc_html_e('Leave empty if there is no break', 'localhours-business-hours-local-seo-schema'); ?></span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <h2 class="localhours-section"><?php esc_html_e('Holidays & exceptions', 'localhours-business-hours-local-seo-schema'); ?></h2>
            <p class="description"><?php esc_html_e('Public holidays, company holidays or deviating hours on specific dates. Fill in "to" for a date range (e.g. company holidays) and tick "Every year" for dates that repeat annually. One-off entries more than 90 days in the past are removed automatically when saving.', 'localhours-business-hours-local-seo-schema'); ?></p>

            <table class="widefat localhours-holidays-table">
                <thead>
                    <tr>
                        <th class="localhours-col-date"><?php esc_html_e('Date (from – to)', 'localhours-business-hours-local-seo-schema'); ?></th>
                        <th class="localhours-col-recurring"><?php esc_html_e('Every year', 'localhours-business-hours-local-seo-schema'); ?></th>
                        <th class="localhours-col-status"><?php esc_html_e('Status', 'localhours-business-hours-local-seo-schema'); ?></th>
                        <th><?php esc_html_e('Hours (if modified)', 'localhours-business-hours-local-seo-schema'); ?></th>
                        <th class="localhours-col-note"><?php esc_html_e('Note', 'localhours-business-hours-local-seo-schema'); ?></th>
                        <th class="localhours-col-remove"></th>
                    </tr>
                </thead>
                <tbody id="localhours-holidays-body" data-next-index="<?php echo esc_attr(count($holidays)); ?>">
                    <?php foreach ($holidays as $index => $entry):
                        localhours_render_holiday_row((int) $index, $entry, !$entry['recurring'] && ($entry['date_end'] ?: $entry['date']) < $today);
                    endforeach; ?>
                </tbody>
            </table>

            <p>
                <button type="button" class="button" id="localhours-add-holiday">+ <?php esc_html_e('Add entry', 'localhours-business-hours-local-seo-schema'); ?></button>
            </p>

            <h2 class="localhours-section"><?php esc_html_e('Options', 'localhours-business-hours-local-seo-schema'); ?></h2>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><?php esc_html_e('Show "Open now" status', 'localhours-business-hours-local-seo-schema'); ?></th>
                    <td>
                        <label>
                            <input type="checkbox"
                                   name="localhours_options[show_status]"
                                   value="1"
                                   <?php checked($options['show_status'], 1); ?>>
                            <?php
                            printf(
                                /* translators: %s: shortcode name */
                                esc_html__('Show whether the business is currently open in the %s shortcode', 'localhours-business-hours-local-seo-schema'),
                                '<code>[localhours_today]</code>'
                            );
                            ?>
                        </label>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="localhours-soon-minutes"><?php esc_html_e('"Opens soon / Closes soon"', 'localhours-business-hours-local-seo-schema'); ?></label></th>
                    <td>
                        <input type="number" id="localhours-soon-minutes" name="localhours_options[soon_minutes]" value="<?php echo esc_attr((string) $options['soon_minutes']); ?>" min="0" max="240" step="5" class="small-text">
                        <?php esc_html_e('minutes', 'localhours-business-hours-local-seo-schema'); ?>
                        <p class="description"><?php esc_html_e('The status badge shows "Opens soon" or "Closes soon" within this many minutes before a change. 0 disables the hint.', 'localhours-business-hours-local-seo-schema'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Schema.org structured data', 'localhours-business-hours-local-seo-schema'); ?></th>
                    <td>
                        <label>
                            <input type="checkbox"
                                   name="localhours_options[schema_enabled]"
                                   value="1"
                                   <?php checked($options['schema_enabled'], 1); ?>>
                            <?php esc_html_e('Add LocalBusiness structured data (JSON-LD) with your opening hours to every page — helps search engines display your hours', 'localhours-business-hours-local-seo-schema'); ?>
                        </label>
                        <?php localhours_render_schema_conflict_notice(); ?>
                    </td>
                </tr>
                <tr class="localhours-schema-field">
                    <th scope="row"><label for="localhours-schema-name"><?php esc_html_e('Business name', 'localhours-business-hours-local-seo-schema'); ?></label></th>
                    <td>
                        <input type="text" id="localhours-schema-name" name="localhours_options[schema_name]" value="<?php echo esc_attr($options['schema_name']); ?>" class="regular-text" placeholder="<?php echo esc_attr(get_bloginfo('name')); ?>">
                        <p class="description"><?php esc_html_e('Leave empty to use the site title.', 'localhours-business-hours-local-seo-schema'); ?></p>
                    </td>
                </tr>
                <tr class="localhours-schema-field">
                    <th scope="row"><label for="localhours-schema-type"><?php esc_html_e('Business type', 'localhours-business-hours-local-seo-schema'); ?></label></th>
                    <td>
                        <select id="localhours-schema-type" name="localhours_options[schema_type]">
                            <?php foreach (localhours_get_schema_types() as $type => $label): ?>
                                <option value="<?php echo esc_attr($type); ?>" <?php selected($options['schema_type'], $type); ?>><?php echo esc_html($label); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                </tr>
                <tr class="localhours-schema-field">
                    <th scope="row"><?php esc_html_e('Address', 'localhours-business-hours-local-seo-schema'); ?></th>
                    <td>
                        <p><input type="text" name="localhours_options[schema_street]" value="<?php echo esc_attr($options['schema_street']); ?>" class="regular-text" placeholder="<?php esc_attr_e('Street and number', 'localhours-business-hours-local-seo-schema'); ?>" aria-label="<?php esc_attr_e('Street and number', 'localhours-business-hours-local-seo-schema'); ?>"></p>
                        <p>
                            <input type="text" name="localhours_options[schema_postal_code]" value="<?php echo esc_attr($options['schema_postal_code']); ?>" class="small-text" placeholder="<?php esc_attr_e('Postal code', 'localhours-business-hours-local-seo-schema'); ?>" aria-label="<?php esc_attr_e('Postal code', 'localhours-business-hours-local-seo-schema'); ?>">
                            <input type="text" name="localhours_options[schema_city]" value="<?php echo esc_attr($options['schema_city']); ?>" placeholder="<?php esc_attr_e('City', 'localhours-business-hours-local-seo-schema'); ?>" aria-label="<?php esc_attr_e('City', 'localhours-business-hours-local-seo-schema'); ?>">
                        </p>
                        <p>
                            <input type="text" name="localhours_options[schema_region]" value="<?php echo esc_attr($options['schema_region']); ?>" placeholder="<?php esc_attr_e('Region / canton / state', 'localhours-business-hours-local-seo-schema'); ?>" aria-label="<?php esc_attr_e('Region / canton / state', 'localhours-business-hours-local-seo-schema'); ?>">
                            <input type="text" name="localhours_options[schema_country]" value="<?php echo esc_attr($options['schema_country']); ?>" class="small-text" maxlength="2" placeholder="CH" aria-label="<?php esc_attr_e('Country code (2 letters)', 'localhours-business-hours-local-seo-schema'); ?>">
                        </p>
                        <p class="description"><?php esc_html_e('Search engines need an address to show your business with its hours. Country as a two-letter code, e.g. CH, DE, AT.', 'localhours-business-hours-local-seo-schema'); ?></p>
                    </td>
                </tr>
                <tr class="localhours-schema-field">
                    <th scope="row"><label for="localhours-schema-telephone"><?php esc_html_e('Telephone', 'localhours-business-hours-local-seo-schema'); ?></label></th>
                    <td>
                        <input type="tel" id="localhours-schema-telephone" name="localhours_options[schema_telephone]" value="<?php echo esc_attr($options['schema_telephone']); ?>" class="regular-text" placeholder="+41 44 123 45 67">
                    </td>
                </tr>
                <tr class="localhours-schema-field">
                    <th scope="row"><?php esc_html_e('Output on', 'localhours-business-hours-local-seo-schema'); ?></th>
                    <td>
                        <label><input type="radio" name="localhours_options[schema_scope]" value="all" <?php checked($options['schema_scope'], 'all'); ?>> <?php esc_html_e('All pages', 'localhours-business-hours-local-seo-schema'); ?></label><br>
                        <label><input type="radio" name="localhours_options[schema_scope]" value="front" <?php checked($options['schema_scope'], 'front'); ?>> <?php esc_html_e('Front page only', 'localhours-business-hours-local-seo-schema'); ?></label>
                    </td>
                </tr>
            </table>

            <h2 class="localhours-section"><?php esc_html_e('Design', 'localhours-business-hours-local-seo-schema'); ?></h2>
            <p class="description">
                <?php esc_html_e('Font and primary text color are inherited from your theme. The colors below can be customized.', 'localhours-business-hours-local-seo-schema'); ?>
            </p>

            <h3><?php esc_html_e('Text & table', 'localhours-business-hours-local-seo-schema'); ?></h3>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><?php esc_html_e('Muted text color', 'localhours-business-hours-local-seo-schema'); ?></th>
                    <td>
                        <input type="color" name="localhours_design[text_muted]" value="<?php echo esc_attr($design['text_muted']); ?>">
                        <code><?php echo esc_html($design['text_muted']); ?></code>
                        <p class="description"><?php esc_html_e('Used for times and secondary information (default: #666666)', 'localhours-business-hours-local-seo-schema'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Faint text color', 'localhours-business-hours-local-seo-schema'); ?></th>
                    <td>
                        <input type="color" name="localhours_design[text_faint]" value="<?php echo esc_attr($design['text_faint']); ?>">
                        <code><?php echo esc_html($design['text_faint']); ?></code>
                        <p class="description"><?php esc_html_e('Used for notes and additions in brackets (default: #999999)', 'localhours-business-hours-local-seo-schema'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Zebra stripes', 'localhours-business-hours-local-seo-schema'); ?></th>
                    <td>
                        <label>
                            <input type="checkbox" name="localhours_design[zebra_enabled]" value="1" <?php checked($design['zebra_enabled'], 1); ?>>
                            <?php esc_html_e('Add a background color to odd rows', 'localhours-business-hours-local-seo-schema'); ?>
                        </label>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Zebra stripe color', 'localhours-business-hours-local-seo-schema'); ?></th>
                    <td>
                        <input type="color" name="localhours_design[zebra_color]" value="<?php echo esc_attr($design['zebra_color']); ?>">
                        <code><?php echo esc_html($design['zebra_color']); ?></code>
                    </td>
                </tr>
            </table>

            <h3 class="localhours-subsection"><?php esc_html_e('"Today" marker', 'localhours-business-hours-local-seo-schema'); ?></h3>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><?php esc_html_e('Background color', 'localhours-business-hours-local-seo-schema'); ?></th>
                    <td>
                        <input type="color" name="localhours_design[today_bg]" value="<?php echo esc_attr($design['today_bg']); ?>">
                        <code><?php echo esc_html($design['today_bg']); ?></code>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Text color', 'localhours-business-hours-local-seo-schema'); ?></th>
                    <td>
                        <input type="color" name="localhours_design[today_text]" value="<?php echo esc_attr($design['today_text']); ?>">
                        <code><?php echo esc_html($design['today_text']); ?></code>
                    </td>
                </tr>
            </table>

            <h3 class="localhours-subsection"><?php esc_html_e('Status colors', 'localhours-business-hours-local-seo-schema'); ?></h3>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><?php esc_html_e('"Closed" text color', 'localhours-business-hours-local-seo-schema'); ?></th>
                    <td>
                        <input type="color" name="localhours_design[closed_color]" value="<?php echo esc_attr($design['closed_color']); ?>">
                        <code><?php echo esc_html($design['closed_color']); ?></code>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('"Open now" badge', 'localhours-business-hours-local-seo-schema'); ?></th>
                    <td>
                        <label><?php esc_html_e('Background', 'localhours-business-hours-local-seo-schema'); ?></label>
                        <input type="color" name="localhours_design[open_bg]" value="<?php echo esc_attr($design['open_bg']); ?>">
                        <code><?php echo esc_html($design['open_bg']); ?></code>
                        &nbsp;&nbsp;
                        <label><?php esc_html_e('Text', 'localhours-business-hours-local-seo-schema'); ?></label>
                        <input type="color" name="localhours_design[open_text]" value="<?php echo esc_attr($design['open_text']); ?>">
                        <code><?php echo esc_html($design['open_text']); ?></code>
                        &nbsp;&nbsp;
                        <label><?php esc_html_e('Dot', 'localhours-business-hours-local-seo-schema'); ?></label>
                        <input type="color" name="localhours_design[open_dot]" value="<?php echo esc_attr($design['open_dot']); ?>">
                        <code><?php echo esc_html($design['open_dot']); ?></code>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('"Currently closed" badge', 'localhours-business-hours-local-seo-schema'); ?></th>
                    <td>
                        <label><?php esc_html_e('Background', 'localhours-business-hours-local-seo-schema'); ?></label>
                        <input type="color" name="localhours_design[closed_bg]" value="<?php echo esc_attr($design['closed_bg']); ?>">
                        <code><?php echo esc_html($design['closed_bg']); ?></code>
                        &nbsp;&nbsp;
                        <label><?php esc_html_e('Text', 'localhours-business-hours-local-seo-schema'); ?></label>
                        <input type="color" name="localhours_design[closed_text]" value="<?php echo esc_attr($design['closed_text']); ?>">
                        <code><?php echo esc_html($design['closed_text']); ?></code>
                        &nbsp;&nbsp;
                        <label><?php esc_html_e('Dot', 'localhours-business-hours-local-seo-schema'); ?></label>
                        <input type="color" name="localhours_design[closed_dot]" value="<?php echo esc_attr($design['closed_dot']); ?>">
                        <code><?php echo esc_html($design['closed_dot']); ?></code>
                    </td>
                </tr>
            </table>

            <?php submit_button(__('Save settings', 'localhours-business-hours-local-seo-schema')); ?>
        </form>

        <?php localhours_render_csv_section(); ?>

        <hr class="localhours-section">

        <h2><?php esc_html_e('Shortcode reference', 'localhours-business-hours-local-seo-schema'); ?></h2>
        <div class="localhours-doc-box">
            <h3><?php esc_html_e('Weekly overview', 'localhours-business-hours-local-seo-schema'); ?></h3>
            <code class="localhours-doc-code">[localhours]</code>
            <p><?php esc_html_e('Shows a table with all weekdays and the regular opening hours. The current day is highlighted.', 'localhours-business-hours-local-seo-schema'); ?></p>
            <ul class="localhours-doc-list">
                <li><code>title="…"</code> – <?php esc_html_e('Optional title above the table', 'localhours-business-hours-local-seo-schema'); ?></li>
                <li><code>title_tag="h2"</code> – <?php esc_html_e('HTML tag for the title (default: h2)', 'localhours-business-hours-local-seo-schema'); ?></li>
            </ul>

            <h3><?php esc_html_e('Today', 'localhours-business-hours-local-seo-schema'); ?></h3>
            <code class="localhours-doc-code">[localhours_today]</code>
            <p><?php esc_html_e('Shows only the current day. Holiday exceptions are applied automatically.', 'localhours-business-hours-local-seo-schema'); ?></p>

            <h3><?php esc_html_e('Holidays & exceptions', 'localhours-business-hours-local-seo-schema'); ?></h3>
            <code class="localhours-doc-code">[localhours_holidays]</code>
            <p><?php esc_html_e('Shows upcoming holidays and exceptions.', 'localhours-business-hours-local-seo-schema'); ?></p>
            <ul class="localhours-doc-list">
                <li><code>days="30"</code> – <?php esc_html_e('Only entries up to X days in the future (default: 30)', 'localhours-business-hours-local-seo-schema'); ?></li>
                <li><code>limit="5"</code> – <?php esc_html_e('Maximum number of entries (optional)', 'localhours-business-hours-local-seo-schema'); ?></li>
                <li><code>title="…"</code> – <?php esc_html_e('Optional title (only shown if there are entries)', 'localhours-business-hours-local-seo-schema'); ?></li>
                <li><code>title_tag="h2"</code> – <?php esc_html_e('HTML tag for the title (default: h2)', 'localhours-business-hours-local-seo-schema'); ?></li>
            </ul>

            <h3><?php esc_html_e('Compact overview (footer/sidebar)', 'localhours-business-hours-local-seo-schema'); ?></h3>
            <code class="localhours-doc-code">[localhours_compact]</code>
            <p><?php esc_html_e('Space-saving list. Consecutive days with identical hours are grouped automatically (e.g. "Monday – Friday").', 'localhours-business-hours-local-seo-schema'); ?></p>
            <ul class="localhours-doc-list">
                <li><code>status="1"</code> – <?php esc_html_e('Show the "Open now / Currently closed" badge', 'localhours-business-hours-local-seo-schema'); ?></li>
                <li><code>title="…"</code> – <?php esc_html_e('Optional title', 'localhours-business-hours-local-seo-schema'); ?></li>
                <li><code>title_tag="h3"</code> – <?php esc_html_e('HTML tag for the title (default: h3)', 'localhours-business-hours-local-seo-schema'); ?></li>
            </ul>

            <h3><?php esc_html_e('Conditional content', 'localhours-business-hours-local-seo-schema'); ?></h3>
            <code class="localhours-doc-code">[localhours_if_open]…[/localhours_if_open]</code>
            <code class="localhours-doc-code">[localhours_if_closed]…[/localhours_if_closed]</code>
            <p><?php esc_html_e('Shows the enclosed content only while the business is open or closed, e.g. a "Call us now" button. Works with page caching.', 'localhours-business-hours-local-seo-schema'); ?></p>
            <ul class="localhours-doc-list">
                <li><code>inline="1"</code> – <?php esc_html_e('Render inline (span) instead of as a block (div)', 'localhours-business-hours-local-seo-schema'); ?></li>
            </ul>

            <h3><?php esc_html_e('Block editor', 'localhours-business-hours-local-seo-schema'); ?></h3>
            <p><?php esc_html_e('All views are also available as the "Opening Hours" block, including a live preview in the editor.', 'localhours-business-hours-local-seo-schema'); ?></p>
        </div>
    </div>
    <?php
}
