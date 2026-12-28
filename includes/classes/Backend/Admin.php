<?php

namespace PolyPlugins\Maintenance_Mode_Made_Easy\Backend;

use PolyPlugins\Maintenance_Mode_Made_Easy\Utils;

if (!defined('ABSPATH')) exit;

class Admin {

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
    add_action('admin_bar_menu', array($this, 'add_admin_bar'), 100);
		add_action('admin_menu', array($this, 'add_admin_menu'));
		add_action('admin_init', array($this, 'settings_init'));
    add_filter('plugin_action_links_' . plugin_basename($this->plugin), array($this, 'plugin_action_links'));
    add_filter('plugin_row_meta', array($this, 'plugin_meta_links'), 10, 2);
  }

  /**
   * Add a way to toggle maintenance mode via admin bar
   *
   * @param  mixed $wp_admin_bar
   * @return void
   */
  public function add_admin_bar($wp_admin_bar)
  {
    if (!Utils::can_bypass_maintenance()) {
      return;
    }

    $is_maintenance_enabled = Utils::is_maintenance_enabled();
    $settings_page          = 'options-general.php?page=maintenance-mode-made-easy';
    
    $menu_args = array(
      'id'     => 'maintenance_mode',
      'title'  => 'Maintenance Mode',
      'href'   => admin_url($settings_page),
      'meta'   => array(
        'class' => $is_maintenance_enabled ? 'active' : '',
      ),
    );

    $wp_admin_bar->add_node($menu_args);

    if (current_user_can('manage_options')) {
      $toggle_submenu_args = array(
        'id'     => 'toggle_maintenance_mode',
        'title'  => $is_maintenance_enabled ? 'Disable' : 'Enable',
        'href'   => add_query_arg(
          array(
            'toggle_maintenance_mode' => '1',
            'nonce'                   => wp_create_nonce('toggle-maintenance-mode-nonce'),
          ),
          admin_url()
        ),
        'parent' => 'maintenance_mode',
      );

      $wp_admin_bar->add_node($toggle_submenu_args);
    }

    $settings_submenu_args = array(
      'id'     => 'maintenance_mode_settings',
      'title'  => __('Settings', 'maintenance-mode-made-easy'),
      'href'   => admin_url($settings_page),
      'parent' => 'maintenance_mode',
    );

    $wp_admin_bar->add_node($settings_submenu_args);
  }

	/**
	 * Add admin menu to backend
	 *
	 * @return void
	 */
	public function add_admin_menu() {
		add_submenu_page('options-general.php', __('Maintenance Mode Made Easy', 'maintenance-mode-made-easy'), __('Maintenance Mode', 'maintenance-mode-made-easy'), 'manage_options', 'maintenance-mode-made-easy', array($this, 'options_page'));
	}

  /**
   * Add a Settings link on the Plugins screen.
   *
   * @param  array $links Plugin action links.
   * @return array
   */
  public function plugin_action_links($links) {
    $settings_url  = admin_url('options-general.php?page=maintenance-mode-made-easy');
    $settings_link = '<a class="mmme-plugin-settings" href="' . esc_url($settings_url) . '">' . esc_html__('Settings', 'maintenance-mode-made-easy') . '</a>';

    array_unshift($links, $settings_link);

    return $links;
  }

  /**
   * Add a Support link on the Plugins screen.
   *
   * @param  array  $links            Plugin meta links.
   * @param  string $plugin_base_name Plugin basename.
   * @return array
   */
  public function plugin_meta_links($links, $plugin_base_name) {
    if ($plugin_base_name === plugin_basename($this->plugin)) {
      $links[] = '<a class="mmme-plugin-support" href="' . esc_url('https://wordpress.org/support/plugin/maintenance-mode-made-easy/') . '" target="_blank">' . esc_html__('Support', 'maintenance-mode-made-easy') . '</a>';
    }

    return $links;
  }
  
	/**
	 * Initialize Settings
	 *
	 * @return void
	 */
	public function settings_init() {
    register_setting(
      'maintenance_mode_polyplugins',
      'maintenance_mode_settings_polyplugins',
      array($this, 'sanitize')
    );
	}

  /**
   * Render a toggle setting card.
   *
   * @param  string $id    Field id.
   * @param  string $name  Option input name.
   * @param  string $label Visible label.
   * @param  mixed  $value Current value.
   * @param  string $help  Optional description.
   * @return void
   */
  private function render_toggle_card($id, $name, $label, $value, $help = '') {
    ?>
    <article class="mmme-general__card">
      <div class="mmme-general__card-head">
        <div>
          <h3 class="mmme-general__card-title"><?php echo esc_html($label); ?></h3>
          <?php if ($help) : ?>
            <p class="mmme-general__help"><?php echo esc_html($help); ?></p>
          <?php endif; ?>
        </div>
        <label class="mmme-toggle" for="<?php echo esc_attr($id); ?>">
          <input type="checkbox" name="<?php echo esc_attr($name); ?>" id="<?php echo esc_attr($id); ?>" <?php checked(1, $value, true); ?> />
          <span class="mmme-toggle__switch" aria-hidden="true"></span>
          <span class="screen-reader-text"><?php echo esc_html($label); ?></span>
        </label>
      </div>
    </article>
    <?php
  }

  /**
   * Get a nested option value.
   *
   * @param  string $group Option group.
   * @param  string $key   Option key.
   * @return string
   */
  private function get_nested_option($group, $key) {
    $options = Utils::get_option($group);

    if (!is_array($options) || !isset($options[$key])) {
      return '';
    }

    return $options[$key];
  }
	
	/**
	 * Render options page
	 *
	 * @return void
	 */
	public function options_page() {
    $templates = $this->get_templates();
    $template  = Utils::get_option('template') ? Utils::get_option('template') : 'default';
    $analytics = Utils::get_option('analytics') ? Utils::get_option('analytics') : 'disabled';
    $roles     = wp_roles()->get_names();
    $selected_roles = Utils::get_option('bypass_roles') ?: array();
    $bypass_ips = Utils::get_option('bypass_ips');
    $bypass_ips = is_array($bypass_ips) ? $bypass_ips : array();
    $bypass_pages = Utils::get_option('bypass_pages');
    $bypass_pages = is_array($bypass_pages) ? $bypass_pages : array();
    $background_image = Utils::get_option('background_image');
    $opacity = Utils::get_option('background_color_opacity');
    $consent_plugin_missing = !Utils::has_consent_plugin();
    $preview_url = wp_nonce_url(add_query_arg('mmme_preview', '1', home_url('/')), 'mmme_preview');
  ?>
    <div class="wrap mmme-settings">
      <?php settings_errors(); ?>
      <?php // Core moves admin notices after this. The title lives inside the header row, so without this marker notices sit beside Save Changes. ?>
      <hr class="wp-header-end" />
      <form action="options.php" method="post">
        <?php settings_fields('maintenance_mode_polyplugins'); ?>
        <div class="mmme-settings__layout">
          <div class="mmme-settings__workspace">
            <div class="mmme-settings__header">
              <div class="mmme-settings__logo">
                <img class="mmme-settings__logo-img" src="<?php echo esc_url(plugins_url('/assets/img/logo.png', $this->plugin)); ?>" alt="<?php esc_attr_e('Maintenance Mode Made Easy', 'maintenance-mode-made-easy'); ?>" width="150" height="50" />
                <img class="mmme-settings__logo-icon" src="<?php echo esc_url(plugins_url('/assets/img/icon.png', $this->plugin)); ?>" alt="" width="48" height="48" />
              </div>
              <div class="mmme-settings__heading">
                <div class="mmme-settings__heading-text">
                  <h1 class="mmme-settings__title" id="mmme-active-title"><?php esc_html_e('General', 'maintenance-mode-made-easy'); ?></h1>
                  <p class="mmme-settings__summary" id="mmme-active-summary"><?php esc_html_e('Turn maintenance mode on or off.', 'maintenance-mode-made-easy'); ?></p>
                </div>
                <div class="mmme-settings__actions">
                  <a class="mmme-preview" href="<?php echo esc_url($preview_url); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Preview', 'maintenance-mode-made-easy'); ?></a>
                  <button type="submit" class="mmme-save"><?php esc_html_e('Save Changes', 'maintenance-mode-made-easy'); ?></button>
                </div>
              </div>
            </div>
            <div class="mmme-settings__body">
              <nav class="mmme-nav" aria-label="<?php esc_attr_e('Settings sections', 'maintenance-mode-made-easy'); ?>">
                <div class="mmme-nav__list" role="tablist">
                  <button type="button" class="mmme-nav__tab is-active" id="mmme-tab-general" role="tab" data-tab="#mmme-panel-general" data-description="<?php esc_attr_e('Turn maintenance mode on or off.', 'maintenance-mode-made-easy'); ?>" aria-controls="mmme-panel-general" aria-selected="true">
                    <span class="dashicons dashicons-admin-settings" aria-hidden="true"></span>
                    <span class="mmme-nav__label"><?php esc_html_e('General', 'maintenance-mode-made-easy'); ?></span>
                  </button>
                  <button type="button" class="mmme-nav__tab" id="mmme-tab-design" role="tab" data-tab="#mmme-panel-design" data-description="<?php esc_attr_e('Set the maintenance page template, text, and colors.', 'maintenance-mode-made-easy'); ?>" aria-controls="mmme-panel-design" aria-selected="false">
                    <span class="dashicons dashicons-art" aria-hidden="true"></span>
                    <span class="mmme-nav__label"><?php esc_html_e('Design', 'maintenance-mode-made-easy'); ?></span>
                  </button>
                  <button type="button" class="mmme-nav__tab" id="mmme-tab-bypass" role="tab" data-tab="#mmme-panel-bypass" data-description="<?php esc_attr_e('Choose who can bypass maintenance mode and which pages stay public.', 'maintenance-mode-made-easy'); ?>" aria-controls="mmme-panel-bypass" aria-selected="false">
                    <span class="dashicons dashicons-unlock" aria-hidden="true"></span>
                    <span class="mmme-nav__label"><?php esc_html_e('Bypass', 'maintenance-mode-made-easy'); ?></span>
                  </button>
                  <button type="button" class="mmme-nav__tab" id="mmme-tab-analytics" role="tab" data-tab="#mmme-panel-analytics" data-description="<?php esc_attr_e('Track visits to the maintenance page.', 'maintenance-mode-made-easy'); ?>" aria-controls="mmme-panel-analytics" aria-selected="false">
                    <span class="dashicons dashicons-chart-pie" aria-hidden="true"></span>
                    <span class="mmme-nav__label"><?php esc_html_e('Analytics', 'maintenance-mode-made-easy'); ?></span>
                  </button>
                  <button type="button" class="mmme-nav__tab" id="mmme-tab-social" role="tab" data-tab="#mmme-panel-social" data-description="<?php esc_attr_e('Add social profile links to the maintenance page.', 'maintenance-mode-made-easy'); ?>" aria-controls="mmme-panel-social" aria-selected="false">
                    <span class="dashicons dashicons-share" aria-hidden="true"></span>
                    <span class="mmme-nav__label"><?php esc_html_e('Social', 'maintenance-mode-made-easy'); ?></span>
                  </button>
                  <button type="button" class="mmme-nav__tab" id="mmme-tab-contact" role="tab" data-tab="#mmme-panel-contact" data-description="<?php esc_attr_e('Show email and phone links on the maintenance page.', 'maintenance-mode-made-easy'); ?>" aria-controls="mmme-panel-contact" aria-selected="false">
                    <span class="dashicons dashicons-email" aria-hidden="true"></span>
                    <span class="mmme-nav__label"><?php esc_html_e('Contact', 'maintenance-mode-made-easy'); ?></span>
                  </button>
                  <button type="button" class="mmme-nav__tab" id="mmme-tab-support" role="tab" data-tab="#mmme-panel-support" data-description="<?php esc_attr_e('Get help, report issues, or share feedback.', 'maintenance-mode-made-easy'); ?>" aria-controls="mmme-panel-support" aria-selected="false">
                    <span class="dashicons dashicons-sos" aria-hidden="true"></span>
                    <span class="mmme-nav__label"><?php esc_html_e('Support', 'maintenance-mode-made-easy'); ?></span>
                  </button>
                </div>
              </nav>
              <div class="mmme-main">
                <section id="mmme-panel-general" class="mmme-panel is-active" role="tabpanel" aria-labelledby="mmme-active-title">
                  <div class="mmme-general__settings">
                    <?php $this->render_toggle_card('enabled', 'maintenance_mode_settings_polyplugins[enabled]', __('Enabled', 'maintenance-mode-made-easy'), Utils::get_option('enabled'), __('Turn maintenance mode on or off.', 'maintenance-mode-made-easy')); ?>
                    <?php $this->render_toggle_card('temporary_header', 'maintenance_mode_settings_polyplugins[temporary_header]', __('Send 503 Header', 'maintenance-mode-made-easy'), Utils::get_option('temporary_header'), __('Provide 503 header to show search engines the site is temporarily down?', 'maintenance-mode-made-easy')); ?>
                    <?php $this->render_toggle_card('block_rest_api', 'maintenance_mode_settings_polyplugins[block_rest_api]', __('Block REST API', 'maintenance-mode-made-easy'), Utils::get_option('block_rest_api'), __('Return a 503 for REST API requests while maintenance mode is on.', 'maintenance-mode-made-easy')); ?>
                    <?php $this->render_toggle_card('block_xmlrpc', 'maintenance_mode_settings_polyplugins[block_xmlrpc]', __('Block XML-RPC', 'maintenance-mode-made-easy'), Utils::get_option('block_xmlrpc'), __('Return a 503 for XML-RPC requests while maintenance mode is on.', 'maintenance-mode-made-easy')); ?>
                    <?php if (Utils::is_yoast_active()) : ?>
                      <?php $this->render_toggle_card('block_yoast_sitemaps', 'maintenance_mode_settings_polyplugins[block_yoast_sitemaps]', __('Block Yoast Sitemaps', 'maintenance-mode-made-easy'), Utils::get_option('block_yoast_sitemaps'), __('Return a 503 for Yoast sitemap requests while maintenance mode is on.', 'maintenance-mode-made-easy')); ?>
                    <?php endif; ?>
                    <article class="mmme-general__card">
                      <h3 class="mmme-general__card-title"><?php esc_html_e('Retry After Header', 'maintenance-mode-made-easy'); ?></h3>
                      <input type="number" name="maintenance_mode_settings_polyplugins[retry_header]" id="retry_header" step="60" value="<?php echo esc_attr(Utils::get_option('retry_header')); ?>" />
                      <p class="mmme-general__help"><?php esc_html_e('Provide a Retry After header in seconds. This is only used for 503 requests.', 'maintenance-mode-made-easy'); ?></p>
                      <p class="mmme-general__help"><?php esc_html_e('If you believe your site will be in maintenance longer than 3600 seconds (1 hour) then adjust that here.', 'maintenance-mode-made-easy'); ?></p>
                    </article>
                  </div>
                </section>
                <section id="mmme-panel-design" class="mmme-panel" role="tabpanel" aria-labelledby="mmme-active-title" hidden>
                  <div class="mmme-general__settings">
                    <article class="mmme-general__card">
                      <h3 class="mmme-general__card-title"><?php esc_html_e('Template', 'maintenance-mode-made-easy'); ?></h3>
                      <select name="maintenance_mode_settings_polyplugins[template]" id="template">
                        <?php foreach ($templates as $theme_key => $theme_name) : ?>
                          <option value="<?php echo esc_attr($theme_key); ?>"<?php echo $template == $theme_key ? ' selected' : ''; ?>><?php echo esc_html($theme_name); ?></option>
                        <?php endforeach; ?>
                        <option value="custom"<?php echo $template == 'custom' ? ' selected' : ''; ?>><?php esc_html_e('Custom', 'maintenance-mode-made-easy'); ?></option>
                      </select>
                      <p class="mmme-general__help"><?php esc_html_e('Selecting custom will allow you to build your own custom template. Simply create a maintenance.php file in', 'maintenance-mode-made-easy'); ?> /wp-content/themes/<?php echo esc_html(get_stylesheet()); ?>/</p>
                      <p class="mmme-general__help"><?php esc_html_e("Note: If you don't use a child theme then updates to your theme will override the template.", 'maintenance-mode-made-easy'); ?></p>
                      <p class="mmme-general__help"><?php esc_html_e('Using your own custom template will not use any of the below settings.', 'maintenance-mode-made-easy'); ?></p>
                    </article>
                    <article class="mmme-general__card">
                      <h3 class="mmme-general__card-title"><?php esc_html_e('Heading', 'maintenance-mode-made-easy'); ?></h3>
                      <input type="text" name="maintenance_mode_settings_polyplugins[heading]" id="heading" placeholder="<?php esc_attr_e('Enter the heading for the maintenance page', 'maintenance-mode-made-easy'); ?>" value="<?php echo esc_attr(Utils::get_option('heading')); ?>" />
                    </article>
                    <article class="mmme-general__card">
                      <h3 class="mmme-general__card-title"><?php esc_html_e('Content', 'maintenance-mode-made-easy'); ?></h3>
                      <?php
                      wp_editor(
                        Utils::get_option('content'),
                        'maintenance_mode_content',
                        array(
                          'textarea_name' => 'maintenance_mode_settings_polyplugins[content]',
                          'textarea_rows' => 8,
                          'media_buttons' => true,
                          'teeny'         => false,
                          'tinymce'       => true,
                          'quicktags'     => true,
                        )
                      );
                      ?>
                    </article>
                    <article class="mmme-general__card">
                      <h3 class="mmme-general__card-title"><?php esc_html_e('Color', 'maintenance-mode-made-easy'); ?></h3>
                      <input type="text" id="color" class="mmme-color" name="maintenance_mode_settings_polyplugins[color]" value="<?php echo esc_attr(Utils::get_option('color')); ?>" />
                    </article>
                    <article class="mmme-general__card">
                      <h3 class="mmme-general__card-title"><?php esc_html_e('Background Color', 'maintenance-mode-made-easy'); ?></h3>
                      <input type="text" id="background_color" class="mmme-color" name="maintenance_mode_settings_polyplugins[background_color]" value="<?php echo esc_attr(Utils::get_option('background_color')); ?>" />
                    </article>
                    <article class="mmme-general__card">
                      <h3 class="mmme-general__card-title"><?php esc_html_e('Background Color Opacity', 'maintenance-mode-made-easy'); ?></h3>
                      <div class="mmme-range">
                        <input type="range" id="background_color_opacity" name="maintenance_mode_settings_polyplugins[background_color_opacity]" min="0" max="100" step="1" value="<?php echo esc_attr($opacity); ?>" />
                        <span id="range-value-display"><?php echo esc_html($opacity); ?></span>
                      </div>
                    </article>
                    <article class="mmme-general__card">
                      <h3 class="mmme-general__card-title"><?php esc_html_e('Background Image', 'maintenance-mode-made-easy'); ?></h3>
                      <div id="background-image-uploader">
                        <button type="button" class="mmme-support__button upload-background-image-button"><?php esc_html_e('Select Image', 'maintenance-mode-made-easy'); ?></button>
                        <button type="button" class="mmme-support__button mmme-support__button--ghost remove-background-image-button"><?php esc_html_e('Remove', 'maintenance-mode-made-easy'); ?></button>
                        <div class="background-image-preview">
                          <?php if (!empty($background_image)) : ?>
                            <img src="<?php echo esc_url($background_image); ?>" alt="<?php esc_attr_e('Background Image Preview', 'maintenance-mode-made-easy'); ?>" />
                          <?php endif; ?>
                        </div>
                        <input type="hidden" id="background_image" name="maintenance_mode_settings_polyplugins[background_image]" value="<?php echo esc_attr($background_image); ?>" />
                      </div>
                    </article>
                  </div>
                </section>
                <section id="mmme-panel-bypass" class="mmme-panel" role="tabpanel" aria-labelledby="mmme-active-title" hidden>
                  <div class="mmme-general__settings">
                    <article class="mmme-general__card">
                      <h3 class="mmme-general__card-title"><?php esc_html_e('Roles', 'maintenance-mode-made-easy'); ?></h3>
                      <select id="bypass_roles" name="maintenance_mode_settings_polyplugins[bypass_roles][]" multiple="multiple">
                        <?php foreach ($roles as $role_key => $role_name) :
                          if ($role_key == 'administrator') continue;
                          ?>
                          <option value="<?php echo esc_attr($role_key); ?>" <?php echo in_array($role_key, $selected_roles) ? 'selected' : ''; ?>>
                            <?php echo esc_html($role_name); ?>
                          </option>
                        <?php endforeach; ?>
                      </select>
                      <p class="mmme-general__help"><?php esc_html_e('Administrator is always bypassed. Hold Ctrl or Command to select more than one role.', 'maintenance-mode-made-easy'); ?></p>
                    </article>
                    <article class="mmme-general__card">
                      <h3 class="mmme-general__card-title"><?php esc_html_e('IP Addresses', 'maintenance-mode-made-easy'); ?></h3>
                      <textarea name="maintenance_mode_settings_polyplugins[bypass_ips]" id="bypass_ips" rows="6"><?php echo esc_textarea(implode("\n", $bypass_ips)); ?></textarea>
                      <p class="mmme-general__help"><?php esc_html_e('Add one IP address per line to let that visitor bypass maintenance mode.', 'maintenance-mode-made-easy'); ?></p>
                    </article>
                    <article class="mmme-general__card">
                      <h3 class="mmme-general__card-title"><?php esc_html_e('Pages', 'maintenance-mode-made-easy'); ?></h3>
                      <textarea name="maintenance_mode_settings_polyplugins[bypass_pages]" id="bypass_pages" rows="6"><?php echo esc_textarea(implode("\n", $bypass_pages)); ?></textarea>
                      <p class="mmme-general__help"><?php esc_html_e('Add one page slug per line to exclude that page from maintenance mode.', 'maintenance-mode-made-easy'); ?></p>
                    </article>
                  </div>
                </section>
                <section id="mmme-panel-analytics" class="mmme-panel" role="tabpanel" aria-labelledby="mmme-active-title" hidden>
                  <div class="mmme-general__settings">
                    <article class="mmme-general__card">
                      <h3 class="mmme-general__card-title"><?php esc_html_e('Analytics', 'maintenance-mode-made-easy'); ?></h3>
                      <select name="maintenance_mode_settings_polyplugins[analytics]" id="analytics">
                        <option value="disabled"<?php echo $analytics == 'disabled' ? ' selected' : ''; ?>><?php esc_html_e('Disabled', 'maintenance-mode-made-easy'); ?></option>
                        <option value="google"<?php echo $analytics == 'google' ? ' selected' : ''; ?>><?php esc_html_e('Google Analytics', 'maintenance-mode-made-easy'); ?></option>
                        <option value="matomo"<?php echo $analytics == 'matomo' ? ' selected' : ''; ?>><?php esc_html_e('Matomo', 'maintenance-mode-made-easy'); ?></option>
                      </select>
                    </article>
                    <article class="mmme-general__card mmme-analytics-google">
                      <h3 class="mmme-general__card-title"><?php esc_html_e('Google Analytics Tracking ID', 'maintenance-mode-made-easy'); ?></h3>
                      <input type="text" name="maintenance_mode_settings_polyplugins[ga_tracking_id]" id="ga_tracking_id" placeholder="G-XXXXXXXXXX" value="<?php echo esc_attr(Utils::get_option('ga_tracking_id')); ?>"<?php echo $consent_plugin_missing ? ' disabled' : ''; ?> />
                      <p class="mmme-general__help"><?php esc_html_e('Before enabling, make sure you are in compliance with data protection regulations.', 'maintenance-mode-made-easy'); ?></p>
                    </article>
                    <article class="mmme-general__card mmme-analytics-matomo">
                      <h3 class="mmme-general__card-title"><?php esc_html_e('Matomo URL', 'maintenance-mode-made-easy'); ?></h3>
                      <input type="text" name="maintenance_mode_settings_polyplugins[matomo_url]" id="matomo_url" placeholder="https://xxxxxxx.matomo.cloud/" value="<?php echo esc_attr(Utils::get_option('matomo_url')); ?>"<?php echo $consent_plugin_missing ? ' disabled' : ''; ?> />
                      <p class="mmme-general__help"><?php esc_html_e('Before enabling, make sure you are in compliance with data protection regulations.', 'maintenance-mode-made-easy'); ?></p>
                    </article>
                    <?php if ($consent_plugin_missing) { ?>
                      <article class="mmme-general__card mmme-analytics-gdpr">
                        <div class="mmme-general__card-head">
                          <div>
                            <h3 class="mmme-general__card-title"><?php esc_html_e('Bypass Consent', 'maintenance-mode-made-easy'); ?></h3>
                            <p class="mmme-general__help"><?php esc_html_e('Analytics tracking relies on the', 'maintenance-mode-made-easy'); ?> <a href="https://wordpress.org/plugins/wp-consent-api/" target="_blank" rel="noopener noreferrer"><?php esc_html_e('WP Consent API', 'maintenance-mode-made-easy'); ?></a>, <?php esc_html_e('which is not currently installed.', 'maintenance-mode-made-easy'); ?></p>
                            <p class="mmme-general__help"><?php esc_html_e('WP Consent API integrates with Complianz and other compatible consent management plugins.', 'maintenance-mode-made-easy'); ?></p>
                            <p class="mmme-general__help"><strong><?php esc_html_e('Warning: Enabling this option allows analytics tracking without visitor consent and may violate applicable privacy laws. Proceed at your own risk.', 'maintenance-mode-made-easy'); ?></strong></p>
                          </div>
                          <label class="mmme-toggle" for="gdpr_bypass">
                            <input type="checkbox" name="maintenance_mode_settings_polyplugins[gdpr_bypass]" id="gdpr_bypass" <?php checked(1, Utils::get_option('gdpr_bypass'), true); ?> />
                            <span class="mmme-toggle__switch" aria-hidden="true"></span>
                            <span class="screen-reader-text"><?php esc_html_e('Bypass Consent', 'maintenance-mode-made-easy'); ?></span>
                          </label>
                        </div>
                      </article>
                    <?php } ?>
                  </div>
                </section>
                <section id="mmme-panel-social" class="mmme-panel" role="tabpanel" aria-labelledby="mmme-active-title" hidden>
                  <div class="mmme-general__settings">
                    <article class="mmme-general__card">
                      <h3 class="mmme-general__card-title"><?php esc_html_e('Facebook URL', 'maintenance-mode-made-easy'); ?></h3>
                      <input type="url" name="maintenance_mode_settings_polyplugins[socials][facebook]" placeholder="https://facebook.com/your-page" value="<?php echo esc_url($this->get_nested_option('socials', 'facebook')); ?>" />
                    </article>
                    <article class="mmme-general__card">
                      <h3 class="mmme-general__card-title"><?php esc_html_e('Instagram URL', 'maintenance-mode-made-easy'); ?></h3>
                      <input type="url" name="maintenance_mode_settings_polyplugins[socials][instagram]" placeholder="https://instagram.com/your-profile" value="<?php echo esc_url($this->get_nested_option('socials', 'instagram')); ?>" />
                    </article>
                    <article class="mmme-general__card">
                      <h3 class="mmme-general__card-title"><?php esc_html_e('X URL', 'maintenance-mode-made-easy'); ?></h3>
                      <input type="url" name="maintenance_mode_settings_polyplugins[socials][x]" placeholder="https://x.com/your-profile" value="<?php echo esc_url($this->get_nested_option('socials', 'x')); ?>" />
                    </article>
                    <article class="mmme-general__card">
                      <h3 class="mmme-general__card-title"><?php esc_html_e('LinkedIn URL', 'maintenance-mode-made-easy'); ?></h3>
                      <input type="url" name="maintenance_mode_settings_polyplugins[socials][linkedin]" placeholder="https://linkedin.com/in/your-profile" value="<?php echo esc_url($this->get_nested_option('socials', 'linkedin')); ?>" />
                    </article>
                    <article class="mmme-general__card">
                      <h3 class="mmme-general__card-title"><?php esc_html_e('YouTube URL', 'maintenance-mode-made-easy'); ?></h3>
                      <input type="url" name="maintenance_mode_settings_polyplugins[socials][youtube]" placeholder="https://youtube.com/@your-channel" value="<?php echo esc_url($this->get_nested_option('socials', 'youtube')); ?>" />
                    </article>
                    <article class="mmme-general__card">
                      <h3 class="mmme-general__card-title"><?php esc_html_e('TikTok URL', 'maintenance-mode-made-easy'); ?></h3>
                      <input type="url" name="maintenance_mode_settings_polyplugins[socials][tiktok]" placeholder="https://tiktok.com/@your-profile" value="<?php echo esc_url($this->get_nested_option('socials', 'tiktok')); ?>" />
                    </article>
                  </div>
                </section>
                <section id="mmme-panel-contact" class="mmme-panel" role="tabpanel" aria-labelledby="mmme-active-title" hidden>
                  <div class="mmme-general__settings">
                    <article class="mmme-general__card">
                      <h3 class="mmme-general__card-title"><?php esc_html_e('Email Address', 'maintenance-mode-made-easy'); ?></h3>
                      <input type="email" name="maintenance_mode_settings_polyplugins[contact][email]" placeholder="your@email.com" value="<?php echo esc_attr($this->get_nested_option('contact', 'email')); ?>" />
                    </article>
                    <article class="mmme-general__card">
                      <h3 class="mmme-general__card-title"><?php esc_html_e('Phone URL', 'maintenance-mode-made-easy'); ?></h3>
                      <input type="tel" name="maintenance_mode_settings_polyplugins[contact][phone]" placeholder="1234567890" value="<?php echo esc_attr($this->get_nested_option('contact', 'phone')); ?>" />
                    </article>
                  </div>
                </section>
                <section id="mmme-panel-support" class="mmme-panel" role="tabpanel" aria-labelledby="mmme-active-title" hidden>
                  <?php $this->support_panel_render(); ?>
                </section>
              </div>
              <div class="mmme-settings__savebar">
                <a class="mmme-preview" href="<?php echo esc_url($preview_url); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Preview', 'maintenance-mode-made-easy'); ?></a>
                <button type="submit" class="mmme-save"><?php esc_html_e('Save Changes', 'maintenance-mode-made-easy'); ?></button>
              </div>
            </div>
          </div>
          <div class="mmme-cta-stack">
            <?php $this->cta_card_render(); ?>
            <?php $this->plugin_slider_render(); ?>
          </div>
        </div>
      </form>
    </div>
  <?php
  }

  /**
   * Render the support tab.
   *
   * @return void
   */
  private function support_panel_render() {
    $plugin_version    = $this->version;
    $wordpress_version = get_bloginfo('version');
    $php_version       = PHP_VERSION;
    $copy_text         = 'Maintenance Mode Made Easy version: ' . $plugin_version . "\n" . 'WordPress version: ' . $wordpress_version . "\n" . 'PHP version: ' . $php_version;
    $forum_url         = 'https://wordpress.org/support/plugin/maintenance-mode-made-easy/';
    $new_topic_url     = 'https://wordpress.org/support/plugin/maintenance-mode-made-easy/#new-post';
    $review_url        = 'https://wordpress.org/support/plugin/maintenance-mode-made-easy/reviews/#new-post';
    ?>
    <div class="mmme-support">
      <h2 class="mmme-support__title"><?php esc_html_e('How can we help?', 'maintenance-mode-made-easy'); ?></h2>
      <p class="mmme-support__intro"><?php esc_html_e('Get help with Maintenance Mode Made Easy, report issues, or share your feedback.', 'maintenance-mode-made-easy'); ?></p>
      <div class="mmme-support__cards">
        <article class="mmme-support__card">
          <h3 class="mmme-support__card-title"><span class="dashicons dashicons-sos" aria-hidden="true"></span><?php esc_html_e('Get Support', 'maintenance-mode-made-easy'); ?></h3>
          <p class="mmme-support__card-text"><?php esc_html_e('Visit the WordPress support forum to ask questions or get help.', 'maintenance-mode-made-easy'); ?></p>
          <a class="mmme-support__button" href="<?php echo esc_url($forum_url); ?>" target="_blank" rel="noopener noreferrer">
            <?php esc_html_e('Visit Support Forum', 'maintenance-mode-made-easy'); ?>
          </a>
        </article>
        <article class="mmme-support__card">
          <h3 class="mmme-support__card-title"><span class="dashicons dashicons-warning" aria-hidden="true"></span><?php esc_html_e('Report a Bug', 'maintenance-mode-made-easy'); ?></h3>
          <p class="mmme-support__card-text"><?php esc_html_e('Found something that isn\'t working as expected? Let us know.', 'maintenance-mode-made-easy'); ?></p>
          <a class="mmme-support__button" href="<?php echo esc_url($new_topic_url); ?>" target="_blank" rel="noopener noreferrer">
            <?php esc_html_e('Report an Issue', 'maintenance-mode-made-easy'); ?>
          </a>
        </article>
        <article class="mmme-support__card">
          <h3 class="mmme-support__card-title"><span class="dashicons dashicons-lightbulb" aria-hidden="true"></span><?php esc_html_e('Request a Feature', 'maintenance-mode-made-easy'); ?></h3>
          <p class="mmme-support__card-text"><?php esc_html_e('Have an idea to make Maintenance Mode Made Easy better?', 'maintenance-mode-made-easy'); ?></p>
          <a class="mmme-support__button" href="<?php echo esc_url($new_topic_url); ?>" target="_blank" rel="noopener noreferrer">
            <?php esc_html_e('Share an Idea', 'maintenance-mode-made-easy'); ?>
          </a>
        </article>
      </div>
      <div class="mmme-support__lower">
        <article class="mmme-support__card">
          <h3 class="mmme-support__card-title"><span class="dashicons dashicons-editor-ul" aria-hidden="true"></span><?php esc_html_e('System Information', 'maintenance-mode-made-easy'); ?></h3>
          <dl class="mmme-support__info">
            <div class="mmme-support__row">
              <dt><?php esc_html_e('Maintenance Mode Made Easy version', 'maintenance-mode-made-easy'); ?></dt>
              <dd><?php echo esc_html($plugin_version); ?></dd>
            </div>
            <div class="mmme-support__row">
              <dt><?php esc_html_e('WordPress version', 'maintenance-mode-made-easy'); ?></dt>
              <dd><?php echo esc_html($wordpress_version); ?></dd>
            </div>
            <div class="mmme-support__row">
              <dt><?php esc_html_e('PHP version', 'maintenance-mode-made-easy'); ?></dt>
              <dd><?php echo esc_html($php_version); ?></dd>
            </div>
          </dl>
          <button type="button" class="mmme-support__button mmme-support__button--ghost mmme-support__copy" data-copy="<?php echo esc_attr($copy_text); ?>" data-copied="<?php esc_attr_e('Copied', 'maintenance-mode-made-easy'); ?>">
            <span class="mmme-support__copy-label"><?php esc_html_e('Copy System Info', 'maintenance-mode-made-easy'); ?></span>
          </button>
        </article>
        <article class="mmme-support__card mmme-support__card--review">
          <h3 class="mmme-support__card-title"><span class="dashicons dashicons-heart" aria-hidden="true"></span><?php esc_html_e('Enjoying Maintenance Mode Made Easy?', 'maintenance-mode-made-easy'); ?></h3>
          <div class="mmme-support__stars" role="group" aria-label="<?php esc_attr_e('Rate Maintenance Mode Made Easy', 'maintenance-mode-made-easy'); ?>">
            <button type="button" class="mmme-support__star dashicons dashicons-star-empty" data-rating="1" aria-haspopup="dialog">
              <span class="screen-reader-text"><?php esc_html_e('1 star', 'maintenance-mode-made-easy'); ?></span>
            </button>
            <button type="button" class="mmme-support__star dashicons dashicons-star-empty" data-rating="2" aria-haspopup="dialog">
              <span class="screen-reader-text"><?php esc_html_e('2 stars', 'maintenance-mode-made-easy'); ?></span>
            </button>
            <button type="button" class="mmme-support__star dashicons dashicons-star-empty" data-rating="3" aria-haspopup="dialog">
              <span class="screen-reader-text"><?php esc_html_e('3 stars', 'maintenance-mode-made-easy'); ?></span>
            </button>
            <a class="mmme-support__star dashicons dashicons-star-empty" data-rating="4" href="<?php echo esc_url($review_url); ?>" target="_blank" rel="noopener noreferrer">
              <span class="screen-reader-text"><?php esc_html_e('4 stars', 'maintenance-mode-made-easy'); ?></span>
            </a>
            <a class="mmme-support__star dashicons dashicons-star-empty" data-rating="5" href="<?php echo esc_url($review_url); ?>" target="_blank" rel="noopener noreferrer">
              <span class="screen-reader-text"><?php esc_html_e('5 stars', 'maintenance-mode-made-easy'); ?></span>
            </a>
          </div>
          <a class="mmme-support__button" href="<?php echo esc_url($review_url); ?>" target="_blank" rel="noopener noreferrer">
            <?php esc_html_e('Leave a Review', 'maintenance-mode-made-easy'); ?>
          </a>
        </article>
      </div>
      <dialog class="mmme-review-prompt" aria-labelledby="mmme-review-prompt-title" aria-describedby="mmme-review-prompt-text">
        <h2 class="mmme-review-prompt__title" id="mmme-review-prompt-title"><?php esc_html_e('We strive to provide top-notch plugins', 'maintenance-mode-made-easy'); ?></h2>
        <p class="mmme-review-prompt__text" id="mmme-review-prompt-text"><?php esc_html_e("We'd love to try to make your experience better. Would you be willing to reach out directly to us for help?", 'maintenance-mode-made-easy'); ?></p>
        <div class="mmme-review-prompt__actions">
          <a class="mmme-support__button mmme-review-prompt__close" href="<?php echo esc_url($review_url); ?>" target="_blank" rel="noopener noreferrer">
            <?php esc_html_e('Not Now', 'maintenance-mode-made-easy'); ?>
          </a>
          <a class="mmme-support__button mmme-review-prompt__reach" href="<?php echo esc_url('https://www.polyplugins.com/contact/'); ?>" target="_blank" rel="noopener noreferrer">
            <?php esc_html_e('Reach Out', 'maintenance-mode-made-easy'); ?>
          </a>
        </div>
      </dialog>
    </div>
    <?php
  }

  /**
   * Render the Poly Plugins card.
   *
   * @return void
   */
  private function cta_card_render() {
    ?>
    <aside class="mmme-cta">
      <div class="mmme-cta__brand">
        <h2 class="mmme-cta__title"><?php esc_html_e('Need WordPress Work?', 'maintenance-mode-made-easy'); ?></h2>
        <p class="mmme-cta__desc"><?php esc_html_e('Poly Plugins builds WordPress and WooCommerce plugins and can help with custom development, setup, and support.', 'maintenance-mode-made-easy'); ?></p>
      </div>
      <div class="mmme-cta__body">
        <ul class="mmme-cta__benefits">
          <li><span class="dashicons dashicons-yes" aria-hidden="true"></span><?php esc_html_e('Custom WordPress and WooCommerce development', 'maintenance-mode-made-easy'); ?></li>
          <li><span class="dashicons dashicons-yes" aria-hidden="true"></span><?php esc_html_e('Plugin setup and troubleshooting', 'maintenance-mode-made-easy'); ?></li>
          <li><span class="dashicons dashicons-yes" aria-hidden="true"></span><?php esc_html_e('Support from a USA based team', 'maintenance-mode-made-easy'); ?></li>
        </ul>
        <a class="mmme-cta__button" href="<?php echo esc_url('https://www.polyplugins.com/contact/'); ?>" target="_blank" rel="noopener noreferrer">
          <?php esc_html_e('Contact Poly Plugins', 'maintenance-mode-made-easy'); ?>
          <span class="dashicons dashicons-arrow-right-alt" aria-hidden="true"></span>
        </a>
        <hr class="mmme-cta__rule" />
        <p class="mmme-cta__location"><?php esc_html_e('Based in Chattanooga, Tennessee', 'maintenance-mode-made-easy'); ?></p>
      </div>
    </aside>
    <?php
  }

  /**
   * Render the recommended plugins slider.
   *
   * @return void
   */
  private function plugin_slider_render() {
    ?>
    <aside class="mmme-plugins" aria-roledescription="carousel" aria-label="<?php esc_attr_e('Other plugins', 'maintenance-mode-made-easy'); ?>">
      <div class="mmme-cta__brand mmme-plugins__header">
        <h2 class="mmme-cta__title"><?php esc_html_e('Explore Our Other Plugins', 'maintenance-mode-made-easy'); ?></h2>
      </div>
      <div class="mmme-plugins__viewport">
        <div class="mmme-plugins__track">
          <div class="mmme-plugins__slide">
            <img class="mmme-plugins__icon" src="<?php echo esc_url(plugins_url('/assets/img/plugins/product-redirection-for-woocommerce.png', $this->plugin)); ?>" alt="" width="72" height="72" />
            <h3 class="mmme-plugins__name"><?php esc_html_e('Product Redirection for WooCommerce', 'maintenance-mode-made-easy'); ?></h3>
            <p class="mmme-plugins__summary"><?php esc_html_e('Instead of deleting products which is bad for SEO, redirect them to their parent category or a custom url.', 'maintenance-mode-made-easy'); ?></p>
            <ul class="mmme-cta__benefits">
              <li><span class="dashicons dashicons-yes" aria-hidden="true"></span><?php esc_html_e('Redirect deleted products for SEO', 'maintenance-mode-made-easy'); ?></li>
              <li><span class="dashicons dashicons-yes" aria-hidden="true"></span><?php esc_html_e('Handle out of stock product pages', 'maintenance-mode-made-easy'); ?></li>
              <li><span class="dashicons dashicons-yes" aria-hidden="true"></span><?php esc_html_e('Show related product recommendations', 'maintenance-mode-made-easy'); ?></li>
            </ul>
            <a class="mmme-cta__button" href="https://wordpress.org/plugins/product-redirection-for-woocommerce/" target="_blank" rel="noopener noreferrer">
              <?php esc_html_e('Check Out Plugin', 'maintenance-mode-made-easy'); ?>
              <span class="dashicons dashicons-arrow-right-alt" aria-hidden="true"></span>
            </a>
          </div>
          <div class="mmme-plugins__slide">
            <img class="mmme-plugins__icon" src="<?php echo esc_url(plugins_url('/assets/img/plugins/snappy-search.png', $this->plugin)); ?>" alt="" width="72" height="72" />
            <h3 class="mmme-plugins__name"><?php esc_html_e('Snappy Search', 'maintenance-mode-made-easy'); ?></h3>
            <p class="mmme-plugins__summary"><?php esc_html_e('A fast, lightweight search plugin powered by TNTSearch, indexing posts for near instant, accurate results.', 'maintenance-mode-made-easy'); ?></p>
            <ul class="mmme-cta__benefits">
              <li><span class="dashicons dashicons-yes" aria-hidden="true"></span><?php esc_html_e('Near instant AJAX search results', 'maintenance-mode-made-easy'); ?></li>
              <li><span class="dashicons dashicons-yes" aria-hidden="true"></span><?php esc_html_e('Indexes posts for accurate matching', 'maintenance-mode-made-easy'); ?></li>
              <li><span class="dashicons dashicons-yes" aria-hidden="true"></span><?php esc_html_e('Lightweight and easy to add', 'maintenance-mode-made-easy'); ?></li>
            </ul>
            <a class="mmme-cta__button" href="https://wordpress.org/plugins/speedy-search/" target="_blank" rel="noopener noreferrer">
              <?php esc_html_e('Check Out Plugin', 'maintenance-mode-made-easy'); ?>
              <span class="dashicons dashicons-arrow-right-alt" aria-hidden="true"></span>
            </a>
          </div>
          <div class="mmme-plugins__slide">
            <img class="mmme-plugins__icon" src="<?php echo esc_url(plugins_url('/assets/img/plugins/sync-mautic.png', $this->plugin)); ?>" alt="" width="72" height="72" />
            <h3 class="mmme-plugins__name"><?php esc_html_e('Sync Mautic', 'maintenance-mode-made-easy'); ?></h3>
            <p class="mmme-plugins__summary"><?php esc_html_e('Bridge Mautic with WordPress, WooCommerce, and OptinMonster, automatically tagging contacts with their purchases, categories, and brands.', 'maintenance-mode-made-easy'); ?></p>
            <ul class="mmme-cta__benefits">
              <li><span class="dashicons dashicons-yes" aria-hidden="true"></span><?php esc_html_e('Tag contacts from WooCommerce orders', 'maintenance-mode-made-easy'); ?></li>
              <li><span class="dashicons dashicons-yes" aria-hidden="true"></span><?php esc_html_e('Works with WordPress and WooCommerce', 'maintenance-mode-made-easy'); ?></li>
              <li><span class="dashicons dashicons-yes" aria-hidden="true"></span><?php esc_html_e('Collect leads with OptinMonster or a shortcode', 'maintenance-mode-made-easy'); ?></li>
            </ul>
            <a class="mmme-cta__button" href="https://wordpress.org/plugins/sync-mautic/" target="_blank" rel="noopener noreferrer">
              <?php esc_html_e('Check Out Plugin', 'maintenance-mode-made-easy'); ?>
              <span class="dashicons dashicons-arrow-right-alt" aria-hidden="true"></span>
            </a>
          </div>
        </div>
      </div>
      <div class="mmme-plugins__dots">
        <button type="button" class="mmme-plugins__dot is-active" aria-label="<?php esc_attr_e('Show Product Redirection for WooCommerce', 'maintenance-mode-made-easy'); ?>" aria-selected="true"></button>
        <button type="button" class="mmme-plugins__dot" aria-label="<?php esc_attr_e('Show Snappy Search', 'maintenance-mode-made-easy'); ?>" aria-selected="false"></button>
        <button type="button" class="mmme-plugins__dot" aria-label="<?php esc_attr_e('Show Sync Mautic', 'maintenance-mode-made-easy'); ?>" aria-selected="false"></button>
      </div>
      <div class="mmme-plugins__foot">
        <hr class="mmme-cta__rule" />
        <p class="mmme-cta__location"><?php esc_html_e('Free & Open Source · WordPress.org', 'maintenance-mode-made-easy'); ?></p>
      </div>
    </aside>
    <?php
  }

  /**
   * Sanitize Options
   *
   * @param  array $input Array of option inputs
   * @return array $sanitary_values Array of sanitized options
   */
  public function sanitize($input) {
		$sanitary_values = array();

    if (isset($input['enabled']) && $input['enabled']) {
      $sanitary_values['enabled'] = $input['enabled'] === 'on' ? true : false;
    } else {
      $sanitary_values['enabled'] = false;
    }

    if (isset($input['temporary_header']) && $input['temporary_header']) {
      $sanitary_values['temporary_header'] = $input['temporary_header'] === 'on' ? true : false;
    } else {
      $sanitary_values['temporary_header'] = false;
    }

    if (isset($input['block_rest_api']) && $input['block_rest_api']) {
      $sanitary_values['block_rest_api'] = $input['block_rest_api'] === 'on' ? true : false;
    } else {
      $sanitary_values['block_rest_api'] = false;
    }

    if (isset($input['block_xmlrpc']) && $input['block_xmlrpc']) {
      $sanitary_values['block_xmlrpc'] = $input['block_xmlrpc'] === 'on' ? true : false;
    } else {
      $sanitary_values['block_xmlrpc'] = false;
    }

    if (Utils::is_yoast_active()) {
      if (isset($input['block_yoast_sitemaps']) && $input['block_yoast_sitemaps']) {
        $sanitary_values['block_yoast_sitemaps'] = $input['block_yoast_sitemaps'] === 'on' ? true : false;
      } else {
        $sanitary_values['block_yoast_sitemaps'] = false;
      }
    } elseif (Utils::get_option('block_yoast_sitemaps')) {
      // Keep the saved value if Yoast is inactive and the toggle is hidden.
      $sanitary_values['block_yoast_sitemaps'] = true;
    } else {
      $sanitary_values['block_yoast_sitemaps'] = false;
    }

    if (isset($input['retry_header']) && is_numeric($input['retry_header'])) {
			$sanitary_values['retry_header'] = sanitize_text_field($input['retry_header']);
		}

    if (isset($input['template']) && $input['template']) {
			$template = sanitize_text_field($input['template']);
			$sanitary_values['template'] = in_array($template, Utils::get_allowed_templates(), true) ? $template : 'default';
		} else {
			$sanitary_values['template'] = 'default';
		}

    if (isset($input['heading']) && $input['heading']) {
			$sanitary_values['heading'] = sanitize_text_field($input['heading']);
		}

    if (isset($input['content']) && $input['content']) {
			$sanitary_values['content'] = wp_kses_post($input['content']);
		}

    if (isset($input['color']) && $input['color']) {
			$color = sanitize_hex_color($input['color']);
			if ($color) {
				$sanitary_values['color'] = $color;
			}
		}

    if (isset($input['background_color']) && $input['background_color']) {
			$background_color = sanitize_hex_color($input['background_color']);
			if ($background_color) {
				$sanitary_values['background_color'] = $background_color;
			}
		}

    if (isset($input['background_color_opacity']) && is_numeric($input['background_color_opacity'])) {
			$opacity = (int) $input['background_color_opacity'];
			if ($opacity < 0) {
				$opacity = 0;
			}
			if ($opacity > 100) {
				$opacity = 100;
			}
			$sanitary_values['background_color_opacity'] = (string) $opacity;
		}

    if (isset($input['background_image']) && $input['background_image']) {
			$sanitary_values['background_image'] = sanitize_url($input['background_image']);
		}

    if (isset($input['socials']['facebook'])) {
      $sanitary_values['socials']['facebook'] = sanitize_url($input['socials']['facebook']);
    }

    if (isset($input['socials']['instagram'])) {
      $sanitary_values['socials']['instagram'] = sanitize_url($input['socials']['instagram']);
    }

    if (isset($input['socials']['x'])) {
      $sanitary_values['socials']['x'] = sanitize_url($input['socials']['x']);
    }

    if (isset($input['socials']['linkedin'])) {
      $sanitary_values['socials']['linkedin'] = sanitize_url($input['socials']['linkedin']);
    }

    if (isset($input['socials']['youtube'])) {
      $sanitary_values['socials']['youtube'] = sanitize_url($input['socials']['youtube']);
    }

    if (isset($input['socials']['tiktok'])) {
      $sanitary_values['socials']['tiktok'] = sanitize_url($input['socials']['tiktok']);
    }

    if (isset($input['analytics']) && $input['analytics']) {
			$sanitary_values['analytics'] = sanitize_text_field($input['analytics']);
		} else {
			$sanitary_values['analytics'] = 'disabled';
		}

    if (isset($input['ga_tracking_id']) && $input['ga_tracking_id']) {
			$sanitary_values['ga_tracking_id'] = sanitize_text_field($input['ga_tracking_id']);
		} elseif (Utils::get_option('ga_tracking_id')) {
      // Disabled analytics fields are omitted from POST, so keep the stored value.
      $sanitary_values['ga_tracking_id'] = Utils::get_option('ga_tracking_id');
    }

    if (isset($input['matomo_url']) && $input['matomo_url']) {
			$sanitary_values['matomo_url'] = sanitize_url($input['matomo_url']);
		} elseif (Utils::get_option('matomo_url')) {
      $sanitary_values['matomo_url'] = Utils::get_option('matomo_url');
    }

    if (isset($input['gdpr_bypass']) && $input['gdpr_bypass']) {
      $sanitary_values['gdpr_bypass'] = $input['gdpr_bypass'] === 'on' ? true : false;
    } else {
      $sanitary_values['gdpr_bypass'] = false;
		}

    if (isset($input['contact']['email'])) {
      $sanitary_values['contact']['email'] = sanitize_email($input['contact']['email']);
    } 

    if (isset($input['contact']['phone'])) {
      $sanitary_values['contact']['phone'] = sanitize_text_field($input['contact']['phone']);
    }

    if (isset($input['bypass_roles']) && is_array($input['bypass_roles'])) {
      $roles = array_map('sanitize_text_field', $input['bypass_roles']);
      if (!in_array('administrator', $roles)) {
        $roles[] = 'administrator';
      }
      $sanitary_values['bypass_roles'] = $roles;
    } else {
      $sanitary_values['bypass_roles'] = array('administrator');
    }

    $sanitary_values['bypass_ips'] = array();

    if (isset($input['bypass_ips'])) {
      $bypass_ips = $input['bypass_ips'];

      if (!is_array($bypass_ips)) {
        $bypass_ips = preg_split('/\r\n|\r|\n/', $bypass_ips);
      }

      foreach ($bypass_ips as $bypass_ip) {
        $bypass_ip = sanitize_text_field($bypass_ip);

        if ($bypass_ip && filter_var($bypass_ip, FILTER_VALIDATE_IP) && !in_array($bypass_ip, $sanitary_values['bypass_ips'], true)) {
          $sanitary_values['bypass_ips'][] = $bypass_ip;
        }
      }
    }

    $sanitary_values['bypass_pages'] = array();

    if (isset($input['bypass_pages'])) {
      $page_slugs = $input['bypass_pages'];

      if (!is_array($page_slugs)) {
        $page_slugs = preg_split('/\r\n|\r|\n/', $page_slugs);
      }

      foreach ($page_slugs as $page_slug) {
        $page_slug = sanitize_title($page_slug);

        if ($page_slug && !in_array($page_slug, $sanitary_values['bypass_pages'], true)) {
          $sanitary_values['bypass_pages'][] = $page_slug;
        }
      }
    }

    return $sanitary_values;
  }

  /**
   * Dynamically fetch template slugs and names from template directory
   *
   * @return array  $templates The available templates
   */
  private function get_templates() {
    $template_path = plugin_dir_path($this->plugin) . 'templates/';
    $templates     = array();
    
    if (!is_dir($template_path)) {
      return array();
    }

    $items = scandir($template_path);

    foreach ($items as $item) {
      $item_path = $template_path . $item;

      if (is_dir($item_path) && !in_array($item, array('.', '..'))) {
        $templates[$item] = ucwords(str_replace('-', ' ', $item));
      }
    }

    return $templates;
  }

}
