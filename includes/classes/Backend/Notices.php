<?php

namespace PolyPlugins\Maintenance_Mode_Made_Easy\Backend;

if (!defined('ABSPATH')) exit;

class Notices {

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
    add_action('admin_notices', array($this, 'maybe_show_notice'));
    add_action('wp_ajax_mmme_dismiss_notice_nonce', array($this, 'dismiss_notice'));
  }
  
  /**
   * Maybe show notice
   *
   * @return void
   */
  public function maybe_show_notice() {
    $is_dismissed = get_option('mmme_notice_dismissed_polyplugins', 1);

    if ($is_dismissed) {
      return;
    }

    if ($this->version == '1.1.0') {
      $this->notice_110();
    }
  }
  
  /**
   * Notice for v1.1.0
   *
   * @return void
   */
  public function notice_110() {
    ?>
    <div class="notice notice-success is-dismissible maintenance-mode-made-easy">
      <h2><?php echo esc_html__('Maintenance Mode Made Easy has been updated', 'maintenance-mode-made-easy'); ?></h2>
      <p><?php echo esc_html__('Check out the settings panel for new options, including bypassing pages and blocking API access.', 'maintenance-mode-made-easy'); ?></p>
      <p><a class="button" href="<?php echo esc_url(admin_url('options-general.php?page=maintenance-mode-made-easy')); ?>"><?php echo esc_html__('View Settings', 'maintenance-mode-made-easy'); ?></a></p>
    </div>
    <?php
  }
  
  /**
   * Dismiss notice
   *
   * @return void
   */
  public function dismiss_notice() {
    if (!isset($_POST['nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'mmme_dismiss_notice_nonce')) {
      wp_send_json_error(array(
        'message' => 'Invalid session',
        'status'  => 403
      ), 403);
    }

    if (!current_user_can('manage_options')) {
      wp_send_json_error(array(
        'message' => 'Unauthorized',
        'status'  => 401
      ), 401);
    }

    update_option('mmme_notice_dismissed_polyplugins', 1);
  }

}
