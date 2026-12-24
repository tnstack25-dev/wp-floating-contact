<?php

/**
 * WordPress admin screen and settings registration.
 *
 * @package TN_Floating_Contact
 */

defined('ABSPATH') || exit;

final class TNFC_Admin
{
	const PAGE_SLUG = 'tns-floating-contact';
	const GROUP     = 'tn_fc_group';

	/** Register admin hooks. */
	public static function init()
	{
		add_action('admin_menu', array(__CLASS__, 'add_menu'));
		add_action('admin_init', array(__CLASS__, 'register_settings'));
		add_action('admin_enqueue_scripts', array(__CLASS__, 'enqueue_assets'));
	}

	/** Add the plugin settings page. */
	public static function add_menu()
	{
		add_menu_page(
			__('Floating Contact', 'tns-floating-contact'),
			__('Floating Contact', 'tns-floating-contact'),
			'manage_options',
			self::PAGE_SLUG,
			array(__CLASS__, 'render_page'),
			'dashicons-format-chat',
			58
		);
	}

	/** Register the option with the WordPress Settings API. */
	public static function register_settings()
	{
		register_setting(
			self::GROUP,
			TNFC_Settings::OPTION,
			array('sanitize_callback' => array('TNFC_Settings', 'sanitize'))
		);
	}

	/** Enqueue settings-page scripts and styles only on this page. */
	public static function enqueue_assets($hook_suffix)
	{
		if ('toplevel_page_' . self::PAGE_SLUG !== $hook_suffix) {
			return;
		}

		wp_enqueue_media();
		wp_enqueue_style(
			'tns-floating-contact-admin',
			TNFC_URL . 'assets/css/admin.css',
			array(),
			(string) filemtime(TNFC_PATH . 'assets/css/admin.css')
		);
		wp_enqueue_script(
			'tns-floating-contact-admin',
			TNFC_URL . 'assets/js/admin.js',
			array('jquery', 'jquery-ui-sortable'),
			(string) filemtime(TNFC_PATH . 'assets/js/admin.js'),
			true
		);
		wp_localize_script(
			'tns-floating-contact-admin',
			'tnfcAdminLabels',
			array(
				/* translators: %d: Hotline position. */
				'hotline' => __('Hotline %d', 'tns-floating-contact'),
				'enable' => __('Bật', 'tns-floating-contact'),
				'selectImage' => __('Chọn ảnh mã QR', 'tns-floating-contact'),
				'useImage' => __('Dùng ảnh này', 'tns-floating-contact'),
				/* translators: %s: Name of the contact service. */
				'imageAlt' => __('QR %s', 'tns-floating-contact'),
				'noImage' => __('Chưa có ảnh QR', 'tns-floating-contact'),
			)
		);
	}

