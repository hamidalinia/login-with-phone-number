<?php
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

/**
 * "Connect to AI" page + one dismissible suggestion for the free Webruno CRM plugin.
 *
 * Rules this file follows (WordPress.org guidelines):
 * - No external requests, no tracking, no data is sent anywhere. The buttons only open
 *   WordPress's own plugin installer for the plugin hosted on WordPress.org.
 * - Only on this plugin's own settings page, only for administrators.
 * - The notice is permanent-dismissible per user, appears no earlier than 7 days after
 *   first seen, and never shows if Webruno CRM is already installed.
 */
trait Webruno_Promo
{
    function lwp_webruno_state()
    {
        if (!function_exists('is_plugin_active')) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }
        if (is_plugin_active('webruno-crm/webruno-crm.php')) {
            return 'active';
        }
        $all = get_plugins();
        return isset($all['webruno-crm/webruno-crm.php']) ? 'installed' : 'missing';
    }

    function lwp_webruno_install_url()
    {
        return admin_url('plugin-install.php?tab=plugin-information&plugin=webruno-crm');
    }

    function lwp_register_webruno_page()
    {
        add_submenu_page('idehweb-lwp', __('Connect to AI', 'login-with-phone-number'), __('Connect to AI', 'login-with-phone-number'), 'manage_options', 'idehweb-lwp-ai', array(&$this, 'lwp_webruno_page'));
    }

    function lwp_webruno_page()
    {
        if (!current_user_can('manage_options')) {
            return;
        }
        $state = $this->lwp_webruno_state();
        echo '<div class="wrap"><h1>' . esc_html__('Connect your site to an AI assistant', 'login-with-phone-number') . '</h1>';
        echo '<p>' . esc_html__('Webruno CRM is a separate free plugin from the same author. It can sync your orders and form leads to a Webruno CRM account and, if you choose, let an AI assistant such as Claude or ChatGPT read and draft content on your site. Reading and editing are two separate switches and both are off by default; new items are always drafts. AI management is free for a 14-day trial and then needs a paid Webruno plan.', 'login-with-phone-number') . '</p>';
        echo '<p>' . esc_html__('Nothing is installed or sent anywhere unless you choose to. This login plugin works fully without it.', 'login-with-phone-number') . '</p>';
        if ($state === 'active') {
            echo '<p><a class="button button-primary" href="' . esc_url(admin_url('admin.php?page=webruno-crm')) . '">' . esc_html__('Open Webruno CRM', 'login-with-phone-number') . '</a></p>';
        } elseif ($state === 'installed') {
            echo '<p><a class="button button-primary" href="' . esc_url(admin_url('plugins.php')) . '">' . esc_html__('Activate it on the Plugins page', 'login-with-phone-number') . '</a></p>';
        } elseif (current_user_can('install_plugins')) {
            echo '<p><a class="button button-primary" href="' . esc_url($this->lwp_webruno_install_url()) . '">' . esc_html__('View Webruno CRM and install', 'login-with-phone-number') . '</a></p>';
        }
        echo '</div>';
    }

    function lwp_maybe_hide_webruno_notice()
    {
        if (!isset($_GET['lwp_hide_webruno']) || !current_user_can('manage_options')) {
            return;
        }
        $nonce = isset($_GET['_wpnonce']) ? sanitize_text_field(wp_unslash($_GET['_wpnonce'])) : '';
        if (!wp_verify_nonce($nonce, 'lwp_hide_webruno')) {
            return;
        }
        update_user_meta(get_current_user_id(), 'lwp_webruno_notice_dismissed', 1);
        wp_safe_redirect(remove_query_arg(array('lwp_hide_webruno', '_wpnonce')));
        exit;
    }

    function lwp_webruno_notice()
    {
        if (!current_user_can('manage_options')) {
            return;
        }
        // Only on this plugin's main settings page.
        $page = isset($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only routing check.
        if ($page !== 'idehweb-lwp') {
            return;
        }
        if (get_user_meta(get_current_user_id(), 'lwp_webruno_notice_dismissed', true)) {
            return;
        }
        // Wait one week after the first time we could have shown it.
        $first = (int) get_option('lwp_webruno_first_seen', 0);
        if (!$first) {
            update_option('lwp_webruno_first_seen', time(), false);
            return;
        }
        if (time() - $first < 7 * DAY_IN_SECONDS) {
            return;
        }
        if ($this->lwp_webruno_state() !== 'missing') {
            return;
        }
        $hide = wp_nonce_url(add_query_arg('lwp_hide_webruno', '1'), 'lwp_hide_webruno');
        $more = admin_url('admin.php?page=idehweb-lwp-ai');
        ?>
        <div class="notice notice-info lwp-webruno-notice">
            <p>
                <?php esc_html_e('New: connect your site to Claude or ChatGPT and sync leads to a CRM with the free Webruno CRM plugin (optional).', 'login-with-phone-number'); ?>
                <a class="button" href="<?php echo esc_url($more); ?>"><?php esc_html_e('Learn more', 'login-with-phone-number'); ?></a>
                <a href="<?php echo esc_url($hide); ?>"><?php esc_html_e('Dismiss', 'login-with-phone-number'); ?></a>
            </p>
        </div>
        <?php
    }
}
