<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class AuditPulse_Plugin_Info {

    public static function register() {
        add_filter( 'plugins_api',      [ __CLASS__, 'plugin_info' ], 20, 3 );
        add_filter( 'plugin_row_meta',  [ __CLASS__, 'row_meta' ],    10, 2 );
    }

    public static function plugin_info( $res, $action, $args ) {
        if ( $action !== 'plugin_information' ) return $res;
        if ( $args->slug !== 'auditpulse-activity-log-site-monitor' ) return $res;

        $res = new stdClass();
        $res->name        = 'AuditPulse Activity Log & Site Monitor';
        $res->slug        = 'auditpulse-activity-log-site-monitor';
        $res->version     = AUDITPULSE_VERSION;
        $res->author      = '<a href="https://crestvox.com">Ajay K.</a>';
        $res->author_profile = 'https://crestvox.com';
        $res->homepage    = 'https://crestvox.com/auditpulse';
        $res->requires    = '6.0';
        $res->tested      = '7.0';
        $res->requires_php = '8.0';
        $res->last_updated = '2026-06-15';
        $res->short_description = 'Know your site. Before it\'s too late. Track every login, content change, plugin event and settings change.';

        $res->sections = [
            'description' => '
<p>I built AuditPulse because I kept running into the same problem on client sites: something changes and nobody knows who did it or when. A plugin gets deactivated, a page gets edited, a new admin account shows up out of nowhere — and there\'s no record of any of it.</p>

<p>AuditPulse keeps a log of that activity so you actually have something to check when things go wrong.</p>

<p>It logs things like:</p>
<ul>
    <li>Logins, logouts and failed login attempts (with the IP address)</li>
    <li>Posts and pages being created, edited or deleted</li>
    <li>Plugins being installed, activated, deactivated or removed</li>
    <li>New user accounts and role changes</li>
    <li>Changes to site URL, permalinks and other core settings</li>
    <li>Media uploads and deletions</li>
    <li>Theme switches</li>
    <li>WooCommerce order and product changes, if WooCommerce is installed</li>
    <li>Anything matching a custom alert rule you set up (email or Slack)</li>
</ul>

<p>Everything works right after you activate the plugin. There\'s nothing to unlock, no key to enter, no signup required to use any of it.</p>

<p>There\'s an optional "Stay Updated" page where you can leave your email if you want to hear about new releases. That\'s it — totally optional, skip it if you\'re not interested.</p>

<h4>Privacy</h4>
<p>Activity logs (user actions, IP addresses, timestamps) stay in your own WordPress database. Nothing gets sent anywhere else.</p>
            ',

            'installation' => '
<p>No setup required after activation — AuditPulse starts logging right away.</p>

<h4>From your WordPress admin</h4>
<ol>
    <li>Go to Plugins → Add New</li>
    <li>Search for "AuditPulse"</li>
    <li>Click Install Now, then Activate</li>
    <li>Open AuditPulse in the left sidebar — logging has already started</li>
</ol>

<h4>Manual upload</h4>
<ol>
    <li>Download the plugin ZIP from WordPress.org</li>
    <li>Go to Plugins → Add New → Upload Plugin</li>
    <li>Choose the ZIP file and click Install Now</li>
    <li>Click Activate</li>
</ol>

<h4>Optional configuration</h4>
<p>Settings page: change how long logs are kept (default 90 days) and who gets notification emails.<br>
Alert Rules: set up email or Slack alerts for specific events.<br>
Enable/Disable Events: turn off any event types you don\'t care about.<br>
IP Rules: watch, whitelist or block specific IPs.</p>

<p><strong>Requirements:</strong> WordPress 6.0+, PHP 8.0+. No external services or API keys needed.</p>
            ',

            'changelog' => '
<h4>1.0.0 — first release</h4>
<ul>
    <li>Activity log covering logins, content changes, plugin/theme events, user and role changes, and settings changes</li>
    <li>Failed login tracking with IP address</li>
    <li>Custom alert rules with email and Slack notifications</li>
    <li>IP watch, whitelist and block rules</li>
    <li>Content diff viewer for post edits</li>
    <li>CSV export</li>
    <li>Dashboard summary widget</li>
    <li>Weekly email report</li>
    <li>WooCommerce event tracking</li>
    <li>Built-in site health report</li>
    <li>Per-event-type enable/disable</li>
</ul>

<h4>Frequently asked questions</h4>

<p><strong>Is this actually free, or is there a catch?</strong><br>
No catch. Everything you see in the plugin works without paying anything. I\'m not holding features back for a future "Pro" version.</p>

<p><strong>Will this slow my site down?</strong><br>
It shouldn\'t be noticeable. Logging happens on the backend when an admin action occurs — no extra JS running on your actual site pages.</p>

<p><strong>How long do logs stick around?</strong><br>
90 days by default, adjustable from a week to a year in Settings.</p>

<p><strong>Can I turn off logging for certain things?</strong><br>
Yes, under Enable/Disable Events you can switch off whatever event types you don\'t care about.</p>

<p><strong>Does it work with WooCommerce?</strong><br>
If WooCommerce is active, order and product changes get logged automatically.</p>

<p><strong>Can I get notified about failed logins?</strong><br>
Set up a rule under Alert Rules for the "Failed Login" event and you\'ll get an email (Slack too, if you\'ve set up a webhook).</p>

<p><strong>Where does the data actually go?</strong><br>
Nowhere outside your own database. No external services are called.</p>

<p><strong>Multisite support?</strong><br>
Not yet in this version — it\'s on my list for later.</p>
            ',

            'screenshots' => '
                <ol>
                    <li><img src="' . AUDITPULSE_URL . 'assets/images/screenshot-1.png" alt="Activity Log" /><p>The activity log — filters by type, severity, user and date</p></li>
                    <li><img src="' . AUDITPULSE_URL . 'assets/images/screenshot-2.png" alt="Alert Rules" /><p>Alert rules screen</p></li>
                    <li><img src="' . AUDITPULSE_URL . 'assets/images/screenshot-3.png" alt="Notifications" /><p>Notification settings (email + Slack webhook)</p></li>
                    <li><img src="' . AUDITPULSE_URL . 'assets/images/screenshot-4.png" alt="Settings" /><p>Settings page</p></li>
                    <li><img src="' . AUDITPULSE_URL . 'assets/images/screenshot-5.png" alt="Weekly Report" /><p>Weekly report screen</p></li>
                </ol>
            ',
        ];

        $res->screenshots = [
            [ 'src' => AUDITPULSE_URL . 'assets/images/screenshot-1.png', 'caption' => 'The activity log' ],
            [ 'src' => AUDITPULSE_URL . 'assets/images/screenshot-2.png', 'caption' => 'Alert rules' ],
            [ 'src' => AUDITPULSE_URL . 'assets/images/screenshot-3.png', 'caption' => 'Notification settings' ],
            [ 'src' => AUDITPULSE_URL . 'assets/images/screenshot-4.png', 'caption' => 'Settings page' ],
            [ 'src' => AUDITPULSE_URL . 'assets/images/screenshot-5.png', 'caption' => 'Weekly report' ],
        ];

        $res->banners = [
            'low'  => AUDITPULSE_URL . 'assets/images/banner-772x250.png',
            'high' => AUDITPULSE_URL . 'assets/images/banner-1544x500.png',
        ];

        $res->icons = [
            '1x'  => AUDITPULSE_URL . 'assets/images/icon-128x128.png',
            '2x'  => AUDITPULSE_URL . 'assets/images/icon-256x256.png',
        ];

        return $res;
    }

    public static function row_meta( $links, $file ) {
        if ( $file !== AUDITPULSE_BASENAME ) return $links;

        $url = admin_url( 'plugin-install.php?tab=plugin-information&plugin=auditpulse&TB_iframe=true&width=772&height=550' );
        $links[] = '<a href="' . esc_url( $url ) . '" class="thickbox open-plugin-details-modal">' . __( 'View details', 'auditpulse-activity-log-site-monitor' ) . '</a>';
        $links[] = '<a href="https://wordpress.org/support/plugin/auditpulse/" target="_blank" rel="noopener">' . __( 'Support', 'auditpulse-activity-log-site-monitor' ) . '</a>';
        $links[] = '<a href="https://wordpress.org/support/plugin/auditpulse/reviews/#new-post" target="_blank" rel="noopener" style="color:#f59e0b;font-weight:700">★ ' . __( 'Rate it', 'auditpulse-activity-log-site-monitor' ) . '</a>';

        return $links;
    }
}
