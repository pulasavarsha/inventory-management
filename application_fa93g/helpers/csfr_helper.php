<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

if ( ! function_exists('csfr') )
{
	/**
	 * Render a CSRF token input field with escaped attributes.
	 *
	 * @param string $type Input type ('hidden' or 'text').
	 * @return string HTML input wrapped in a hidden container.
	 */
	function csfr($type = 'hidden')
	{
		$CI =& get_instance();
		$allowed_types = array('hidden', 'text');
		$safe_type = in_array($type, $allowed_types, true) ? $type : 'hidden';
		$name = htmlspecialchars($CI->security->get_csrf_token_name(), ENT_QUOTES, 'UTF-8');
		$hash = htmlspecialchars($CI->security->get_csrf_hash(), ENT_QUOTES, 'UTF-8');

		return '<div style="display: none;"><input type="' . $safe_type . '" name="' . $name . '" value="' . $hash . '"></div>';
	}
}
