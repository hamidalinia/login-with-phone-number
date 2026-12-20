<?php

if (!defined('ABSPATH')) {
    exit;
}

class lwp_farazsms
{
    function __construct()
    {
        add_action('idehweb_custom_fields', [$this, 'admin_init']);
        add_filter('lwp_add_to_default_gateways', [$this, 'lwp_add_to_default_gateways']);
        add_action('lwp_send_sms_farazsms', [$this, 'lwp_send_sms_farazsms'], 10, 2);
    }

    function lwp_add_to_default_gateways($args = [])
    {
        if (!is_array($args)) {
            $args = [];
        }

        $exists = false;

        // Check if 'farazsms' gateway already exists in the list
        foreach ($args as &$gateway) {
            if ($gateway['value'] === 'farazsms') {
                $gateway['label'] = esc_html__("Faraz SMS", 'login-with-phone-number');
                $gateway['isFree'] = true;
                $exists = true;
                break;
            }
        }

        // If 'farazsms' is not in the list, add it
        if (!$exists) {
            $args[] = ["value" => "farazsms","isFree" => true, "label" => esc_html__("Faraz SMS", 'login-with-phone-number')];
        }
        return $args;
    }

    function admin_init()
    {
        add_settings_field('idehweb_farazsms_api_key', __('Enter Faraz SMS API Key', 'login-with-phone-number'), array(&$this, 'setting_farazsms_api_key'), 'idehweb-lwp', 'idehweb-lwp', ['label_for' => '', 'class' => 'ilwplabel lwp-gateways related_to_farazsms']);
        add_settings_field('idehweb_farazsms_line_number', __('Enter Faraz SMS Line Number', 'login-with-phone-number'), array(&$this, 'setting_farazsms_line_number'), 'idehweb-lwp', 'idehweb-lwp', ['label_for' => '', 'class' => 'ilwplabel lwp-gateways related_to_farazsms']);
        add_settings_field('idehweb_farazsms_pattern_code', __('Enter Faraz SMS Pattern Code', 'login-with-phone-number'), array(&$this, 'setting_farazsms_pattern_code'), 'idehweb-lwp', 'idehweb-lwp', ['label_for' => '', 'class' => 'ilwplabel lwp-gateways related_to_farazsms']);
        add_settings_field('idehweb_farazsms_variable_name', __('Enter Faraz SMS Variable Name', 'login-with-phone-number'), array(&$this, 'setting_farazsms_variable_name'), 'idehweb-lwp', 'idehweb-lwp', ['label_for' => '', 'class' => 'ilwplabel lwp-gateways related_to_farazsms']);
    }

    function lwp_send_sms_farazsms($phone_number, $code)
    {
        $options = get_option('idehweb_lwp_settings');
        $api_key = isset($options['idehweb_farazsms_api_key']) ? sanitize_text_field($options['idehweb_farazsms_api_key']) : '';
        $line_number = isset($options['idehweb_farazsms_line_number']) ? sanitize_text_field($options['idehweb_farazsms_line_number']) : '';
        $pattern_code = isset($options['idehweb_farazsms_pattern_code']) ? sanitize_text_field($options['idehweb_farazsms_pattern_code']) : '';
        $variable_name = isset($options['idehweb_farazsms_variable_name']) ? sanitize_text_field($options['idehweb_farazsms_variable_name']) : '';

        if ($variable_name === '') {
            $variable_name = 'var1';
        }

        $recipient = $this->lwp_format_farazsms_recipient($phone_number);

        if (empty($api_key) || empty($line_number) || empty($recipient) || $code === '' || $code === null) {
            return;
        }

        $headers = [
            'Api-Key' => $api_key,
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ];

        if (!empty($pattern_code)) {
            $url = 'https://api.iranpayamak.com/ws/v1/sms/pattern';
            $body = [
                'code' => $pattern_code,
                'recipient' => $recipient,
                'attributes' => [
                    $variable_name => (string) $code,
                ],
                'line_number' => $line_number,
                'number_format' => 'english',
            ];
        } else {
            $url = 'https://api.iranpayamak.com/ws/v1/sms/simple';
            $text = sprintf(__('Your verification code: %s', 'login-with-phone-number'), $code);
            $body = [
                'text' => $text,
                'recipients' => [$recipient],
                'line_number' => $line_number,
                'number_format' => 'english',
            ];
        }

        $response = wp_safe_remote_post($url, [
            'timeout' => 30,
            'headers' => $headers,
            'body' => wp_json_encode($body),
        ]);

        if (is_wp_error($response)) {
            return;
        }

        $response_code = wp_remote_retrieve_response_code($response);
        if ($response_code !== 200) {
            return false;
        }

        $response_body = wp_remote_retrieve_body($response);
        $result = json_decode($response_body, true);

        if (isset($result['status']) && $result['status'] === 'success') {
            return true;
        }

        return false;
    }

