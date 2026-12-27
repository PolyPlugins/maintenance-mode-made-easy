<?php

namespace PolyPlugins\Maintenance_Mode_Made_Easy;

if (!defined('ABSPATH')) exit;

class Updater {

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

  public function init() {
    add_action('admin_init', array($this, 'maybe_update'));
  }

  public function maybe_update() {
    $stored_version = get_option('mmme_version_polyplugins');

    // No stored version means this site already had the plugin before version tracking.
    if (!$stored_version) {
      $this->update_to_110();

      update_option('mmme_version_polyplugins', $this->version);

      return;
    }

    if (version_compare($stored_version, '1.1.0', '<')) {
      $this->update_to_110();

      update_option('mmme_version_polyplugins', '1.1.0');
    }
  }

  private function update_to_110() {
    // Store 0 instead of false. WordPress skips update_option() when the new value matches the missing-option default of false.
    update_option('mmme_notice_dismissed_polyplugins', 0);
  }

}
