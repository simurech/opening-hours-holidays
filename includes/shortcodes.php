<?php
/**
 * Shortcodes.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Shortcode tags handled by this plugin.
 */
function localhours_get_shortcode_tags(): array {
    return [
        'localhours'           => 'localhours_shortcode_week',
        'localhours_today'     => 'localhours_shortcode_today',
        'localhours_holidays'  => 'localhours_shortcode_holidays',
        'localhours_compact'   => 'localhours_shortcode_compact',
        'localhours_if_open'   => 'localhours_shortcode_if_open',
        'localhours_if_closed' => 'localhours_shortcode_if_closed',
    ];
}

/**
 * Register shortcodes.
 */
function localhours_register_shortcodes(): void {
    foreach (localhours_get_shortcode_tags() as $tag => $callback) {
        add_shortcode($tag, $callback);
    }
}
add_action('init', 'localhours_register_shortcodes');

/**
 * Format a stored "HH:MM" time using the site's time format (Settings → General).
 */
function localhours_format_time(string $time): string {
    if ($time === '') {
        return '';
    }
    $format = (string) get_option('time_format');
    if ($format === '') {
        $format = 'H:i';
    }
    /**
     * Filter the PHP date format used to display opening times.
     *
     * @param string $format Date format, defaults to the site's time format.
     */
    $format    = apply_filters('localhours_time_format', $format);
    $timestamp = strtotime('1970-01-01 ' . $time . ':00 UTC');
    if ($timestamp === false) {
        return $time;
    }
    return wp_date($format, $timestamp, new DateTimeZone('UTC'));
}

/**
 * Format time windows as plain text, e.g. "09:00 – 12:00 / 13:30 – 18:00".
 * Returns '' when no valid window exists (caller renders "Closed").
 */
function localhours_format_hours($open1, $close1, $open2 = '', $close2 = ''): string {
    if (empty($open1) || empty($close1)) {
        return '';
    }
    $output = localhours_format_time($open1) . ' – ' . localhours_format_time($close1);
    if (!empty($open2) && !empty($close2)) {
        $output .= ' / ' . localhours_format_time($open2) . ' – ' . localhours_format_time($close2);
    }
    return $output;
}

/**
 * Map an English PHP weekday name ("Monday") to the internal key.
 */
function localhours_get_weekday_key($php_day): string {
    $key = strtolower((string) $php_day);
    return array_key_exists($key, localhours_get_weekdays()) ? $key : 'monday';
}

/**
 * Validate a title tag attribute against a whitelist.
 */
function localhours_sanitize_title_tag($tag, string $default = 'h2'): string {
    $allowed = ['h1', 'h2', 'h3', 'h4', 'h5', 'h6'];
    return in_array($tag, $allowed, true) ? $tag : $default;
}

/**
 * Register frontend assets (enqueued on demand).
 */
function localhours_register_assets(): void {
    wp_register_style('localhours-frontend', LOCALHOURS_URL . 'assets/css/frontend.css', [], LOCALHOURS_VERSION);
    wp_register_script('localhours-frontend', LOCALHOURS_URL . 'assets/js/frontend.js', [], LOCALHOURS_VERSION, [
        'in_footer' => true,
        'strategy'  => 'defer',
    ]);
}
add_action('wp_enqueue_scripts', 'localhours_register_assets', 5);

/**
 * Enqueue assets early (in <head>) when the current post uses a shortcode,
 * so the stylesheet is not printed late in the footer.
 */
function localhours_maybe_enqueue_early(): void {
    if (!is_singular()) {
        return;
    }
    $post = get_post();
    if (!$post || $post->post_content === '') {
        return;
    }
    if (has_block('localhours/opening-hours', $post)) {
        localhours_enqueue_assets();
        return;
    }
    foreach (array_keys(localhours_get_shortcode_tags()) as $tag) {
        if (has_shortcode($post->post_content, $tag)) {
            localhours_enqueue_assets();
            return;
        }
    }
}
add_action('wp_enqueue_scripts', 'localhours_maybe_enqueue_early', 20);

/**
 * Data passed to the frontend script.
 */
