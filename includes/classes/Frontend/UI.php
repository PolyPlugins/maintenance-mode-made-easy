<?php

namespace PolyPlugins\Maintenance_Mode_Made_Easy\Frontend;

use PolyPlugins\Maintenance_Mode_Made_Easy\Utils;

if (!defined('ABSPATH')) exit;

class UI {

  /**
	 * Full path and filename of plugin.
	 *
	 * @var string $version Full path and filename of plugin.
	 */
  private $plugin;

	/**
	 * The version of this plugin.
	 *
	 * @var   string $version The current version of this plugin.
	 */
	private $version;

  /**
   * __construct
   *
   * @return void
   */
  public function __construct($plugin, $version) {
    $this->plugin  = $plugin;
    $this->version = $version;
  }
  
  /**
   * Init
   *
   * @return void
   */
  public function init() {
    add_action('init', array($this, 'maintenance_mode_check'));
    add_action('wp', array($this, 'maybe_show_preview'), 0, 1);

    if (!Utils::is_maintenance_enabled()) {
      return;
    }

    add_action('wp', array($this, 'maybe_show_maintenance_mode'), 0, 1);

    // Disable feeds
    add_action('do_feed_rdf', array($this, 'maybe_disable_feed'), 0, 1);
    add_action('do_feed_rss', array($this, 'maybe_disable_feed'), 0, 1);
    add_action('do_feed_rss2', array($this, 'maybe_disable_feed'), 0, 1);
    add_action('do_feed_atom', array($this, 'maybe_disable_feed'), 0, 1);
    
    add_action('woocommerce_after_checkout_validation', array($this, 'maybe_stop_woocommerce_checkout'), 10, 2);
    add_action('edd_checkout_error_checks', array($this, 'maybe_stop_edd_checkout'), 10, 2);

    if (Utils::get_option('block_rest_api')) {
      add_filter('rest_pre_dispatch', array($this, 'maybe_block_rest_api'), 10, 3);
    }

    if (Utils::get_option('block_xmlrpc')) {
      $this->maybe_block_xmlrpc();
    }

    if (Utils::get_option('block_yoast_sitemaps') && Utils::is_yoast_active()) {
      // Yoast exits on pre_get_posts, before the wp hook that shows the maintenance page.
      add_action('pre_get_posts', array($this, 'maybe_block_yoast_sitemaps'), 0, 1);
    }
  }
  
  /**
   * Check if maintenance mode has been enabled or disabled
   *
   * @return void
   */
  public function maintenance_mode_check()
  {
    if (isset($_GET['toggle_maintenance_mode']) && current_user_can('manage_options')) {
      $nonce = isset($_GET['nonce']) ? sanitize_text_field(wp_unslash($_GET['nonce'])) : '';

      if (wp_verify_nonce($nonce, 'toggle-maintenance-mode-nonce')) {
        Utils::toggle_maintenance_mode();

        // Remove query args
        wp_safe_redirect(remove_query_arg(array('toggle_maintenance_mode', 'nonce')));
        exit();
      }
    }
  }

  /**
   * Show the maintenance page for a backend preview request.
   *
   * @return void
   */
  public function maybe_show_preview()
  {
    if (!isset($_GET['mmme_preview'])) {
      return;
    }

    if (!Utils::can_bypass_maintenance()) {
      return;
    }

    $nonce = isset($_GET['_wpnonce']) ? sanitize_text_field(wp_unslash($_GET['_wpnonce'])) : '';

    if (!wp_verify_nonce($nonce, 'mmme_preview')) {
      return;
    }

    $this->show_maintenance_mode();
    exit();
  }

  /**
   * Maybe display maintenance mode if enabled
   *
   * @return void
   */
  public function maybe_show_maintenance_mode()
  {
    if (!Utils::is_maintenance_enabled()) {
      return;
    }

    if (defined('DOING_CRON') && DOING_CRON) {
      return;
    }

    if (defined('WP_CLI') && WP_CLI) {
      return;
    }

    if (defined('DOING_AJAX') && DOING_AJAX) {
      return;
    }

    $sanitized_request_uri = isset($_SERVER['REQUEST_URI']) ? sanitize_url(wp_unslash($_SERVER['REQUEST_URI'])) : '';

    $request_uri = trailingslashit(strtolower(@wp_parse_url($sanitized_request_uri, PHP_URL_PATH)));

    // Some URLs always need to be accessible
    if (Utils::is_excluded_url($request_uri)) {
      return;
    }

    if (Utils::is_excluded_page()) {
      return;
    }

    // Show Privacy Policy only when a real page is assigned. Loose comparison let 404s through when the ID was 0.
    $current_page_id   = (int) get_the_ID();
    $privacy_policy_id = (int) get_option('wp_page_for_privacy_policy');

    if ($privacy_policy_id > 0 && $current_page_id === $privacy_policy_id) {
      return;
    }

    if (!Utils::can_bypass_maintenance()) {
      // Allow access to login and admin pages. Match the path only so a query string cannot bypass maintenance.
      if (preg_match('#/wp-login\.php/$#', $request_uri) || is_admin()) {
        return;
      }

      $show_temporary_header = Utils::get_option('temporary_header');

      if ($show_temporary_header) {
        // Set header to show temporarily unavailable and to retry in an hour
        header(wp_get_server_protocol() . ' 503 Service Unavailable');
        header('Retry-After: ' . Utils::get_option('retry_header'));
      } else {
        header(wp_get_server_protocol() . ' 200 OK');
      }

      $this->show_maintenance_mode();

      // Stop further processing
      exit();
    }
  }
  
