<?php

/**
 * Public contact buttons and their assets.
 *
 * @package TN_Floating_Contact
 */

defined('ABSPATH') || exit;

final class TNFC_Frontend
{
	/** Social labels displayed to visitors. */
	private static function social_labels()
	{
		return array(
			'whatsapp'  => __('WhatsApp', 'tns-floating-contact'),
			'kakaotalk' => __('KakaoTalk', 'tns-floating-contact'),
			'line'      => __('LINE', 'tns-floating-contact'),
			'telegram'  => __('Telegram', 'tns-floating-contact'),
			'instagram' => __('Instagram', 'tns-floating-contact'),
			'wechat'    => __('WeChat', 'tns-floating-contact'),
			'facebook'  => __('Facebook', 'tns-floating-contact'),
			'messenger' => __('Messenger', 'tns-floating-contact'),
		);
	}

	/** Register public hooks. */
	public static function init()
	{
		add_action('wp_enqueue_scripts', array(__CLASS__, 'enqueue_assets'));
		// Print the popup markup before WordPress prints footer scripts (priority 20).
		add_action('wp_footer', array(__CLASS__, 'render'), 15);
	}

	/** Enqueue public assets only when at least one contact button is configured. */
	public static function enqueue_assets()
	{
		$settings = TNFC_Settings::get_all();
		if (empty($settings['enabled']) || ! self::has_contacts($settings)) {
			return;
		}

		wp_enqueue_style(
			'tns-floating-contact',
			TNFC_URL . 'assets/css/frontend.css',
			array(),
			(string) filemtime(TNFC_PATH . 'assets/css/frontend.css')
		);
		$offset_css = '';
		foreach (array('bottom' => 'bottom_offset', 'side' => 'side_offset') as $edge => $option) {
			$offset = TNFC_Settings::sanitize_offset($settings[$option]);
			if ('' !== $offset) {
				$offset_css .= sprintf('--tnfc-%s:%dpx;', $edge, $offset);
			}
		}
		if ('' !== $offset_css) {
			wp_add_inline_style('tns-floating-contact', '.tns-fc{' . $offset_css . '}');
		}
		wp_enqueue_script(
			'tns-floating-contact',
			TNFC_URL . 'assets/js/frontend.js',
			array(),
			(string) filemtime(TNFC_PATH . 'assets/js/frontend.js'),
			true
		);
	}

