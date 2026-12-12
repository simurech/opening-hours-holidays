/**
 * LocalHours – settings page.
 */
(function ($) {
    'use strict';

    var i18n = window.localhoursAdmin || {};

    $(function () {
        var $body     = $('#localhours-holidays-body');
        var nextIndex = parseInt($body.data('next-index'), 10) || 0;

        // Must be kept in sync with localhours_render_holiday_row() in includes/settings.php.
        function holidayRow(index) {
            var n = 'localhours_holidays[' + index + ']';
            return $('<tr>')
                .append($('<td>', { 'class': 'localhours-holiday-dates' })
                    .append($('<input>', { type: 'date', name: n + '[date]', 'aria-label': i18n.fromLabel || '', required: true }))
                    .append($('<span>').text('–'))
                    .append($('<input>', { type: 'date', name: n + '[date_end]', 'aria-label': i18n.toLabel || '' }))
                )
                .append($('<td>', { 'class': 'localhours-col-recurring' }).append(
                    $('<input>', { type: 'checkbox', name: n + '[recurring]', value: '1', 'aria-label': i18n.yearlyLabel || '' })
                ))
                .append($('<td>').append(
                    $('<select>', { name: n + '[status]', 'class': 'localhours-status-select' })
                        .append($('<option>', { value: 'closed', text: i18n.statusClosed || 'Closed' }))
                        .append($('<option>', { value: 'modified', text: i18n.statusModified || 'Modified hours' }))
                ))
                .append($('<td>', { 'class': 'localhours-holiday-times' })
                    .append($('<input>', { type: 'time', name: n + '[open1]', 'class': 'localhours-time-input' }))
                    .append($('<span>').text('–'))
                    .append($('<input>', { type: 'time', name: n + '[close1]', 'class': 'localhours-time-input' }))
                    .append($('<span>', { 'class': 'localhours-window-sep' }).text('/'))
                    .append($('<input>', { type: 'time', name: n + '[open2]', 'class': 'localhours-time-input' }))
                    .append($('<span>').text('–'))
                    .append($('<input>', { type: 'time', name: n + '[close2]', 'class': 'localhours-time-input' }))
                )
                .append($('<td>').append($('<input>', {
                    type: 'text',
                    name: n + '[note]',
                    placeholder: i18n.notePlaceholder || '',
                    'class': 'regular-text'
                })))
                .append($('<td>').append($('<button>', {
                    type: 'button',
                    'class': 'button localhours-remove-row',
                    'aria-label': i18n.removeLabel || '',
                    text: '×'
                })));
        }

        $('#localhours-add-holiday').on('click', function () {
            var $row = holidayRow(nextIndex++);
            $body.append($row);
            $row.find('.localhours-status-select').trigger('change');
        });

        $(document).on('click', '.localhours-remove-row', function () {
            $(this).closest('tr').remove();
        });

        // Dim time inputs for days marked as closed (read-only, so the times are kept).
        $('.localhours-open-toggle').on('change', function () {
            var cells = $('.localhours-times-cell[data-day="' + $(this).data('day') + '"]');
            cells.find('input').prop('readonly', !this.checked);
            cells.toggleClass('localhours-inactive', !this.checked);
        }).trigger('change');

        // Disable time inputs for holidays with status "closed".
        $(document).on('change', '.localhours-status-select', function () {
            var $cell      = $(this).closest('tr').find('.localhours-holiday-times');
            var isModified = $(this).val() === 'modified';
            $cell.find('input').prop('disabled', !isModified);
            $cell.toggleClass('localhours-inactive', !isModified);
        });
        $('.localhours-status-select').trigger('change');

        // Validate a time window: both times needed, not identical; mark overnight windows.
        function checkWindow($close) {
            var name   = $close.attr('name') || '';
            var $open  = $close.closest('tr').find('input[name="' + name.replace(/\[close(\d)\]$/, '[open$1]') + '"]');
            var open   = $open.val();
            var close  = $close.val();
            var invalid = (open === '') !== (close === '') || (open !== '' && open === close);
            var overnight = open !== '' && close !== '' && close < open;

            $open.add($close).toggleClass('localhours-invalid', invalid)
                .attr('aria-invalid', invalid ? 'true' : null);

            var $hint = $close.next('.localhours-next-day');
            if (overnight && !$hint.length) {
                $hint = $('<span>', {
                    'class': 'localhours-next-day',
                    title: i18n.nextDay || '',
                    text: '+1'
                });
                $close.after($hint);
            } else if (!overnight) {
                $hint.remove();
            }
        }

        // The "to" date can't be before the "from" date.
        $(document).on('change', '.localhours-holiday-dates input[name$="[date]"]', function () {
            $(this).closest('td').find('input[name$="[date_end]"]').attr('min', this.value || null);
        });
        $('.localhours-holiday-dates input[name$="[date]"]').trigger('change');

        $(document).on('change input', 'input.localhours-time-input', function () {
            var name = $(this).attr('name') || '';
            var $close = /\[open\d\]$/.test(name)
                ? $(this).closest('tr').find('input[name="' + name.replace(/\[open(\d)\]$/, '[close$1]') + '"]')
                : $(this);
            checkWindow($close);
        });
        $('input.localhours-time-input[name$="[close1]"], input.localhours-time-input[name$="[close2]"]').each(function () {
            checkWindow($(this));
        });
    });
})(jQuery);