  /**
   * Send a 503 response for a blocked maintenance request.
   *
   * @param  string $content_type Response content type.
   * @return void
   */
  private function send_unavailable_headers($content_type = 'text/plain')
  {
    status_header(503);
    nocache_headers();
    header('Retry-After: ' . Utils::get_option('retry_header'));
    header('Content-Type: ' . $content_type . '; charset=' . get_bloginfo('charset'));
  }

  /**
   * Block REST API requests during maintenance mode.
   *
   * @param  mixed            $result  Dispatch result.
   * @param  WP_REST_Server   $server  REST server.
   * @param  WP_REST_Request  $request REST request.
   * @return mixed
   */
  public function maybe_block_rest_api($result, $server, $request) {
    if (null !== $result) {
      return $result;
    }

    if (Utils::can_bypass_maintenance()) {
      return $result;
    }

    header('Retry-After: ' . Utils::get_option('retry_header'));

    return new \WP_Error(
      'maintenance_mode',
      __('Service unavailable.', 'maintenance-mode-made-easy'),
      array('status' => 503)
    );
  }

  /**
   * Block XML-RPC requests during maintenance mode.
   *
   * @return void
   */
  public function maybe_block_xmlrpc()
  {
    if (!defined('XMLRPC_REQUEST') || !XMLRPC_REQUEST) {
      return;
    }

    $this->send_unavailable_headers('text/plain');
    echo esc_html(__('Service unavailable.', 'maintenance-mode-made-easy'));
    exit;
  }

  /**
   * Block Yoast sitemap requests during maintenance mode.
   *
   * @param  WP_Query $query Main query.
   * @return void
   */
  public function maybe_block_yoast_sitemaps($query)
  {
    if (!$query->is_main_query()) {
      return;
    }

    if (Utils::can_bypass_maintenance()) {
      return;
    }

    $sitemap = $query->get('sitemap');
    $request_uri = isset($_SERVER['REQUEST_URI']) ? sanitize_url(wp_unslash($_SERVER['REQUEST_URI'])) : '';
    $path = strtolower((string) wp_parse_url($request_uri, PHP_URL_PATH));

    if (!$sitemap && !preg_match('/(^|\/)(sitemap_index|[a-z0-9_-]+-sitemap([0-9]+)?)\.xml$/', $path)) {
      return;
    }

    $this->send_unavailable_headers('text/plain');
    echo esc_html(__('Service unavailable.', 'maintenance-mode-made-easy'));
    exit;
  }

  /**
   * Maybe disable RSS feed if maintenance mode is enabled
   *
   * @return void
   */
  public function maybe_disable_feed()
  {
    $is_maintenance_enabled = Utils::is_maintenance_enabled();

    // If user is not logged in and maintenance mode is enabled
    if (!is_user_logged_in() && !empty($is_maintenance_enabled)) {
      nocache_headers();

      echo '<?xml version="1.0" encoding="UTF-8" ?><status>' . esc_html(__('Service unavailable.', 'maintenance-mode-made-easy')) . '</status>';
      
      exit;
    }
  }

  /**
   * Stop customers from ordering while in maintenance mode
   *
   * @return void
   */
  public function maybe_stop_woocommerce_checkout($fields, $errors) {
    if (Utils::can_bypass_maintenance()) {
      return;
    }

    if (Utils::is_maintenance_enabled()) {
      $error = __('Checkout is temporarily disabled due to maintenance. Please try again later.', 'maintenance-mode-made-easy');
      $errors->add('validation', $error);
    }
  }

  /**
   * Stop customers from purchasing while in maintenance mode
   *
   * @param  array $valid_data Validated checkout data.
   * @param  array $posted     Posted checkout data.
   * @return void
   */
  public function maybe_stop_edd_checkout($valid_data, $posted) {
    if (Utils::can_bypass_maintenance()) {
      return;
    }

    if (Utils::is_maintenance_enabled() && function_exists('edd_set_error')) {
      $error = __('Checkout is temporarily disabled due to maintenance. Please try again later.', 'maintenance-mode-made-easy');
      edd_set_error('maintenance_mode', $error);
    }
  }

  /**
   * Show the maintenance mode page
   *
   * @return void
   */
  private function show_maintenance_mode() {
    $template = Utils::get_safe_template();

    if ($template !== 'custom') {
      $template_file = Utils::get_template_index_path($template);

      if ($template_file) {
        include $template_file;
      } else {
        include plugin_dir_path($this->plugin) . 'templates/default/index.php';
      }
    } else {
      $theme_template = locate_template('maintenance.php');

      if ($theme_template) {
        // Include the template from the theme if it exists
        include $theme_template;
      } else {
        // Fallback in case the template is not found in the theme
        include plugin_dir_path($this->plugin) . 'templates/default/index.php';
      }
    }

    // Privacy Policy link is now handled in the template file
    ?>
    <!-- <div style="position: fixed; bottom: 20px; width: 100%;">
      <div style="text-align: center;">
        <a href="https://wordpress.org/plugins/maintenance-mode-made-easy/" rel="nofollow" target="_blank">Maintenance Mode Made Easy</a> built by <a href="https://www.polyplugins.com" rel="nofollow" target="_blank">Poly Plugins</a>.
      </div>
    </div> -->
    <?php
  }
  
}