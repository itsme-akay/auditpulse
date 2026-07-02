<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals
if ( ! defined( 'ABSPATH' ) ) exit;
$active_tab = 'alerts';
$rules      = AuditPulse_Alerts::get_rules();
?>
<div class="ap-app">
    <?php include AUDITPULSE_PATH . 'admin/views/partials/sidebar.php'; ?>
    <div class="ap-main">

        <div class="ap-topnav">
            <div class="ap-topnav-left">
                <span class="ap-topnav-title">Alert Rules</span>
                <span class="ap-topnav-sub">— get notified when something important happens</span>
            </div>
        </div>

        <div class="ap-content">

            <div class="ap-page-card">
                <div class="ap-page-card-head">
                    <div>
                        <h2>Active Alert Rules</h2>
                        <p>Each enabled rule sends an email to the admin when a matching event is logged.</p>
                    </div>
                    <button class="ap-btn-primary" id="ap-alert-add">+ Add Custom Rule</button>
                </div>

                <div id="ap-alerts-msg" class="auditpulse-msg" style="display:none"></div>

                <table class="ap-table ap-alerts-table">
                    <thead>
                        <tr>
                            <th style="width:44px">On/Off</th>
                            <th>Rule Name</th>
                            <th>Trigger Condition</th>
                            <th>Severity</th>
                            <th style="width:80px">Action</th>
                        </tr>
                    </thead>
                    <tbody id="ap-alerts-body">
                        <?php foreach ( $rules as $rule ) :
                            $enabled = ! empty( $rule['enabled'] );
                            $cond_parts = array_filter( [
                                ! empty( $rule['event_type'] ) ? 'Type: <strong>' . esc_html( $rule['event_type'] ) . '</strong>' : '',
                                ! empty( $rule['rule_action'] ) ? 'Action: <strong>' . esc_html( $rule['rule_action'] ) . '</strong>' : '',
                                ! empty( $rule['severity'] )   ? 'Severity ≥ <strong>' . esc_html( $rule['severity'] ) . '</strong>' : '',
                            ] );
                        ?>
                        <tr data-id="<?php echo esc_attr( $rule['id'] ); ?>">
                            <td>
                                <label class="ap-toggle">
                                    <input type="checkbox" class="ap-alert-toggle" <?php checked( $enabled ); ?> data-id="<?php echo esc_attr( $rule['id'] ); ?>">
                                    <span class="ap-toggle-slider"></span>
                                </label>
                            </td>
                            <td><strong><?php echo esc_html( $rule['label'] ); ?></strong></td>
                            <td class="ap-alert-cond"><?php echo $cond_parts ? implode( ' · ', $cond_parts ) : '<em style="color:#94a3b8">Any event</em>'; // phpcs:ignore ?></td>
                            <td>
                                <?php if ( ! empty( $rule['severity'] ) ) : ?>
                                    <span class="ap-sev-pill ap-sev-<?php echo esc_attr( $rule['severity'] ); ?>"><?php echo esc_html( ucfirst( $rule['severity'] ) ); ?></span>
                                <?php else : ?>
                                    <span class="ap-sev-pill">Any</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ( strpos( $rule['id'], 'default_' ) !== 0 ) : ?>
                                    <button class="ap-btn-danger-sm ap-alert-delete" data-id="<?php echo esc_attr( $rule['id'] ); ?>">Delete</button>
                                <?php else : ?>
                                    <span style="color:#94a3b8;font-size:11px">Built-in</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <div style="margin-top:20px">
                    <button class="ap-btn-primary" id="ap-alerts-save">Save Changes</button>
                </div>
            </div>

        </div>
    </div>
</div>

<!-- Add Rule Modal -->
<div id="ap-add-rule-overlay" class="ap-modal-overlay" style="display:none">
    <div class="ap-modal" style="max-width:480px">
        <div class="ap-modal-header">
            <span style="font-weight:700;font-size:15px">Add Custom Alert Rule</span>
            <button class="ap-modal-close" id="ap-add-rule-close">✕</button>
        </div>
        <div class="ap-modal-body" style="padding:24px">
            <div class="ap-form-group">
                <label>Rule Name <span style="color:#ef4444">*</span></label>
                <input type="text" id="ap-rule-label" placeholder="e.g. Alert on plugin delete" class="ap-input" />
            </div>
            <div class="ap-form-group">
                <label>Event Type <small>(optional)</small></label>
                <select id="ap-rule-event-type" class="ap-input">
                    <option value="">Any type</option>
                    <option value="auth">Authentication</option>
                    <option value="content">Content</option>
                    <option value="plugin">Plugin / Theme</option>
                    <option value="user">User</option>
                    <option value="setting">Settings</option>
                    <option value="comment">Comment</option>
                    <option value="system">System</option>
                </select>
            </div>
            <div class="ap-form-group">
                <label>Minimum Severity <small>(optional)</small></label>
                <select id="ap-rule-severity" class="ap-input">
                    <option value="">Any severity</option>
                    <option value="critical">Critical only</option>
                    <option value="high">High &amp; above</option>
                    <option value="medium">Medium &amp; above</option>
                    <option value="low">Low &amp; above</option>
                </select>
            </div>
            <div class="ap-form-group">
                <label>Action keyword <small>(optional)</small></label>
                <input type="text" id="ap-rule-action-kw" placeholder="e.g. login_failed, theme_switched" class="ap-input" />
                <small style="margin-top:5px;display:block;color:#94a3b8">Leave blank to match any action within the type/severity filter above.</small>
            </div>
            <div id="ap-add-rule-msg" class="auditpulse-msg" style="display:none;margin-top:12px"></div>
            <div style="margin-top:20px;display:flex;gap:10px">
                <button class="ap-btn-primary" id="ap-add-rule-save">Save Rule</button>
                <button class="ap-btn-ghost" id="ap-add-rule-cancel">Cancel</button>
            </div>
        </div>
    </div>
</div>

<?php // phpcs:enable WordPress.NamingConventions.PrefixAllGlobals ?>