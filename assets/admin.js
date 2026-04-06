jQuery(document).ready(function($) {

    // Toggle event body on header click
    $(document).on('click', '.x378-event-header', function(e) {
        if ($(e.target).is('input, button')) return;
        $(this).closest('.x378-event-row').find('.x378-event-body').slideToggle(200);
    });

    // Update event title when name changes
    $(document).on('input', 'input[name*="[name]"]', function() {
        var title = $(this).val() || 'New Event';
        $(this).closest('.x378-event-row').find('.x378-event-title').text(title);
    });

    // Add new event
    $('#x378-add-event').on('click', function() {
        var list = $('#x378-events-list');
        var index = list.find('.x378-event-row').length;

        var html = '<div class="x378-event-row" data-index="' + index + '">'
            + '<div class="x378-event-header">'
            + '<span class="x378-event-title">New Event</span>'
            + '<label class="x378-toggle"><input type="checkbox" name="x378_s2s_settings[events][' + index + '][enabled]" value="1" checked> <span>Enabled</span></label>'
            + '<button type="button" class="button x378-remove-event" title="Remove">&times;</button>'
            + '</div>'
            + '<div class="x378-event-body">'
            + '<table class="form-table">'
            + '<tr><th>Event Name</th><td><input type="text" name="x378_s2s_settings[events][' + index + '][name]" value="" placeholder="e.g., deposit, first_bet"></td></tr>'
            + '<tr><th>Status Value</th><td><input type="text" name="x378_s2s_settings[events][' + index + '][status]" value="" placeholder="Value sent as &status="></td></tr>'
            + '<tr><th>Payout</th><td><input type="text" name="x378_s2s_settings[events][' + index + '][payout]" value="0" placeholder="0" class="small-text"></td></tr>'
            + '<tr><th>Trigger Type</th><td><select name="x378_s2s_settings[events][' + index + '][trigger]"><option value="pageview">Page View (fires on page load)</option><option value="click" selected>Click (fires on link click)</option></select></td></tr>'
            + '<tr><th>URL Pattern to Match</th><td><input type="text" name="x378_s2s_settings[events][' + index + '][url_match]" value="" class="regular-text" style="width:100%;max-width:600px;" placeholder="e.g., member.ufa378.com/deposit"><p class="description">For <strong>Page View</strong>: matches current page URL. For <strong>Click</strong>: matches the link href.</p></td></tr>'
            + '<tr><th>Fire Once Only</th><td><label><input type="checkbox" name="x378_s2s_settings[events][' + index + '][once_only]" value="1"> Only fire this event once per visitor</label></td></tr>'
            + '</table>'
            + '</div></div>';

        list.append(html);
    });

    // Remove event
    $(document).on('click', '.x378-remove-event', function(e) {
        e.stopPropagation();
        if (confirm('Remove this event?')) {
            $(this).closest('.x378-event-row').fadeOut(200, function() {
                $(this).remove();
                // Re-index events
                $('#x378-events-list .x378-event-row').each(function(i) {
                    $(this).attr('data-index', i);
                    $(this).find('[name*="events["]').each(function() {
                        var name = $(this).attr('name');
                        $(this).attr('name', name.replace(/events\[\d+\]/, 'events[' + i + ']'));
                    });
                });
            });
        }
    });
});