function localhours_get_frontend_data(): array {
    $tz_now  = new DateTime('now', wp_timezone());
    $today   = localhours_today();
    $options = localhours_get_options();

    $regular = [];
    foreach (localhours_get_hours() as $key => $day) {
        $day['text']   = $day['open'] ? localhours_format_hours($day['open1'], $day['close1'], $day['open2'], $day['close2']) : '';
        $regular[$key] = $day;
    }

    // One entry per day (ranges and yearly entries expanded). Yesterday is included
    // for overnight windows that end today; one year ahead covers long-lived page caches.
    $holidays = [];
    foreach (localhours_get_holiday_days(localhours_add_days($today, -1), localhours_add_days($today, 400)) as $date => $entry) {
        $holidays[] = [
            'date'   => $date,
            'status' => $entry['status'],
            'open1'  => $entry['open1'],
            'close1' => $entry['close1'],
            'open2'  => $entry['open2'],
            'close2' => $entry['close2'],
            'note'   => $entry['note'],
            'text'   => $entry['status'] === 'modified'
                ? localhours_format_hours($entry['open1'], $entry['close1'], $entry['open2'], $entry['close2'])
                : '',
        ];
    }

    return [
        'regular'    => $regular,
        'holidays'   => $holidays,
        'weekdays'   => localhours_get_weekdays(),
        'timezone'   => wp_timezone_string(),
        'utc_offset' => (int) ($tz_now->getOffset() / 60),
        'soon'       => (int) $options['soon_minutes'],
        'i18n'       => [
            'closesSoon' => __('Closes soon', 'localhours-business-hours-local-seo-schema'),
            'opensSoon'  => __('Opens soon', 'localhours-business-hours-local-seo-schema'),
            'closed'     => __('Closed', 'localhours-business-hours-local-seo-schema'),
            'openNow'    => __('Open now', 'localhours-business-hours-local-seo-schema'),
            'closedNow'  => __('Currently closed', 'localhours-business-hours-local-seo-schema'),
            'today'      => __('Today', 'localhours-business-hours-local-seo-schema'),
            /* translators: prefix shown before the regular hours when a holiday exception applies */
            'regular'    => __('Regular:', 'localhours-business-hours-local-seo-schema'),
        ],
    ];
}

/**
 * Enqueue frontend assets once per request (only when a shortcode is rendered).
 */
