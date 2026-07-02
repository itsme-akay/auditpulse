<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class AuditPulse_Deactivator {
    public static function deactivate(): void {
        AuditPulse_Cron::unregister();
        flush_rewrite_rules();
    }
}
