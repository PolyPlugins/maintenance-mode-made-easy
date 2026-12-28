<?php

namespace PolyPlugins\Maintenance_Mode_Made_Easy;

use PolyPlugins\Maintenance_Mode_Made_Easy\Backend\Admin;
use PolyPlugins\Maintenance_Mode_Made_Easy\Backend\Enqueue;
use PolyPlugins\Maintenance_Mode_Made_Easy\Backend\Notices;

if (!defined('ABSPATH')) exit;

class Backend_Loader {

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
    $this->load_enqueue();
    $this->load_admin();
    $this->load_notices();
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
   * Load Admin
   *
   * @return void
   */
  public function load_admin() {
    $admin = new Admin($this->plugin, $this->version);
    $admin->init();
  }

  /**
   * Load Notices
   *
   * @return void
   */
  public function load_notices() {
    $notices = new Notices($this->plugin, $this->version);
    $notices->init();
  }

}
