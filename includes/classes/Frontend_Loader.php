<?php

namespace PolyPlugins\Maintenance_Mode_Made_Easy;

use PolyPlugins\Maintenance_Mode_Made_Easy\Frontend\Enqueue;
use PolyPlugins\Maintenance_Mode_Made_Easy\Frontend\UI;

if (!defined('ABSPATH')) exit;

class Frontend_Loader {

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
    $this->load_ui();

    if (Utils::is_maintenance_enabled()) {
      $this->load_enqueue();
    }
  }
  
  /**
   * Load UI
   *
   * @return void
   */
  public function load_enqueue() {
    $gui = new Enqueue($this->plugin, $this->version);
    $gui->init();
  }
  
  /**
   * Load UI
   *
   * @return void
   */
  public function load_ui() {
    $gui = new UI($this->plugin, $this->version);
    $gui->init();
  }

}
