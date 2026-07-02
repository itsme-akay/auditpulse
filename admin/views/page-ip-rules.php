<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals
if ( ! defined( 'ABSPATH' ) ) exit;
$active_tab = 'ip-rules';
$rules      = get_option( 'auditpulse_ip_rules', [] );
?>
<div class="ap-app">
    <?php include AUDITPULSE_PATH . 'admin/views/partials/sidebar.php'; ?>
    <div class="ap-main">

        <div class="ap-topnav">
            <div class="ap-topnav-left">
                <span class="ap-topnav-title">IP Rules</span>
                <span class="ap-topnav-sub">— block, watch, or whitelist IP addresses</span>
            </div>
        </div>

        <div class="ap-content">
            <div id="ap-ip-msg" class="auditpulse-msg" style="display:none"></div>

            <!-- Info -->
            <div class="ap-page-card" style="background:linear-gradient(135deg,#eff6ff,#f0fdf4);border:1px solid #bfdbfe">
                <div style="display:flex;gap:14px;align-items:flex-start">
                    <div>
                        <strong>How IP Rules work</strong>
                        <p style="margin:4px 0 0;color:#475569;font-size:13px">
                            <strong>Watch:</strong> All events from this IP are flagged in the log. &nbsp;|&nbsp;
                            <strong>Whitelist:</strong> Events from this IP are not logged. &nbsp;|&nbsp;
                            <strong>Block:</strong> Logged and marked as blocked (future: redirect/deny).
                        </p>
                    </div>
                </div>
            </div>

            <!-- Rules Table -->
            <div class="ap-page-card">
                <div class="ap-page-card-head">
                    <div>
                        <h2>IP Rules</h2>
                        <p>Add IP addresses or CIDR ranges (e.g. 192.168.1.0/24).</p>
                    </div>
                    <button class="ap-btn-primary" id="ap-ip-add">+ Add IP Rule</button>
                </div>

                <table class="ap-table" id="ap-ip-table">
                    <thead>
                        <tr>
                            <th>IP Address / Range</th>
                            <th>Label / Note</th>
                            <th>Rule Type</th>
                            <th style="width:60px"></th>
                        </tr>
                    </thead>
                    <tbody id="ap-ip-body">
                        <?php if ( empty( $rules ) ) : ?>
                        <tr id="ap-ip-empty"><td colspan="4" class="ap-empty">No IP rules yet. Click "Add IP Rule" to get started.</td></tr>
                        <?php else :
                            foreach ( $rules as $rule ) :
                        ?>
                        <tr>
                            <td><code><?php echo esc_html( $rule['ip'] ); ?></code></td>
                            <td><?php echo esc_html( $rule['label'] ); ?></td>
                            <td><span class="ap-ip-type ap-ip-<?php echo esc_attr($rule['type']); ?>"><?php echo esc_html( ucfirst($rule['type']) ); ?></span></td>
                            <td><button class="ap-btn-danger-sm ap-ip-delete">Remove</button></td>
                        </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>

                <div style="margin-top:20px">
                    <button class="ap-btn-primary" id="ap-ip-save">Save IP Rules</button>
                </div>
            </div>

        </div>
    </div>
</div>

<?php // phpcs:enable WordPress.NamingConventions.PrefixAllGlobals ?>