function localhours_enqueue_assets(): void {
    static $loaded = false;
    if ($loaded) {
        return;
    }
    $loaded = true;

    if (!wp_style_is('localhours-frontend', 'registered')) {
        localhours_register_assets();
    }

    wp_enqueue_style('localhours-frontend');
    wp_add_inline_style('localhours-frontend', localhours_generate_inline_styles(localhours_get_design()));

    wp_enqueue_script('localhours-frontend');
    wp_add_inline_script(
        'localhours-frontend',
        'var localhoursData = ' . wp_json_encode(localhours_get_frontend_data(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) . ';',
        'before'
    );
}

/**
 * Build inline CSS overriding the custom properties with the design settings.
 * All values are validated hex colors (see localhours_sanitize_design()).
 */
function localhours_generate_inline_styles(array $design): string {
    $defaults = localhours_get_design_defaults();
    $map      = [
        '--localhours-today-bg'   => 'today_bg',
        '--localhours-today-text' => 'today_text',
        '--localhours-text-muted' => 'text_muted',
        '--localhours-text-faint' => 'text_faint',
        '--localhours-closed'     => 'closed_color',
        '--localhours-open-bg'    => 'open_bg',
        '--localhours-open-text'  => 'open_text',
        '--localhours-open-dot'   => 'open_dot',
        '--localhours-shut-bg'    => 'closed_bg',
        '--localhours-shut-text'  => 'closed_text',
        '--localhours-shut-dot'   => 'closed_dot',
    ];

    $css = ':root {';
    foreach ($map as $prop => $field) {
        $css .= ' ' . $prop . ': ' . (sanitize_hex_color($design[$field] ?? '') ?: $defaults[$field]) . ';';
    }
    $css .= ' }';

    if (!empty($design['zebra_enabled'])) {
        $css .= sprintf(
            ' .localhours-week-table tr:nth-child(odd), .localhours-holidays-list tr:nth-child(odd) { background-color: %s; }',
            sanitize_hex_color($design['zebra_color'] ?? '') ?: $defaults['zebra_color']
        );
    }

    $css .= ' .localhours-status:empty { display: none; }';

    return $css;
}

/**
 * Render an optional title with a whitelisted heading tag.
 */
function localhours_render_title(string $title, string $tag): string {
    if ($title === '') {
        return '';
    }
    return sprintf('<%1$s class="localhours-title">%2$s</%1$s>', tag_escape($tag), esc_html($title));
}

/**
 * Shortcode: weekly overview [localhours]
 *
 * Renders the regular hours (cache-safe). The "today" marker and any
 * holiday overlay for the next 7 days are applied client-side.
 */
function localhours_shortcode_week($atts): string {
    $atts = shortcode_atts([
        'title'     => '',
        'title_tag' => 'h2',
    ], $atts, 'localhours');

    localhours_enqueue_assets();

    $weekdays = localhours_get_weekdays_ordered();
    $hours    = localhours_get_hours();

    ob_start();
    ?>
    <div class="localhours-week">
        <?php echo localhours_render_title((string) $atts['title'], localhours_sanitize_title_tag($atts['title_tag'])); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in localhours_render_title() ?>
        <table class="localhours-week-table">
            <caption class="screen-reader-text"><?php esc_html_e('Weekly opening hours', 'localhours-business-hours-local-seo-schema'); ?></caption>
            <tbody>
                <?php foreach ($weekdays as $key => $label):
                    $day       = $hours[$key];
                    $formatted = $day['open'] ? localhours_format_hours($day['open1'], $day['close1'], $day['open2'], $day['close2']) : '';
                ?>
                <tr data-day="<?php echo esc_attr($key); ?>">
                    <th scope="row" class="localhours-day-name"><?php echo esc_html($label); ?></th>
                    <td class="localhours-day-hours">
                        <?php if ($formatted !== ''): ?>
                            <?php echo esc_html($formatted); ?>
                        <?php else: ?>
                            <span class="localhours-closed"><?php esc_html_e('Closed', 'localhours-business-hours-local-seo-schema'); ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php
    return (string) ob_get_clean();
}

/**
 * Shortcode: today [localhours_today]
 *
 * The visible content is built entirely client-side so full-page caching
 * never shows a stale day. A server-rendered fallback lives in <noscript>.
 */
function localhours_shortcode_today($atts): string {
    $atts = shortcode_atts(['status' => null], $atts, 'localhours_today');
    localhours_enqueue_assets();

    $weekdays   = localhours_get_weekdays();
    $hours      = localhours_get_hours();
    $options    = localhours_get_options();
    $today      = current_time('Y-m-d');
    $day_key    = localhours_get_weekday_key(current_time('l'));
    $day_label  = $weekdays[$day_key];
    $holiday    = localhours_get_holiday_for_date($today);
    $note       = '';
    $hours_text = '';

    if ($holiday) {
        if ($holiday['status'] !== 'closed') {
            $hours_text = localhours_format_hours($holiday['open1'], $holiday['close1'], $holiday['open2'], $holiday['close2']);
        }
        $note = $holiday['note'];
    } else {
        $day = $hours[$day_key];
        if ($day['open']) {
            $hours_text = localhours_format_hours($day['open1'], $day['close1'], $day['open2'], $day['close2']);
        }
    }
    $is_closed   = ($hours_text === '');
    $show_status = $atts['status'] === null ? (bool) $options['show_status'] : (bool) (int) $atts['status'];

    // Block editor preview (REST): no frontend script runs there, so render server-side.
    if (localhours_is_editor_preview()) {
        ob_start();
        ?>
        <div class="localhours-today">
            <span class="localhours-today-day"><?php echo esc_html($day_label); ?>:</span>
            <span class="localhours-today-hours <?php echo $is_closed ? 'localhours-closed' : ''; ?>"><?php echo $is_closed ? esc_html__('Closed', 'localhours-business-hours-local-seo-schema') : esc_html($hours_text); ?></span>
            <?php if ($note): ?>
                <span class="localhours-today-note">(<?php echo esc_html($note); ?>)</span>
            <?php endif; ?>
            <?php if ($show_status) { echo localhours_render_status_preview(); } // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in localhours_render_status_preview() ?>
        </div>
        <?php
        return (string) ob_get_clean();
    }

    ob_start();
    ?>
    <div class="localhours-today" data-localhours-today>
        <?php if ($show_status): ?>
            <span class="localhours-status" data-localhours-status role="status"></span>
        <?php endif; ?>
    </div>
    <noscript>
        <div class="localhours-today">
            <span class="localhours-today-day"><?php echo esc_html($day_label); ?>:</span>
            <span class="localhours-today-hours <?php echo $is_closed ? 'localhours-closed' : ''; ?>">
                <?php echo $is_closed ? esc_html__('Closed', 'localhours-business-hours-local-seo-schema') : esc_html($hours_text); ?>
            </span>
            <?php if ($note): ?>
                <span class="localhours-today-note">(<?php echo esc_html($note); ?>)</span>
            <?php endif; ?>
        </div>
    </noscript>
    <?php
    return (string) ob_get_clean();
}

/**
 * Format a Y-m-d date for display in the site's time zone.
 */
function localhours_format_date(string $date, string $format): string {
    try {
        $dt = new DateTimeImmutable($date . ' 12:00:00', wp_timezone());
    } catch (Exception $e) {
        return $date;
    }
    return wp_date($format, $dt->getTimestamp());
}

/**
 * Shortcode: upcoming holidays [localhours_holidays]
 *
 * PHP only filters out clearly past entries; the days window and limit are
 * applied client-side based on the visitor's real date (cache-safe).
 */
function localhours_shortcode_holidays($atts): string {
    $atts = shortcode_atts([
        'limit'     => -1,
        'days'      => 30,
        'title'     => '',
        'title_tag' => 'h2',
    ], $atts, 'localhours_holidays');

    $today    = localhours_today();
    $horizon  = localhours_add_days($today, max(400, (int) $atts['days'] + 31));
    $upcoming = localhours_get_holiday_occurrences($today, $horizon);

    if (empty($upcoming)) {
        return '';
    }

    localhours_enqueue_assets();

    /* translators: date format for holiday entries, see https://www.php.net/manual/datetime.format.php */
    $date_format = _x('l, F j, Y', 'holiday date format', 'localhours-business-hours-local-seo-schema');
    $preview     = localhours_is_editor_preview();
    $days_limit  = localhours_add_days($today, (int) $atts['days']);
    $shown       = 0;

    ob_start();
    ?>
    <div class="localhours-holidays"
         data-localhours-holidays
         data-days="<?php echo (int) $atts['days']; ?>"
         data-limit="<?php echo (int) $atts['limit']; ?>">
        <?php echo localhours_render_title((string) $atts['title'], localhours_sanitize_title_tag($atts['title_tag'])); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in localhours_render_title() ?>
        <table class="localhours-holidays-list">
            <caption class="screen-reader-text"><?php esc_html_e('Upcoming holidays and exceptions', 'localhours-business-hours-local-seo-schema'); ?></caption>
            <tbody>
                <?php foreach ($upcoming as $occ):
                    $entry     = $occ['entry'];
                    $formatted = $entry['status'] === 'modified'
                        ? localhours_format_hours($entry['open1'], $entry['close1'], $entry['open2'], $entry['close2'])
                        : '';
                    $label     = localhours_format_date($occ['start'], $date_format);
                    if ($occ['end'] !== $occ['start']) {
                        $label .= ' – ' . localhours_format_date($occ['end'], $date_format);
                    }
                    // In the editor preview, apply the days/limit filter server-side.
                    $hidden = $preview && ($occ['start'] > $days_limit || ((int) $atts['limit'] > 0 && $shown >= (int) $atts['limit']));
                    if (!$hidden) {
                        $shown++;
                    }
                ?>
                <tr data-date="<?php echo esc_attr($occ['start']); ?>" data-end="<?php echo esc_attr($occ['end']); ?>"<?php echo $hidden ? ' hidden' : ''; ?>>
                    <td class="localhours-holiday-date"><?php echo esc_html($label); ?></td>
                    <td class="localhours-holiday-info">
                        <?php if ($formatted !== ''): ?>
                            <?php echo esc_html($formatted); ?>
                        <?php else: ?>
                            <span class="localhours-closed"><?php esc_html_e('Closed', 'localhours-business-hours-local-seo-schema'); ?></span>
                        <?php endif; ?>
                        <?php if ($entry['note']): ?>
                            <span class="localhours-holiday-note">(<?php echo esc_html($entry['note']); ?>)</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php
    return (string) ob_get_clean();
}

/**
 * Group consecutive days with identical hours,
 * e.g. [['label' => 'Monday – Friday', 'day' => [...]], ...].
 */
function localhours_group_days_by_hours(array $hours, array $weekdays): array {
    $keys   = array_keys($weekdays);
    $count  = count($keys);
    $groups = [];
    $i      = 0;

    while ($i < $count) {
        $current = $hours[$keys[$i]];
        $start   = $i;

        while ($i + 1 < $count && $hours[$keys[$i + 1]] == $current) {
            $i++;
        }

        $label = $start === $i
            ? $weekdays[$keys[$start]]
            : $weekdays[$keys[$start]] . ' – ' . $weekdays[$keys[$i]];

        $groups[] = ['label' => $label, 'day' => $current];
        $i++;
    }

    return $groups;
}

/**
 * Shortcode: compact overview [localhours_compact]
 *
 * For footers/sidebars. Groups days with identical hours. The status badge
 * and today's holiday note are rendered client-side (cache-safe).
 */
function localhours_shortcode_compact($atts): string {
    $atts = shortcode_atts([
        'status'    => null,
        'title'     => '',
        'title_tag' => 'h3',
    ], $atts, 'localhours_compact');

    localhours_enqueue_assets();

    $hours   = localhours_get_hours();
    $options = localhours_get_options();
    $groups  = localhours_group_days_by_hours($hours, localhours_get_weekdays_ordered());
    // An explicit status attribute wins over the global "Show open now status" option.
    $show_status = $atts['status'] === null ? (bool) $options['show_status'] : (bool) (int) $atts['status'];

    ob_start();
    ?>
    <div class="localhours-compact">
        <?php echo localhours_render_title((string) $atts['title'], localhours_sanitize_title_tag($atts['title_tag'], 'h3')); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in localhours_render_title() ?>

        <?php if ($show_status && localhours_is_editor_preview()): ?>
            <div class="localhours-compact-status"><?php echo localhours_render_status_preview(); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in localhours_render_status_preview() ?></div>
        <?php elseif ($show_status): ?>
            <div class="localhours-compact-status">
                <span class="localhours-status" data-localhours-status role="status"></span>
                <span class="localhours-today-note" data-localhours-today-note hidden></span>
            </div>
        <?php endif; ?>

        <ul class="localhours-compact-list">
            <?php foreach ($groups as $group):
                $day       = $group['day'];
                $formatted = $day['open'] ? localhours_format_hours($day['open1'], $day['close1'], $day['open2'], $day['close2']) : '';
            ?>
            <li class="localhours-compact-row">
                <span class="localhours-compact-day"><?php echo esc_html($group['label']); ?></span>
                <span class="localhours-compact-hours">
                    <?php if ($formatted !== ''): ?>
                        <?php echo esc_html($formatted); ?>
                    <?php else: ?>
                        <span class="localhours-closed"><?php esc_html_e('Closed', 'localhours-business-hours-local-seo-schema'); ?></span>
                    <?php endif; ?>
                </span>
            </li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php
    return (string) ob_get_clean();
}

/**
 * Whether we are rendering a preview for the block editor (REST request).
 */
function localhours_is_editor_preview(): bool {
    return wp_is_serving_rest_request();
}

/**
 * Server-side status badge for editor previews.
 */
function localhours_render_status_preview(): string {
    $status = localhours_get_current_status();
    $soon   = (int) localhours_get_options()['soon_minutes'];

    if ($status['open']) {
        $class = 'localhours-open';
        $text  = ($soon > 0 && $status['closes_in'] !== null && $status['closes_in'] <= $soon)
            ? __('Closes soon', 'localhours-business-hours-local-seo-schema')
            : __('Open now', 'localhours-business-hours-local-seo-schema');
    } else {
        $class = 'localhours-shut';
        $text  = ($soon > 0 && $status['opens_in'] !== null && $status['opens_in'] <= $soon)
            ? __('Opens soon', 'localhours-business-hours-local-seo-schema')
            : __('Currently closed', 'localhours-business-hours-local-seo-schema');
    }
    return sprintf('<span class="localhours-status %s">%s</span>', esc_attr($class), esc_html($text));
}

/**
 * Wrap conditional content (shown/hidden client-side, so it works with page caching).
 */
function localhours_render_conditional($atts, $content, string $state, string $tag): string {
    $atts = shortcode_atts(['inline' => 0], $atts, $tag);
    if ($content === null || $content === '') {
        return '';
    }

    $content = do_shortcode(shortcode_unautop((string) $content));

    // Editor preview: decide server-side.
    if (localhours_is_editor_preview()) {
        $open = localhours_get_current_status()['open'];
        return ($state === 'open') === $open ? $content : '';
    }

    localhours_enqueue_assets();
    $element = (int) $atts['inline'] ? 'span' : 'div';

    return sprintf(
        '<%1$s class="localhours-if localhours-if-%2$s" data-localhours-if="%2$s" hidden>%3$s</%1$s>',
        $element,
        esc_attr($state),
        $content
    );
}

/**
 * Shortcode: [localhours_if_open]…[/localhours_if_open]
 */
function localhours_shortcode_if_open($atts, $content = null): string {
    return localhours_render_conditional($atts, $content, 'open', 'localhours_if_open');
}

/**
 * Shortcode: [localhours_if_closed]…[/localhours_if_closed]
 */
function localhours_shortcode_if_closed($atts, $content = null): string {
    return localhours_render_conditional($atts, $content, 'closed', 'localhours_if_closed');
}