	/** Render the settings screen. */
	public static function render_page()
	{
		if (! current_user_can('manage_options')) {
			return;
		}

		$settings = TNFC_Settings::get_all();
		$hotlines = TNFC_Settings::hotlines($settings);
		if (empty($hotlines)) {
			$hotlines = array('');
		}
		$social_labels = array(
			'whatsapp'  => __('WhatsApp', 'tns-floating-contact'),
			'kakaotalk' => __('KakaoTalk', 'tns-floating-contact'),
			'line'      => __('LINE', 'tns-floating-contact'),
			'telegram'  => __('Telegram', 'tns-floating-contact'),
			'instagram' => __('Instagram', 'tns-floating-contact'),
			'wechat'    => __('WeChat', 'tns-floating-contact'),
			'facebook'  => __('Facebook', 'tns-floating-contact'),
			'messenger' => __('Messenger', 'tns-floating-contact'),
		);
		$order_items = array();
		foreach ($hotlines as $index => $phone) {
			/* translators: %d: Hotline position. */
			$order_items['hotline_' . $index] = sprintf(__('Hotline %d', 'tns-floating-contact'), $index + 1);
		}
		$order_items['zalo'] = __('Zalo', 'tns-floating-contact');
		$order_items += $social_labels;
		$custom_buttons = TNFC_Settings::custom_buttons($settings);
		foreach ($custom_buttons as $key => $button) {
			$order_items[$key] = $button['label'];
		}
		$saved_order = ! empty($settings['button_order']) ? $settings['button_order'] : array_keys($order_items);
		$ordered_items = array();
		foreach ($saved_order as $saved_key) {
			if (isset($order_items[$saved_key])) {
				$ordered_items[$saved_key] = $order_items[$saved_key];
			}
		}
		$order_items = $ordered_items + $order_items;
?>
		<div class="wrap tns-fc-admin">
			<header class="tns-fc-admin__hero">
				<div>
					<span class="tns-fc-admin__eyebrow">TNStack</span>
					<h1><?php esc_html_e('Floating Contact', 'tns-floating-contact'); ?></h1>
					<p><?php esc_html_e('Quản lý các nút hotline, mạng xã hội và mã QR liên hệ.', 'tns-floating-contact'); ?></p>
				</div>
				<span class="tns-fc-admin__hero-icon" aria-hidden="true">✦</span>
			</header>

			<form method="post" action="options.php">
				<?php settings_fields(self::GROUP); ?>

				<section class="tns-fc-admin__card">
					<div class="tns-fc-admin__section-heading">
						<span class="tns-fc-admin__section-icon" aria-hidden="true">⚙</span>
						<div>
							<h2><?php esc_html_e('Cài đặt hiển thị', 'tns-floating-contact'); ?></h2>
							<p><?php esc_html_e('Bật tiện ích, chọn vị trí và nhập thông tin liên hệ chính.', 'tns-floating-contact'); ?></p>
						</div>
					</div>

					<div class="tns-fc-admin__settings-grid">
						<?php self::render_switch('enabled', $settings['enabled'], __('Bật floating contact', 'tns-floating-contact'), __('Hiển thị các nút liên hệ trên website', 'tns-floating-contact')); ?>
						<?php self::render_switch('collapsible', $settings['collapsible'], __('Thu gọn cụm nút', 'tns-floating-contact'), __('Khách bấm nút mở để xem các cách liên hệ', 'tns-floating-contact')); ?>

						<div class="tns-fc-admin__hotlines">
							<div class="tns-fc-admin__hotlines-heading">
								<div>
									<strong><?php esc_html_e('Hotline', 'tns-floating-contact'); ?></strong>
									<small><?php esc_html_e('Thêm một nút riêng cho mỗi số điện thoại.', 'tns-floating-contact'); ?></small>
								</div>
								<button type="button" class="button tns-fc-add-hotline"><?php esc_html_e('+ Thêm hotline', 'tns-floating-contact'); ?></button>
							</div>
							<div class="tns-fc-hotline-list">
								<?php foreach ($hotlines as $phone) : ?>
									<?php self::render_hotline_row($phone); ?>
								<?php endforeach; ?>
							</div>
							<template id="tns-fc-hotline-template">
								<?php self::render_hotline_row(); ?>
							</template>
						</div>

						<label class="tns-fc-admin__field" for="tnfc-zalo-url">
							<span><?php esc_html_e('Liên kết Zalo', 'tns-floating-contact'); ?></span>
							<input type="url" id="tnfc-zalo-url" name="<?php echo esc_attr(TNFC_Settings::OPTION); ?>[zalo_url]" value="<?php echo esc_attr($settings['zalo_url']); ?>" placeholder="https://zalo.me/...">
							<small><?php esc_html_e('Nhập URL trang cá nhân hoặc OA.', 'tns-floating-contact'); ?></small>
						</label>

						<label class="tns-fc-admin__field" for="tnfc-position">
							<span><?php esc_html_e('Vị trí cụm nút', 'tns-floating-contact'); ?></span>
							<select id="tnfc-position" name="<?php echo esc_attr(TNFC_Settings::OPTION); ?>[position]">
								<option value="right" <?php selected($settings['position'], 'right'); ?>><?php esc_html_e('Bên phải màn hình', 'tns-floating-contact'); ?></option>
								<option value="left" <?php selected($settings['position'], 'left'); ?>><?php esc_html_e('Bên trái màn hình', 'tns-floating-contact'); ?></option>
							</select>
							<small><?php esc_html_e('Áp dụng trên cả máy tính và điện thoại.', 'tns-floating-contact'); ?></small>
						</label>
						<label class="tns-fc-admin__field">
							<span><?php esc_html_e('Cách mép dưới (px)', 'tns-floating-contact'); ?></span>
							<input type="number" min="0" max="<?php echo esc_attr(TNFC_Settings::MAX_OFFSET); ?>" step="1" name="<?php echo esc_attr(TNFC_Settings::OPTION); ?>[bottom_offset]" value="<?php echo esc_attr(TNFC_Settings::sanitize_offset($settings['bottom_offset'])); ?>">
							<small><?php esc_html_e('Tăng số để nâng cụm nút lên. Để trống để dùng khoảng cách mặc định.', 'tns-floating-contact'); ?></small>
						</label>
						<label class="tns-fc-admin__field">
							<span><?php esc_html_e('Cách mép trái hoặc phải (px)', 'tns-floating-contact'); ?></span>
							<input type="number" min="0" max="<?php echo esc_attr(TNFC_Settings::MAX_OFFSET); ?>" step="1" name="<?php echo esc_attr(TNFC_Settings::OPTION); ?>[side_offset]" value="<?php echo esc_attr(TNFC_Settings::sanitize_offset($settings['side_offset'])); ?>">
							<small><?php esc_html_e('Tính từ bên đã chọn. Để trống để dùng khoảng cách mặc định.', 'tns-floating-contact'); ?></small>
						</label>
					</div>
				</section>

				<section class="tns-fc-admin__card">
					<div class="tns-fc-admin__section-heading">
						<span class="tns-fc-admin__section-icon" aria-hidden="true">▦</span>
						<div>
							<h2><?php esc_html_e('Mạng xã hội và mã QR', 'tns-floating-contact'); ?></h2>
							<p><?php esc_html_e('Nếu nhập URL, nút sẽ mở liên kết. Nếu để trống URL, nút sẽ mở popup ảnh QR.', 'tns-floating-contact'); ?></p>
						</div>
					</div>

					<div class="tns-fc-admin__qr-grid">
						<?php foreach ($social_labels as $key => $label) : ?>
							<?php self::render_social_card($key, $label, $settings); ?>
						<?php endforeach; ?>
					</div>
				</section>

				<section class="tns-fc-admin__card">
					<div class="tns-fc-admin__section-heading add-contact__section-heading">
						<div>
							<h2><?php esc_html_e('Nút mạng xã hội tùy chỉnh', 'tns-floating-contact'); ?></h2>
							<p><?php esc_html_e('Thêm tên và liên kết của mạng xã hội. Bạn có thể dùng ảnh từ Thư viện Media bằng cách dán URL ảnh biểu tượng.', 'tns-floating-contact'); ?></p>
						</div>
						<button type="button" class="button tnfc-add-custom"><?php esc_html_e('Thêm nút', 'tns-floating-contact'); ?></button>
					</div>
					<div class="tns-fc-admin__qr-grid tnfc-custom-buttons">
						<?php foreach ($custom_buttons as $key => $button) : ?>
							<?php self::render_custom_button($key, $button); ?>
						<?php endforeach; ?>
					</div>
					<template id="tnfc-custom-template">
						<?php self::render_custom_button('custom_TEMPLATE', array('label' => '', 'url' => '', 'icon' => '')); ?>
					</template>
				</section>

				<section class="tns-fc-admin__card">
					<div class="tns-fc-admin__section-heading">
						<span class="tns-fc-admin__section-icon" aria-hidden="true">↕</span>
						<div>
							<h2><?php esc_html_e('Bật/tắt và sắp xếp nút', 'tns-floating-contact'); ?></h2>
							<p><?php esc_html_e('Kéo biểu tượng để đổi thứ tự hiển thị. Nút chưa có thông tin liên hệ sẽ chưa xuất hiện ngoài website.', 'tns-floating-contact'); ?></p>
						</div>
					</div>
					<ul class="tns-fc-admin__button-order" data-order-name="<?php echo esc_attr(TNFC_Settings::OPTION); ?>[button_order][]">
						<?php foreach ($order_items as $key => $label) : ?>
							<li class="tns-fc-admin__order-row" data-button-key="<?php echo esc_attr($key); ?>"><span class="tns-fc-admin__drag" aria-hidden="true">⠿</span><span class="tns-fc-admin__order-label"><?php echo esc_html($label); ?></span><label class="tns-fc-admin__mini-switch"><input type="hidden" name="<?php echo esc_attr(TNFC_Settings::OPTION); ?>[button_enabled][<?php echo esc_attr($key); ?>]" value="0"><input type="checkbox" name="<?php echo esc_attr(TNFC_Settings::OPTION); ?>[button_enabled][<?php echo esc_attr($key); ?>]" value="1" <?php checked(TNFC_Settings::button_enabled($key, $settings)); ?>><span><?php esc_html_e('Bật', 'tns-floating-contact'); ?></span></label></li>
						<?php endforeach; ?>
					</ul>
				</section>

				<div class="tns-fc-admin__save-bar">
					<span><?php esc_html_e('Các thay đổi sẽ áp dụng sau khi lưu.', 'tns-floating-contact'); ?></span>
					<?php submit_button(__('Lưu cài đặt', 'tns-floating-contact'), 'primary large', 'submit', false); ?>
				</div>
			</form>
		</div>
	<?php
	}

