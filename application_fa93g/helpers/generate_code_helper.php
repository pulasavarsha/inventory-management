<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

if ( ! function_exists('generate_code') )
{
	/**
	 * Generate a unique entity code scoped to the current Nepali year/month.
	 *
	 * @param string $what   Entity type (customer, inventory, stock, transaction, vehicle, warehouse).
	 * @param int    $number Starting sequence number.
	 * @return string Generated unique code.
	 * @throws InvalidArgumentException When an unsupported entity type is supplied.
	 * @throws RuntimeException         When no unique code is found within the attempt limit.
	 */
	function generate_code($what, $number = 1)
	{
		$map = array(
			'customer'    => array('prefix' => 'CT', 'table' => 'customers'),
			'inventory'   => array('prefix' => 'IV', 'table' => 'inventory'),
			'stock'       => array('prefix' => 'ST', 'table' => 'stock'),
			'transaction' => array('prefix' => 'IN', 'table' => 'invoices'),
			'vehicle'     => array('prefix' => 'VH', 'table' => 'vehicles'),
			'warehouse'   => array('prefix' => 'WH', 'table' => 'warehouse'),
		);

		if ( ! array_key_exists($what, $map))
		{
			throw new InvalidArgumentException('Unsupported entity type for code generation: ' . $what);
		}

		$CI =& get_instance();
		$CI->load->library('dateconverter');
		$CI->load->model('sharedDB_model');

		$prefix = $map[$what]['prefix'];
		$table = $map[$what]['table'];
		$nepDate = $CI->dateconverter->eng_to_nep(date('Y'), date('m'), date('j'));
		$baseCode = $prefix . '-' . substr($nepDate['year'], 1, 3) . '/' . sprintf('%02s', $nepDate['month']) . '/';

		$current = (is_numeric($number) && intval($number) > 0) ? intval($number) : 1;
		$maxAttempts = 10000;

		for ($attempt = 0; $attempt < $maxAttempts; $attempt++)
		{
			$candidate = $baseCode . $current;
			$existing = $CI->sharedDB_model->get($table, array('id'), array('code' => $candidate));

			if (count($existing) === 0)
			{
				return $candidate;
			}

			$current++;
		}

		throw new RuntimeException('Unable to generate unique code for ' . $what . ' after ' . $maxAttempts . ' attempts.');
	}
}
