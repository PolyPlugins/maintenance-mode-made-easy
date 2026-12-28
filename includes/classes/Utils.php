<?php

namespace PolyPlugins\Maintenance_Mode_Made_Easy;

if (!defined('ABSPATH')) exit;

class Utils {
    
  /**
   * Get the status of maintenance mode
   *
   * @return bool $maintenance_mode_status The maintenance mode status
   */
  public static function is_maintenance_enabled()
  {
    $maintenance_mode_status = self::get_option('enabled') ? self::get_option('enabled') : false;

    return $maintenance_mode_status;
  }

  /**
   * Check if Yoast SEO is active.
   *
   * @return bool
   */
  public static function is_yoast_active()
  {
    if (defined('WPSEO_VERSION')) {
      return true;
    }

    $active_plugins = (array) get_option('active_plugins', array());

    return in_array('wordpress-seo/wp-seo.php', $active_plugins, true);
  }

  /**
   * Check if a supported consent plugin is available.
   *
   * @return bool
   */
  public static function has_consent_plugin()
  {
    return function_exists('wp_has_consent') || class_exists('COMPLIANZ');
  }

  /**
   * Check if the visitor has given statistics consent.
   *
   * @return bool
   */
  public static function has_statistics_consent()
  {
    if (function_exists('wp_has_consent')) {
      return wp_has_consent('statistics');
    }

    // Keep the old Complianz cookie check for sites that have not installed WP Consent API yet.
    if (class_exists('COMPLIANZ')) {
      $statistics_consent = isset($_COOKIE['cmplz_statistics']) ? sanitize_text_field(wp_unslash($_COOKIE['cmplz_statistics'])) : '';

      return 'allow' === $statistics_consent;
    }

    return false;
  }

  /**
   * Toggle maintenance mode
   *
   * @return void
   */
  public static function toggle_maintenance_mode()
  {
    // If user isn't admin don't allow them to toggle maintenance mode
    if (!current_user_can('manage_options')) {
      return;
    }

    $is_maintenance_enabled = self::is_maintenance_enabled();

    // Toggle maintenance mode
    self::update_option('enabled', !$is_maintenance_enabled);

    // Clear various caches
    self::clear_cache();
  }

  /**
   * Checks if the current user can bypass maintenance mode
   * 
   * @return bool True if user can bypass, false otherwise
   */
  public static function can_bypass_maintenance() {
    if (self::is_allowed_ip()) {
      return true;
    }

    // If user is not logged in, they can't bypass
    if (!is_user_logged_in()) {
      return false;
    }

    $current_user_id = get_current_user_id();
    $user_data = get_userdata($current_user_id);

    if (!$user_data) {
      return false;
    }

    $current_user_roles = $user_data->roles;
    // Use the plugin's get_option method instead of WordPress get_option
    $allowed_roles = self::get_option('bypass_roles');

    // If no roles are set or it's not an array, default to administrator only
    if (!is_array($allowed_roles) || empty($allowed_roles)) {
      $allowed_roles = array('administrator');
    }

    // Check if any of the user's roles are in the allowed roles
    foreach ($current_user_roles as $role) {
      if (in_array($role, $allowed_roles)) {
        return true;
      }
    }

    return false;
  }

  /**
   * Check if the current visitor IP is on the bypass list.
   *
   * @return bool
   */
  public static function is_allowed_ip() {
    $allowed_ips = self::get_option('bypass_ips');

    if (!is_array($allowed_ips) || empty($allowed_ips)) {
      return false;
    }

    $visitor_ip = self::get_visitor_ip();

    if (!$visitor_ip) {
      return false;
    }

    return in_array($visitor_ip, $allowed_ips, true);
  }

  /**
   * Get the visitor IP from the direct connection address.
   *
   * @return string
   */
  public static function get_visitor_ip() {
    $visitor_ip = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : '';

    if (!filter_var($visitor_ip, FILTER_VALIDATE_IP)) {
      return '';
    }

    return $visitor_ip;
  }