	/**
	 * Render a reusable toggle setting.
	 *
	 * @param string $key Setting key.
	 * @param mixed  $value Current value.
	 * @param string $title Toggle title.
	 * @param string $description Toggle description.
	 */
	private static function render_switch($key, $value, $title, $description)
	{
	?>
		<label class="tns-fc-admin__toggle">
			<input type="checkbox" name="<?php echo esc_attr(TNFC_Settings::OPTION); ?>[<?php echo esc_attr($key); ?>]" value="1" <?php checked($value); ?>>
			<span class="tns-fc-admin__switch" aria-hidden="true"></span>
			<span><strong><?php echo esc_html($title); ?></strong><small><?php echo esc_html($description); ?></small></span>
		</label>
	<?php
	}

	/**
	 * Render one hotline field.
	 *
	 * @param string $phone Phone number.
	 */
	private static function render_hotline_row($phone = '')
	{
	?>
		<div class="tns-fc-admin__hotline-row">
			<input type="tel" name="<?php echo esc_attr(TNFC_Settings::OPTION); ?>[hotlines][]" value="<?php echo esc_attr($phone); ?>" placeholder="<?php echo esc_attr__('0987 654 321', 'tns-floating-contact'); ?>" aria-label="<?php esc_attr_e('Số hotline', 'tns-floating-contact'); ?>">
			<button type="button" class="button tns-fc-remove-hotline" aria-label="<?php esc_attr_e('Xóa hotline', 'tns-floating-contact'); ?>"><?php esc_html_e('Xóa', 'tns-floating-contact'); ?></button>
		</div>
	<?php
	}

