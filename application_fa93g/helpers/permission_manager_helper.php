<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

/**
 * Recursively check whether a value exists in an object or nested array.
 *
 * @param mixed        $val Value to search for.
 * @param object|array $obj Object or array to inspect.
 * @return bool
 */
function in_object($val, $obj)
{
	if ($val === '' || $val === NULL)
	{
		trigger_error('in_object expects parameter 1 must not be empty', E_USER_WARNING);
		return false;
	}

	if ( ! is_object($obj) && ! is_array($obj))
	{
		return false;
	}

	foreach ($obj as $value)
	{
		if (is_object($value) || is_array($value))
		{
			if (in_object($val, $value))
			{
				return true;
			}
		}
		elseif ($value == $val)
		{
			return true;
		}
	}

	return false;
}

if ( ! function_exists('permission_manager') )
{
	/**
	 * Ensure the current user is authenticated and authorized for the active controller.
	 *
	 * @return array Basic authenticated user metadata.
	 */
	function permission_manager()
	{
		$CI =& get_instance();
		$CI->load->library('tank_auth');

		if ( ! $CI->tank_auth->is_logged_in())
		{
			redirect('/auth/login/');
			return array();
		}

		$data['user_id'] = $CI->tank_auth->get_user_id();
		$data['username'] = $CI->tank_auth->get_username();
		$userPermission = $CI->tank_auth->get_user_permission();

		$isKing = is_array($userPermission)
			&& array_key_exists('king', $userPermission)
			&& $userPermission['king'] === 'yes';

		$hasControllerAccess = is_array($userPermission)
			&& array_key_exists($CI->router->class, $userPermission)
			&& $userPermission[$CI->router->class] === 'all';

		if ( ! $isKing && ! $hasControllerAccess)
		{
			show_error("Sorry! You don't have permission to access this page!<br><br>Please hit the back button of your browser to go back!", 403);
		}

		return $data;
	}
}