	/**
	 * Check whether there is at least one usable contact button.
	 *
	 * @param array<string, mixed> $settings Plugin settings.
	 * @return bool
	 */
	private static function has_contacts($settings)
	{
		foreach (TNFC_Settings::hotlines($settings) as $index => $phone) {
			if (TNFC_Settings::button_enabled('hotline_' . $index, $settings)) {
				return true;
			}
		}
		if (! empty($settings['zalo_url']) && TNFC_Settings::button_enabled('zalo', $settings)) {
			return true;
		}

		foreach (TNFC_Settings::social_keys() as $key) {
			if (TNFC_Settings::button_enabled($key, $settings) && (! empty($settings[$key]) || ! empty($settings[$key . '_url']))) {
				return true;
			}
		}
		foreach (array_keys(TNFC_Settings::custom_buttons($settings)) as $key) {
			if (TNFC_Settings::button_enabled($key, $settings)) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Return markup for a bundled service icon.
	 *
	 * @param string $key Contact key.
	 * @param string $custom_icon Optional custom icon URL.
	 * @return string
	 */
	private static function icon_markup($key, $custom_icon = '')
	{
		$icons = array(
			'whatsapp'  => 'whatsapp.webp',
			'kakaotalk' => 'kakaotalk.webp',
			'zalo'      => 'zalo.webp',
			'instagram' => 'instagram.png',
			'wechat'    => 'wechat.webp',
			'facebook'  => 'facebook.webp',
			'messenger' => 'messenger.png',
		);

		$icon_url = isset($icons[$key]) ? TNFC_URL . 'assets/images/icons/' . $icons[$key] : $custom_icon;
		if ('' !== $icon_url) {
			return '<img class="tns-fc__icon-image" src="' . esc_url($icon_url) . '" alt="" aria-hidden="true">';
		}

		$character_icons = array(
			'phone'    => '☎',
			'line'     => 'LINE',
			'telegram' => '➤',
			'custom'   => '↗',
		);

		return '<span aria-hidden="true">' . esc_html($character_icons[$key] ?? '•') . '</span>';
	}

	/** Render configured contact buttons and the QR modal. */
	public static function render()
	{
		$settings = TNFC_Settings::get_all();
		if (empty($settings['enabled']) || ! self::has_contacts($settings)) {
			return;
		}

		$items = array();
		foreach (TNFC_Settings::hotlines($settings) as $index => $phone) {
			if (! TNFC_Settings::button_enabled('hotline_' . $index, $settings)) {
				continue;
			}
			/* translators: %d: Hotline position. */
			$hotline_label = sprintf(__('Hotline %d', 'tns-floating-contact'), $index + 1);
			$items[] = array(
				'order_key' => 'hotline_' . $index,
				'key'      => 'phone',
				'label'    => $hotline_label,
				'href'     => 'tel:' . preg_replace('/[^0-9+]/', '', $phone),
				'external' => false,
			);
		}

		if (! empty($settings['zalo_url']) && TNFC_Settings::button_enabled('zalo', $settings)) {
			$items[] = array(
				'order_key' => 'zalo',
				'key'      => 'zalo',
				'label'    => __('Zalo', 'tns-floating-contact'),
				'href'     => $settings['zalo_url'],
				'external' => true,
			);
		}

		foreach (self::social_labels() as $key => $label) {
			if (! TNFC_Settings::button_enabled($key, $settings)) {
				continue;
			}
			if (! empty($settings[$key . '_url'])) {
				$items[] = array(
					'order_key' => $key,
					'key'      => $key,
					'label'    => $label,
					'href'     => $settings[$key . '_url'],
					'external' => true,
				);
			} elseif (! empty($settings[$key])) {
				$items[] = array(
					'order_key' => $key,
					'key'   => $key,
					'label' => $label,
					'image' => $settings[$key],
				);
			}
		}
		foreach (TNFC_Settings::custom_buttons($settings) as $key => $button) {
			if (TNFC_Settings::button_enabled($key, $settings)) {
				$items[] = array(
					'order_key' => $key,
					'key'       => 'custom',
					'label'     => $button['label'],
					'href'      => $button['url'],
					'icon'      => $button['icon'],
					'external'  => true,
				);
			}
		}
		$order = ! empty($settings['button_order']) && is_array($settings['button_order']) ? $settings['button_order'] : array();
		$positions = array_flip($order);
		$sequence = 0;
		foreach ($items as &$item) {
			$item['_position'] = isset($positions[$item['order_key']]) ? $positions[$item['order_key']] : count($positions) + $sequence++;
		}
		unset($item);
		usort($items, static function ($a, $b) {
			return $a['_position'] <=> $b['_position'];
		});

		$container_classes = array('tns-fc', 'tns-fc--' . $settings['position']);
		if (! empty($settings['collapsible'])) {
			$container_classes[] = 'tns-fc--collapsible';
			$container_classes[] = 'tns-fc--collapsed';
		}
?>
		<div class="<?php echo esc_attr(implode(' ', $container_classes)); ?>" aria-label="<?php esc_attr_e('Liên hệ', 'tns-floating-contact'); ?>">
			<?php if (! empty($settings['collapsible'])) : ?>
				<button class="tns-fc__toggle" type="button" data-fc-toggle data-fc-expand="<?php esc_attr_e('Mở các nút liên hệ', 'tns-floating-contact'); ?>" data-fc-collapse="<?php esc_attr_e('Thu gọn các nút liên hệ', 'tns-floating-contact'); ?>" aria-expanded="false" aria-label="<?php esc_attr_e('Mở các nút liên hệ', 'tns-floating-contact'); ?>">
					<i class="tns-fc__wave" aria-hidden="true"></i>
					<i class="tns-fc__wave tns-fc__wave--2" aria-hidden="true"></i>
					<span class="tns-fc__toggle-icon" aria-hidden="true"><i></i><i></i><i></i></span>
				</button>
			<?php endif; ?>

			<?php foreach ($items as $index => $item) : ?>
				<div class="tns-fc__item tns-fc__item--<?php echo esc_attr($item['key']); ?>" style="--fc-delay:<?php echo esc_attr(($index * 0.12) . 's'); ?>">
					<i class="tns-fc__wave" aria-hidden="true"></i>
					<i class="tns-fc__wave tns-fc__wave--2" aria-hidden="true"></i>
					<?php if (isset($item['image'])) : ?>
						<?php
						/* translators: %s: Name of the contact service. */
						$qr_label = sprintf(__('Xem mã QR %s', 'tns-floating-contact'), $item['label']);
						?>
						<button class="tns-fc__button" type="button" data-fc-image="<?php echo esc_url($item['image']); ?>" data-fc-title="<?php echo esc_attr($item['label']); ?>" aria-label="<?php echo esc_attr($qr_label); ?>">
							<?php echo self::icon_markup($item['key']); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static icon markup is escaped in icon_markup(). 
							?>
						</button>
					<?php else : ?>
						<a class="tns-fc__button" href="<?php echo esc_url($item['href']); ?>" aria-label="<?php echo esc_attr($item['label']); ?>" <?php echo ! empty($item['external']) ? 'target="_blank" rel="noopener noreferrer"' : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static rel and target attributes. 
																																																																								?>>
							<?php echo self::icon_markup($item['key'], $item['icon'] ?? ''); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon markup is escaped in icon_markup().
							?>
						</a>
					<?php endif; ?>
					<span class="tns-fc__label"><?php echo esc_html($item['label']); ?></span>
				</div>
			<?php endforeach; ?>
		</div>

		<div class="tns-fc-modal" hidden role="dialog" aria-modal="true" aria-labelledby="tns-fc-modal-title">
			<div class="tns-fc-modal__backdrop" data-fc-close></div>
			<div class="tns-fc-modal__panel">
				<button class="tns-fc-modal__close" type="button" data-fc-close aria-label="<?php esc_attr_e('Đóng', 'tns-floating-contact'); ?>">×</button>
				<h2 id="tns-fc-modal-title"></h2>
				<img class="tns-fc-modal__image" alt="<?php esc_attr_e('Mã QR để quét', 'tns-floating-contact'); ?>">
				<p><?php esc_html_e('Mở ứng dụng tương ứng và quét mã để kết nối với chúng tôi.', 'tns-floating-contact'); ?></p>
			</div>
		</div>
<?php
	}
}