    function lwp_format_farazsms_recipient($phone_number)
    {
        $to = preg_replace('/[^0-9]/', '', (string) $phone_number);

        if (strpos($to, '0098') === 0) {
            $to = substr($to, 4);
        } elseif (strpos($to, '98') === 0 && strlen($to) >= 12) {
            $to = substr($to, 2);
        }

        if (strlen($to) === 10 && substr($to, 0, 1) === '9') {
            $to = '0' . $to;
        }

        return $to;
    }

    function setting_farazsms_api_key()
    {
        $options = get_option('idehweb_lwp_settings');
        $api_key = isset($options['idehweb_farazsms_api_key']) ? esc_attr($options['idehweb_farazsms_api_key']) : '';
        echo '<input type="password" name="idehweb_lwp_settings[idehweb_farazsms_api_key]" class="regular-text" value="' . esc_attr($api_key) . '" />';
        echo '<p class="description">' . esc_html__('Enter the Faraz SMS API Key from the panel (Api-Key header).', 'login-with-phone-number') . '</p>';
    }

    function setting_farazsms_line_number()
    {
        $options = get_option('idehweb_lwp_settings');
        $line_number = isset($options['idehweb_farazsms_line_number']) ? esc_attr($options['idehweb_farazsms_line_number']) : '';
        echo '<input type="text" name="idehweb_lwp_settings[idehweb_farazsms_line_number]" class="regular-text" value="' . esc_attr($line_number) . '" />';
        echo '<p class="description">' . esc_html__('Enter the Faraz SMS line number used as the sender.', 'login-with-phone-number') . '</p>';
    }

    function setting_farazsms_pattern_code()
    {
        $options = get_option('idehweb_lwp_settings');
        $pattern_code = isset($options['idehweb_farazsms_pattern_code']) ? esc_attr($options['idehweb_farazsms_pattern_code']) : '';
        echo '<input type="text" name="idehweb_lwp_settings[idehweb_farazsms_pattern_code]" class="regular-text" value="' . esc_attr($pattern_code) . '" />';
        echo '<p class="description">' . esc_html__('Enter the Faraz SMS pattern code for OTP login. Leave empty to send a simple SMS instead.', 'login-with-phone-number') . '</p>';
        echo '<p style="color: green" class="description">' . esc_html__('**Pattern sending is recommended for OTP verification.', 'login-with-phone-number') . '</p>';
    }

    function setting_farazsms_variable_name()
    {
        $options = get_option('idehweb_lwp_settings');
        $variable_name = isset($options['idehweb_farazsms_variable_name']) ? esc_attr($options['idehweb_farazsms_variable_name']) : 'var1';
        echo '<input type="text" name="idehweb_lwp_settings[idehweb_farazsms_variable_name]" class="regular-text" value="' . esc_attr($variable_name) . '" />';
        echo '<p class="description">' . esc_html__('Enter the pattern variable name that receives the OTP code. Default: var1', 'login-with-phone-number') . '</p>';
    }
}

global $lwp_farazsms;
$lwp_farazsms = new lwp_farazsms();