  /**
   * Check if the url is excluded
   *
   * @param  mixed $url         The url to check if excluded
   * @return bool  $is_excluded True or false
   */
  public static function is_excluded_url($url)
  {
    $excluded_urls = array(
      '/wp-admin/',
      '/admin/',
      '/wp-login.php',
      '/feed/',
      '/feed/rss/',
      '/feed/rss2/',
      '/feed/rdf/',
      '/feed/atom/',
    );

    $is_excluded = in_array($url, $excluded_urls) ? true : false;

    return $is_excluded;
  }

  /**
   * Check if the current page slug is excluded from maintenance mode.
   *
   * @return bool
   */
  public static function is_excluded_page()
  {
    $excluded_pages = self::get_option('bypass_pages');

    if (!is_array($excluded_pages) || empty($excluded_pages)) {
      return false;
    }

    $current_post = get_post();

    if (!$current_post || 'page' !== $current_post->post_type || empty($current_post->post_name)) {
      return false;
    }

    return in_array($current_post->post_name, $excluded_pages, true);
  }

  /**
   * Handle clearing various cache
   *
   * @return void
   */
  public static function clear_cache()
  {
    wp_cache_flush();

    if (function_exists('w3tc_flush_all')) {
      w3tc_flush_all();
    }

    if (function_exists('wp_cache_clear_cache')) {
      wp_cache_clear_cache();
    }

    if (method_exists('LiteSpeed_Cache_API', 'purge_all')) {
      LiteSpeed_Cache_API::purge_all();
    }

    if (class_exists('Endurance_Page_Cache')) {
      $epc = new Endurance_Page_Cache;
      $epc->purge_all();
    }

    if (class_exists('SG_CachePress_Supercacher') && method_exists('SG_CachePress_Supercacher', 'purge_cache')) {
      SG_CachePress_Supercacher::purge_cache(true);
    }

    if (class_exists('SiteGround_Optimizer\Supercacher\Supercacher')) {
      SiteGround_Optimizer\Supercacher\Supercacher::purge_cache();
    }

    if (isset($GLOBALS['wp_fastest_cache']) && method_exists($GLOBALS['wp_fastest_cache'], 'deleteCache')) {
      $GLOBALS['wp_fastest_cache']->deleteCache(true);
    }

    if (is_callable(array('Swift_Performance_Cache', 'clear_all_cache'))) {
      Swift_Performance_Cache::clear_all_cache();
    }

    if (is_callable(array('Hummingbird\WP_Hummingbird', 'flush_cache'))) {
      Hummingbird\WP_Hummingbird::flush_cache(true, false);
    }

    if (function_exists('rocket_clean_domain')) {
      rocket_clean_domain();
    }

    do_action('cache_enabler_clear_complete_cache');
  }

  /**
   * Get maintenance mode options
   *
   * @return array $options The maintenance mode options
   */
  public static function get_options() {
    $options = get_option('maintenance_mode_settings_polyplugins');

    return $options;
  }
  
  /**
   * Get maintenance mode option from options array
   *
   * @param  string $option The option to retrieve from options
   * @return mixed  $option The retrieved option value
   */
  public static function get_option($option) {
    $options = self::get_options();
    $option  = isset($options[$option]) ? $options[$option] : false;

    return $option;
  }
  
  /**
   * Update an option
   *
   * @param  string $option The option name
   * @param  mixed  $value  The option value
   * @return void
   */
  public static function update_option($option, $value) {
    $options          = self::get_options();
    $options[$option] = $value;

    update_option('maintenance_mode_settings_polyplugins', $options);
  }

