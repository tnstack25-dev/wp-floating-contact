<?php

/**
 * Settings storage and validation.
 *
 * @package TN_Floating_Contact
 */

defined('ABSPATH') || exit;

final class TNFC_Settings
{
	const OPTION        = 'tn_floating_contact';
	const MAX_OFFSET    = 9999;

	/**
	 * Return default option values.
	 *
	 * @return array<string, mixed>
	 */
	public static function defaults()
	{
		return array(
			'enabled'     => 0,
			'collapsible' => 1,
			'position'    => 'right',
			'bottom_offset' => '',
			'side_offset' => '',
			'custom_buttons' => array(),
			'hotlines'    => array(),
			'button_enabled' => array(),
			'button_order' => array(),
			'zalo_url'    => '',
			'whatsapp'    => '',
			'whatsapp_url' => '',
			'kakaotalk'   => '',
			'kakaotalk_url' => '',
			'line'        => '',
			'line_url'    => '',
			'telegram'    => '',
			'telegram_url' => '',
			'instagram'   => '',
			'instagram_url' => '',
			'wechat'      => '',
			'wechat_url'  => '',
			'facebook'    => '',
			'facebook_url' => '',
			'messenger'   => '',
			'messenger_url' => '',
		);
	}

	/**
	 * Return saved settings with defaults for missing fields.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_all()
	{
		$settings = get_option(self::OPTION, array());

		return wp_parse_args(is_array($settings) ? $settings : array(), self::defaults());
	}

	/**
	 * Sanitize settings submitted through the WordPress Settings API.
	 *
	 * @param mixed $input Raw option value.
	 * @return array<string, mixed>
	 */
	public static function sanitize($input)
	{
		$input = is_array($input) ? $input : array();
		$position = isset($input['position']) && is_string($input['position'])
			? sanitize_key($input['position'])
			: 'right';
		$hotlines = isset($input['hotlines']) && is_array($input['hotlines'])
			? $input['hotlines']
			: (isset($input['hotline']) ? array($input['hotline']) : array());
		$hotlines = array_filter(array_map(array(__CLASS__, 'sanitize_hotline'), $hotlines), 'strlen');
		$service_keys = array_merge(self::social_keys(), array('zalo'));
		$button_keys = array_combine($service_keys, $service_keys);
		$custom_buttons = self::custom_buttons($input);
		foreach (array_keys($custom_buttons) as $key) {
			$button_keys[$key] = $key;
		}
		foreach (array_keys($hotlines) as $index => $original_index) {
			$button_keys['hotline_' . $original_index] = 'hotline_' . $index;
		}

		$settings = array(
			'enabled'        => empty($input['enabled']) ? 0 : 1,
			'collapsible'    => empty($input['collapsible']) ? 0 : 1,
			'position'       => 'left' === $position ? 'left' : 'right',
			'bottom_offset'  => self::sanitize_offset($input['bottom_offset'] ?? ''),
			'side_offset'    => self::sanitize_offset($input['side_offset'] ?? ''),
			'custom_buttons' => $custom_buttons,
			'hotlines'       => array_values($hotlines),
			'zalo_url'       => self::sanitize_url($input['zalo_url'] ?? ''),
			'button_enabled' => array(),
			'button_order'   => array(),
		);
		$enabled_buttons = isset($input['button_enabled']) && is_array($input['button_enabled']) ? $input['button_enabled'] : array();
		foreach ($enabled_buttons as $key => $value) {
			$key = sanitize_key($key);
			if (isset($button_keys[$key])) {
				$settings['button_enabled'][$button_keys[$key]] = empty($value) ? 0 : 1;
			}
		}
		$order = isset($input['button_order']) && is_array($input['button_order']) ? $input['button_order'] : array();
		foreach ($order as $key) {
			$key = sanitize_key($key);
			if (isset($button_keys[$key])) {
				$settings['button_order'][] = $button_keys[$key];
			}
		}
		$settings['button_order'] = array_values(array_unique($settings['button_order']));

		foreach (self::social_keys() as $key) {
			$settings[$key] = self::sanitize_url($input[$key] ?? '');
			$settings[$key . '_url'] = self::sanitize_url($input[$key . '_url'] ?? '');
		}

		return $settings;
	}

	/** Return a pixel offset or an empty value to use the responsive default. */
	public static function sanitize_offset($value)
	{
		if ((! is_string($value) && ! is_int($value)) || ! preg_match('/^[0-9]+$/D', (string) $value)) {
			return '';
		}

		return min(self::MAX_OFFSET, (int) $value);
	}

	/** Return complete custom links indexed by their stable button keys. */
	public static function custom_buttons($settings)
	{
		$buttons = array();
		$input = $settings['custom_buttons'] ?? array();
		foreach (is_array($input) ? $input : array() as $key => $button) {
			if (! preg_match('/^custom_[0-9]{1,9}$/D', (string) $key) || ! is_array($button)) {
				continue;
			}

			$label = sanitize_text_field($button['label'] ?? '');
			$url = self::sanitize_web_url($button['url'] ?? '');
			if ('' === $label || '' === $url) {
				continue;
			}

			$buttons[$key] = array(
				'label' => $label,
				'url'   => $url,
				'icon'  => self::sanitize_web_url($button['icon'] ?? ''),
			);
		}

		return $buttons;
	}

	/** Sanitize a public HTTP(S) link or icon URL. */
	private static function sanitize_web_url($value)
	{
		$url = esc_url_raw(is_string($value) ? $value : '', array('http', 'https'));
		return wp_parse_url($url, PHP_URL_HOST) ? $url : '';
	}

	/** Whether a configured contact button is enabled; legacy buttons remain enabled. */
	public static function button_enabled($key, $settings = null)
	{
		$settings = is_array($settings) ? $settings : self::get_all();
		return ! isset($settings['button_enabled'][$key]) || ! empty($settings['button_enabled'][$key]);
	}

	/**
	 * Sanitize a URL option.
	 *
	 * @param mixed $value Raw URL value.
	 * @return string
	 */
	private static function sanitize_url($value)
	{
		return esc_url_raw(is_string($value) ? $value : '');
	}

	/**
	 * Sanitize a hotline value, rejecting nested arrays or objects.
	 *
	 * @param mixed $value Raw hotline value.
	 * @return string
	 */
	public static function sanitize_hotline($value)
	{
		return is_scalar($value) ? sanitize_text_field((string) $value) : '';
	}

	/**
	 * Return the keys used for social buttons with an optional QR image.
	 *
	 * @return string[]
	 */
	public static function social_keys()
	{
		return array('whatsapp', 'kakaotalk', 'line', 'telegram', 'instagram', 'wechat', 'facebook', 'messenger');
	}

	/**
	 * Return the configured hotline numbers, including the legacy single field.
	 *
	 * @param array<string, mixed>|null $settings Optional settings array.
	 * @return string[]
	 */
	public static function hotlines($settings = null)
	{
		$settings = is_array($settings) ? $settings : self::get_all();

		if (! empty($settings['hotlines']) && is_array($settings['hotlines'])) {
			$hotlines = array_map(array(__CLASS__, 'sanitize_hotline'), $settings['hotlines']);
			return array_values(array_filter($hotlines, 'strlen'));
		}

		return ! empty($settings['hotline'])
			? array(self::sanitize_hotline($settings['hotline']))
			: array();
	}
}