	/** Render the fields for a custom social link. */
	private static function render_custom_button($key, $button)
	{
		$field_name = TNFC_Settings::OPTION . '[custom_buttons][' . $key . ']';
		?>
		<div class="tns-fc-admin__qr-card tnfc-custom-button" data-custom-key="<?php echo esc_attr($key); ?>">
			<label class="tns-fc-admin__field">
				<span><?php esc_html_e('Tên nút', 'tns-floating-contact'); ?></span>
				<input class="tnfc-custom-label" type="text" name="<?php echo esc_attr($field_name); ?>[label]" value="<?php echo esc_attr($button['label']); ?>" placeholder="<?php esc_attr_e('Nút tùy chỉnh', 'tns-floating-contact'); ?>" required>
			</label>
			<label class="tns-fc-admin__field">
				<span><?php esc_html_e('Liên kết (HTTP hoặc HTTPS)', 'tns-floating-contact'); ?></span>
				<input type="url" name="<?php echo esc_attr($field_name); ?>[url]" value="<?php echo esc_attr($button['url']); ?>" placeholder="https://" pattern="https?://.+" required>
			</label>
			<label class="tns-fc-admin__field">
				<span><?php esc_html_e('URL ảnh biểu tượng (tùy chọn)', 'tns-floating-contact'); ?></span>
				<input type="url" name="<?php echo esc_attr($field_name); ?>[icon]" value="<?php echo esc_attr($button['icon']); ?>" placeholder="https://" pattern="https?://.+">
			</label>
			<button type="button" class="button tnfc-remove-custom"><?php esc_html_e('Xóa nút', 'tns-floating-contact'); ?></button>
		</div>
		<?php
	}

