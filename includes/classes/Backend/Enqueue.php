<?php

namespace PolyPlugins\Maintenance_Mode_Made_Easy\Backend;

use PolyPlugins\Maintenance_Mode_Made_Easy\Utils;

if (!defined('ABSPATH')) exit;

class Enqueue {

  /**
	 * Full path and filename of plugin.
	 *
	 * @var string $version Full path and filename of plugin.
	 */
  private $plugin;

	/**
	 * The version of this plugin.
	 *
	 * @var string $version The current version of this plugin.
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
    add_action('admin_enqueue_scripts', array($this, 'enqueue'));
  }
  
  /**
   * Enqueue scripts and styles
   *
   * @param string $hook_suffix The current admin page hook.
   * @return void
   */
  public function enqueue($hook_suffix) {
    $is_settings = ($hook_suffix === 'settings_page_maintenance-mode-made-easy');
    $is_plugins  = ($hook_suffix === 'plugins.php');

    if ($is_settings || $is_plugins) {
      wp_enqueue_style('maintenance-mode-settings', plugins_url('/assets/css/backend/settings.css', $this->plugin), array(), $this->version);
    }

    if ($is_settings) {
      $this->enqueue_scripts();
      $this->enqueue_wordpress();
    }

    $this->maybe_enqueue_top_bar();
    $this->enqueue_dismiss_notices();
  }

  /**
   * Enqueue upgrade notice assets
   *
   * @return void
   */
  private function enqueue_dismiss_notices() {
    wp_enqueue_style('maintenance-mode-notices', plugins_url('/assets/css/backend/notices.css', $this->plugin), array(), $this->version);
    wp_enqueue_script('maintenance-mode-dismiss-notices', plugins_url('/assets/js/backend/dismiss-notices.js', $this->plugin), array('jquery'), $this->version, true);
    wp_localize_script(
      'maintenance-mode-dismiss-notices',
      'mmme_dismiss_object',
      array(
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce'    => wp_create_nonce('mmme_dismiss_notice_nonce')
      )
    );
  }
  
  /**
   * Enqueue scripts
   *
   * @return void
   */
  private function enqueue_scripts() {
    wp_enqueue_script('maintenance-mode-settings', plugins_url('/assets/js/backend/settings.js', $this->plugin), array('jquery', 'wp-color-picker', 'wp-i18n'), $this->version, true);
    wp_set_script_translations('maintenance-mode-settings', 'maintenance-mode-made-easy', plugin_dir_path($this->plugin) . '/languages/');
  }
  
  /**
   * Enqueue WordPress related styles and scripts
   *
   * @return void
   */
  private function enqueue_wordpress() {
    wp_enqueue_media();
    wp_enqueue_editor();
    wp_enqueue_style('wp-color-picker');
  }
  
  /**
   * Maybe enqueue top bar styles and scripts
   *
   * @return void
   */
  private function maybe_enqueue_top_bar() {
    if (Utils::is_maintenance_enabled()) {
      wp_enqueue_style('maintenance-mode-top-bar', plugins_url('/assets/css/backend/top-bar.css', $this->plugin), array(), $this->version);
    }
  }

}
