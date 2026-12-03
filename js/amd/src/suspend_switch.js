// This file is part of Moogwai - private project

/**
 * Backoffice switch suspending or restoring a subscription from the subscriptions list.
 * The switch is on when the seat is suspended. The change is sent to app_subscribe_set_suspended ;
 * on failure the switch goes back to its previous state.
 */
define(['jquery', 'core/ajax', 'core/notification'], function($, Ajax, Notification) {

    /**
     * Binds the switches of the page (event delegation, so rows are safe).
     */
    var init = function() {
        $(document).on('change', '.js-suspend-switch', function() {
            var input = $(this);
            var suspended = input.is(':checked');
            var label = input.siblings('.js-suspend-label');

            input.prop('disabled', true);
            Ajax.call([{
                methodname: 'app_subscribe_set_suspended',
                args: {subscriptionid: input.data('subscriptionid'), suspended: suspended}
            }])[0].done(function(response) {
                var state = !!response.suspended;
                input.prop('checked', state);
                label.text(state ? input.data('labelon') : input.data('labeloff'));
            }).fail(function(ex) {
                input.prop('checked', !suspended);
                Notification.exception(ex);
            }).always(function() {
                input.prop('disabled', false);
            });
        });
    };

    return {
        init: init
    };
});
