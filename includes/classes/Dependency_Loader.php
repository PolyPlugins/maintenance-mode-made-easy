<?php

namespace PolyPlugins\Maintenance_Mode_Made_Easy;

if (!defined('ABSPATH')) exit;

class Dependency_Loader {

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
    $this->register_consent_api();
    $this->load_frontend();
    $this->load_backend();
    $this->load_updater();
  }

  /**
   * Register this plugin with WP Consent API.
   *
   * @return void
   */
  public function register_consent_api() {
    add_filter('wp_consent_api_registered_' . plugin_basename($this->plugin), array($this, 'consent_api_registered'));
  }

  /**
   * Mark this plugin as WP Consent API compatible.
   *
   * @return bool
   */
  public function consent_api_registered() {
    return true;
  }
  
  /**
   * Load Frontend
   *
   * @return void
   */
  public function load_frontend() {
    $frontend_loader = new Frontend_Loader($this->plugin, $this->version);
    $frontend_loader->init();
  }
  
  /**
   * Load Backend
   *
   * @return void
   */
  public function load_backend() {
    $backend_loader = new Backend_Loader($this->plugin, $this->version);
    $backend_loader->init();
  }

  /**
   * Load Updater
   *
   * @return void
   */
  public function load_updater() {
    $updater = new Updater($this->plugin, $this->version);
    $updater->init();
  }

}