	/**
	 * Render one social contact card.
	 *
	 * @param string               $key      Social option key.
	 * @param string               $label    Social service label.
	 * @param array<string, mixed> $settings Current settings.
	 */
	private static function render_social_card($key, $label, $settings)
	{
		/* translators: %s: Name of the contact service. */
		$qr_alt = sprintf(__('QR %s', 'tns-floating-contact'), $label);
		/* translators: %s: Name of the contact service. */
		$link_label = sprintf(__('URL %s', 'tns-floating-contact'), $label);
		/* translators: %s: Name of the contact service. */
		$image_label = sprintf(__('Ảnh QR %s', 'tns-floating-contact'), $label);
	?>
		<article class="tns-fc-admin__qr-card">
			<div class="tns-fc-admin__qr-preview tns-fc-preview">
				<?php if (! empty($settings[$key])) : ?>
					<img src="<?php echo esc_url($settings[$key]); ?>" alt="<?php echo esc_attr($qr_alt); ?>">
				<?php else : ?>
					<span><?php esc_html_e('Chưa có ảnh QR', 'tns-floating-contact'); ?></span>
				<?php endif; ?>
			</div>
			<div class="tns-fc-admin__qr-details">
				<strong><?php echo esc_html($label); ?></strong>
				<input class="tns-fc-button-url" type="url" name="<?php echo esc_attr(TNFC_Settings::OPTION); ?>[<?php echo esc_attr($key . '_url'); ?>]" value="<?php echo esc_attr($settings[$key . '_url']); ?>" placeholder="<?php echo esc_attr__('URL liên hệ (tùy chọn)', 'tns-floating-contact'); ?>" aria-label="<?php echo esc_attr($link_label); ?>">
				<input class="tns-fc-image-url" type="url" name="<?php echo esc_attr(TNFC_Settings::OPTION); ?>[<?php echo esc_attr($key); ?>]" value="<?php echo esc_attr($settings[$key]); ?>" placeholder="<?php echo esc_attr__('URL ảnh QR', 'tns-floating-contact'); ?>" aria-label="<?php echo esc_attr($image_label); ?>">
				<div class="tns-fc-admin__qr-actions">
					<button type="button" class="button button-primary tns-fc-select-image"><?php esc_html_e('Chọn ảnh', 'tns-floating-contact'); ?></button>
					<button type="button" class="button tns-fc-clear-image"><?php esc_html_e('Xóa ảnh', 'tns-floating-contact'); ?></button>
				</div>
			</div>
		</article>
<?php
	}
}
