<?php
/**
 * Classe de sanitização e validação
 *
 * @package GeoIaWp
 * @subpackage Security
 * @author Alex Barbosa
 */

namespace GeoRankOpt\Security;

/**
 * Classe responsável pela sanitização e validação de dados
 */
class GeoIaWpSanitizer {

    /**
     * Sanitizar texto
     *
     * @param string $text
     * @return string
     */
    public static function sanitize_text($text) {
        return sanitize_text_field($text);
    }

    /**
     * Sanitizar HTML
     *
     * @param string $html
     * @return string
     */
    public static function sanitize_html($html) {
        return wp_kses_post($html);
    }

    /**
     * Sanitizar array
     *
     * @param array $array
     * @return array
     */
    public static function sanitize_array($array) {
        if (!is_array($array)) {
            return [];
        }

        $sanitized = [];

        foreach ($array as $key => $value) {
            if (is_array($value)) {
                $sanitized[$key] = self::sanitize_array($value);
            } else {
                $sanitized[$key] = self::sanitize_text($value);
            }
        }

        return $sanitized;
    }

    /**
     * Validar nonce
     *
     * @param string $nonce
     * @param string $action
     * @return bool
     */
    public static function verify_nonce($nonce, $action = 'georankopt_nonce') {
        return wp_verify_nonce( sanitize_text_field( wp_unslash( $nonce ) ), $action ) !== false;
    }

    /**
     * Validar permissão
     *
     * @param string $capability
     * @return bool
     */
    public static function verify_capability($capability = 'manage_options') {
        return current_user_can($capability);
    }

    /**
     * Validar email
     *
     * @param string $email
     * @return bool
     */
    public static function validate_email($email) {
        return is_email($email);
    }

    /**
     * Validar URL
     *
     * @param string $url
     * @return bool
     */
    public static function validate_url($url) {
        return filter_var($url, FILTER_VALIDATE_URL) !== false;
    }

    /**
     * Validar número
     *
     * @param mixed $number
     * @param int $min
     * @param int $max
     * @return bool
     */
    public static function validate_number($number, $min = 0, $max = 100) {
        return is_numeric($number) && $number >= $min && $number <= $max;
    }

    /**
     * Escapar atributo HTML
     *
     * @param string $text
     * @return string
     */
    public static function escape_attr($text) {
        return esc_attr($text);
    }

    /**
     * Escapar HTML
     *
     * @param string $text
     * @return string
     */
    public static function escape_html($text) {
        return esc_html($text);
    }

    /**
     * Escapar URL
     *
     * @param string $url
     * @return string
     */
    public static function escape_url($url) {
        return esc_url($url);
    }

    /**
     * Escapar JavaScript
     *
     * @param string $text
     * @return string
     */
    public static function escape_js($text) {
        return wp_json_encode($text);
    }
}