  /**
   * Convert Hex color to RGBA
   *
   * @param  mixed $hex
   * @param  mixed $alpha
   * @return string
   */
  public static function hex_to_rgba($hex, $alpha = null) {
    $hex = self::get_safe_hex_color($hex, '#000000');
    $hex = ltrim($hex, '#');

    if (3 === strlen($hex)) {
      $hex = substr($hex, 0, 1) . substr($hex, 0, 1) . substr($hex, 1, 1) . substr($hex, 1, 1) . substr($hex, 2, 1) . substr($hex, 2, 1);
    }
    
    // Get the red, green, and blue values
    $r = hexdec(substr($hex, 0, 2));
    $g = hexdec(substr($hex, 2, 2));
    $b = hexdec(substr($hex, 4, 2));

    // If alpha is provided, return rgba format, otherwise return rgb
    if ($alpha !== null) {
      $alpha = is_numeric($alpha) ? (float) $alpha : 0;

      if ($alpha > 1) {
        $alpha = $alpha / 100; // Convert percentage to decimal
      }

      if ($alpha < 0) {
        $alpha = 0;
      }

      if ($alpha > 1) {
        $alpha = 1;
      }

      return 'rgba(' . (int) $r . ', ' . (int) $g . ', ' . (int) $b . ', ' . $alpha . ')';
    } else {
      return 'rgb(' . (int) $r . ', ' . (int) $g . ', ' . (int) $b . ')';
    }
  }

  /**
   * Return a hex color that is safe to print in CSS.
   *
   * @param  mixed  $color    The color value to check.
   * @param  string $fallback Fallback hex color.
   * @return string
   */
  public static function get_safe_hex_color($color, $fallback = '#ffffff') {
    $safe_color = sanitize_hex_color($color);

    if (!$safe_color) {
      return $fallback;
    }

    return $safe_color;
  }

  /**
   * Return a URL that is safe to print inside a CSS url() value.
   *
   * @param  mixed $url The URL to check.
   * @return string
   */
  public static function get_safe_css_url($url) {
    $safe_url = esc_url_raw($url, array('http', 'https'));

    if (!$safe_url) {
      return '';
    }

    // Reject values that can break out of a CSS url('...') declaration.
    if (preg_match('/[\'"\(\)\\\\;\{\}\s]/', $safe_url)) {
      return '';
    }

    return $safe_url;
  }

  /**
   * Get template slugs that may be included.
   *
   * @return array
   */
  public static function get_allowed_templates() {
    $template_path = dirname(__DIR__, 2) . '/templates/';
    $templates     = array('custom');

    if (!is_dir($template_path)) {
      $templates[] = 'default';
      return $templates;
    }

    $items = scandir($template_path);

    foreach ($items as $item) {
      $item_path = $template_path . $item;

      if (is_dir($item_path) && !in_array($item, array('.', '..'), true) && preg_match('/^[a-z0-9_-]+$/', $item)) {
        $templates[] = $item;
      }
    }

    if (!in_array('default', $templates, true)) {
      $templates[] = 'default';
    }

    return $templates;
  }

  /**
   * Get a template slug that is safe to include.
   *
   * @return string
   */
  public static function get_safe_template() {
    $template = self::get_option('template') ? self::get_option('template') : 'default';

    if (!in_array($template, self::get_allowed_templates(), true)) {
      return 'default';
    }

    return $template;
  }

  /**
   * Get the index file for an allowlisted plugin template.
   *
   * @param  string $template Template slug.
   * @return string
   */
  public static function get_template_index_path($template) {
    if (!in_array($template, self::get_allowed_templates(), true) || 'custom' === $template) {
      $template = 'default';
    }

    $templates_dir = realpath(dirname(__DIR__, 2) . '/templates');
    $template_file = realpath(dirname(__DIR__, 2) . '/templates/' . $template . '/index.php');

    if (!$templates_dir || !$template_file) {
      return '';
    }

    // Reject paths that resolve outside the plugin templates directory.
    if (0 !== strpos($template_file, $templates_dir . DIRECTORY_SEPARATOR)) {
      return '';
    }

    return $template_file;
  }

}