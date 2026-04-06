<?php
/**
 * Frontend Tracking Script
 */
class X378_Tracker {

    public function __construct() {
        add_action( 'wp_footer', array( $this, 'render_tracking_script' ) );
    }

    /**
     * Output the tracking JavaScript in the footer
     */
    public function render_tracking_script() {
        if ( is_admin() ) {
            return;
        }

        $settings = X378_Settings::get_settings();
        if ( empty( $settings['postback_url'] ) ) {
            return;
        }

        // Build events config for JS
        $events = array();
        foreach ( ( $settings['events'] ?? array() ) as $event ) {
            if ( ! empty( $event['enabled'] ) ) {
                $events[] = array(
                    'name'      => $event['name'],
                    'status'    => $event['status'],
                    'payout'    => $event['payout'],
                    'trigger'   => $event['trigger'],
                    'url_match' => $event['url_match'],
                    'once_only' => ! empty( $event['once_only'] ),
                );
            }
        }

        $config = array(
            'postbackUrl' => $settings['postback_url'],
            'cookieName'  => $settings['cookie_name'] ?? 'x378_subid',
            'cookieDays'  => intval( $settings['cookie_days'] ?? 30 ),
            'urlParams'   => $settings['url_params'] ?? array( 'subid' ),
            'events'      => $events,
            'debug'       => ! empty( $settings['debug_mode'] ),
            'logEndpoint' => admin_url( 'admin-ajax.php' ),
            'logNonce'    => wp_create_nonce( 'x378_log_event' ),
            'enableLog'   => ! empty( $settings['enable_logging'] ),
        );
        ?>
        <script>
        (function() {
            var CONFIG = <?php echo wp_json_encode( $config ); ?>;

            function debug() {
                if (CONFIG.debug && window.console) {
                    console.log.apply(console, ['[X378 S2S]'].concat(Array.prototype.slice.call(arguments)));
                }
            }

            // ---- Cookie helpers ----
            function getCookie(name) {
                var cookies = document.cookie.split(';');
                for (var i = 0; i < cookies.length; i++) {
                    var c = cookies[i].trim();
                    if (c.indexOf(name + '=') === 0) {
                        return decodeURIComponent(c.substring((name + '=').length));
                    }
                }
                return null;
            }

            function setCookie(name, value, days) {
                var expires = new Date();
                expires.setDate(expires.getDate() + days);
                document.cookie = name + '=' + encodeURIComponent(value)
                    + ';expires=' + expires.toUTCString()
                    + ';path=/;SameSite=Lax;Secure';
            }

            // ---- Capture URL parameters ----
            var urlParams = new URLSearchParams(window.location.search);
            var capturedParams = {};
            var hasSubid = false;

            CONFIG.urlParams.forEach(function(param) {
                var val = urlParams.get(param);
                if (val) {
                    capturedParams[param] = val;
                    setCookie(CONFIG.cookieName + '_' + param, val, CONFIG.cookieDays);
                    debug('Captured param:', param, '=', val);
                    if (param === 'subid') hasSubid = true;
                }
            });

            // If no subid in URL, try to get from cookie
            var subid = capturedParams['subid'] || getCookie(CONFIG.cookieName + '_subid') || getCookie(CONFIG.cookieName);
            if (!subid) {
                debug('No subid found, tracking inactive.');
                return;
            }

            // Store main subid cookie for backward compatibility
            if (capturedParams['subid']) {
                setCookie(CONFIG.cookieName, subid, CONFIG.cookieDays);
            }

            debug('Active subid:', subid);

            // ---- Build extra params string ----
            function getExtraParams() {
                var parts = [];
                CONFIG.urlParams.forEach(function(param) {
                    if (param === 'subid') return;
                    var val = capturedParams[param] || getCookie(CONFIG.cookieName + '_' + param);
                    if (val) parts.push(param + '=' + encodeURIComponent(val));
                });
                return parts.join('&');
            }

            // ---- Fire postback ----
            function firePostback(event) {
                var url = CONFIG.postbackUrl
                    + '?subid=' + encodeURIComponent(subid)
                    + '&status=' + encodeURIComponent(event.status)
                    + '&payout=' + encodeURIComponent(event.payout);

                debug('Firing postback:', event.name, url);

                var img = new Image();
                img.src = url;

                // Log to server
                if (CONFIG.enableLog) {
                    var xhr = new XMLHttpRequest();
                    xhr.open('POST', CONFIG.logEndpoint, true);
                    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
                    xhr.send(
                        'action=x378_log_event'
                        + '&nonce=' + encodeURIComponent(CONFIG.logNonce)
                        + '&event_name=' + encodeURIComponent(event.name)
                        + '&subid=' + encodeURIComponent(subid)
                        + '&status=' + encodeURIComponent(event.status)
                        + '&payout=' + encodeURIComponent(event.payout)
                        + '&extra_params=' + encodeURIComponent(getExtraParams())
                        + '&page_url=' + encodeURIComponent(window.location.href)
                    );
                }
            }

            // ---- Process events ----
            CONFIG.events.forEach(function(event) {
                if (event.trigger === 'pageview') {
                    // Check URL match (if specified)
                    if (event.url_match && window.location.href.indexOf(event.url_match) === -1) {
                        return;
                    }

                    // Check once_only
                    if (event.once_only) {
                        var sentKey = CONFIG.cookieName + '_' + event.name + '_sent';
                        if (getCookie(sentKey)) {
                            debug('Event already sent (once_only):', event.name);
                            return;
                        }
                        setCookie(sentKey, '1', CONFIG.cookieDays);
                    }

                    firePostback(event);
                }
            });

            // ---- Click event binding ----
            function bindClickEvents() {
                var clickEvents = CONFIG.events.filter(function(e) { return e.trigger === 'click'; });
                if (clickEvents.length === 0) return;

                var allLinks = document.querySelectorAll('a, button, [role="button"]');
                allLinks.forEach(function(el) {
                    if (el.dataset.x378Bound) return;

                    var href = (el.href || '');

                    clickEvents.forEach(function(event) {
                        if (!event.url_match) return;
                        if (href.indexOf(event.url_match) === -1) return;

                        el.dataset.x378Bound = 'true';
                        el.addEventListener('click', function(e) {
                            debug('Click intercepted for event:', event.name, href);
                            firePostback(event);

                            // Delay redirect to ensure postback fires
                            if (el.href && el.target !== '_blank') {
                                e.preventDefault();
                                var targetUrl = el.href;
                                setTimeout(function() {
                                    window.location.href = targetUrl;
                                }, 300);
                            }
                        });
                    });
                });
            }

            // Bind on ready
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', bindClickEvents);
            } else {
                bindClickEvents();
            }

            // Re-bind for dynamic content (Elementor, AJAX, etc.)
            var observer = new MutationObserver(function() {
                bindClickEvents();
            });
            observer.observe(document.body, { childList: true, subtree: true });

            debug('Tracking initialized with', CONFIG.events.length, 'events.');
        })();
        </script>
        <?php
    }
}
