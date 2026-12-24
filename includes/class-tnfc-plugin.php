<?php

/**
 * Plugin bootstrap.
 *
 * @package TN_Floating_Contact
 */

defined('ABSPATH') || exit;

final class TNFC_Plugin
{
	/** Start the plugin modules. */
	public static function init()
	{
		TNFC_Admin::init();
		TNFC_Frontend::init();
	}
}
