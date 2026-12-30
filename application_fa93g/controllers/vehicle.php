<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

	class Vehicle extends CI_Controller
	{
		private $data;

		public function __construct()
		{
			parent::__construct();

			$this->load->helper('url');
			$this->load->helper('permission_manager');
			$this->load->library('validation');
			$this->load->model('sharedDB_model');
			$this->data = permission_manager();
		}

		public function add($page = 'add')
		{
			$data = $this->data;
			$page = basename((string)$page);
			if ($page === '' || ! file_exists('application_fa93g/views/vehicle/' . $page . '.php'))
			{
				show_404();
			}

			$data['title'] = 'Add Vehicle';

			$this->load->library('form_validation');
			$this->load->helper('form');

			$this->load->view('templates/header', $data);
			$this->load->view('vehicle/menu', $data);
			$this->load->view('vehicle/' . $page, $data);
			$this->load->view('templates/footer', $data);
		}

		public function validate($data)
		{
			$rules = array(
				'name'           => 'required|alpha_numeric|max_len,100|min_len,2',
				'vehicle_number' => 'required|alpha_numeric|max_len,100|min_len,2',
				'fuel_capacity'  => 'required|numeric|max_len,3|min_len,1',
			);
			$this->validation->validation_rules($rules);
			$validatedData = $this->validation->run($data);
			if ($validatedData === false)
			{
				return $this->validation->get_readable_errors(false);
			}
			return true;
		}

		public function add_data()
		{
			$vehicles = $this->input->post('name');
			$numbers = $this->input->post('vehicle_number');
			$capacities = $this->input->post('fuel_capacity');

			if ( ! is_array($vehicles) || empty($vehicles))
			{
				echo "<div class='alert alert-error fade in'>";
				echo "<button type='button' class='close' data-dismiss='alert'>&times;</button><strong>Oh Snap! </strong>";
				echo 'No vehicle entries were submitted.';
				echo "</div>\n";
				return;
			}

			$data = array();
			foreach ($vehicles as $i => $vehicle)
			{
				$data[] = array(
					'name'           => trim((string)$vehicle),
					'vehicle_number' => isset($numbers[$i]) ? trim((string)$numbers[$i]) : '',
					'fuel_capacity'  => isset($capacities[$i]) ? trim((string)$capacities[$i]) : '',
				);
			}

			foreach ($data as $datum)
			{
				$errors = $this->validate($datum);
				if ($errors !== true)
				{
					foreach ($errors as $error)
					{
						echo "<div class='alert alert-error fade in'>";
						echo "<button type='button' class='close' data-dismiss='alert'>&times;</button><strong>Oh Snap! </strong>";
						echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8');
						echo "</div>\n";
					}
					return;
				}

				$there = $this->sharedDB_model->get('vehicles', array('id'), array(
					'name'           => $datum['name'],
					'vehicle_number' => $datum['vehicle_number'],
				));

				if (count($there) > 0)
				{
					echo "<div class='alert alert-error fade in'>";
					echo "<button type='button' class='close' data-dismiss='alert'>&times;</button><strong>Oh Snap! </strong>";
					echo 'The data you tried to enter already exists in the database.';
					echo "</div>\n";
					return;
				}
			}

			$filterRules = array(
				'name'           => 'trim|sanitize_string',
				'vehicle_number' => 'trim|sanitize_string',
				'fuel_capacity'  => 'trim|sanitize_numbers',
			);

			$sanitizedData = array();
			foreach ($data as $datum)
			{
				$datum = $this->validation->sanitize($datum);
				$sanitizedData[] = $this->validation->filter($datum, $filterRules);
			}

			$this->load->helper('generate_code');
			$dbGood = true;
			foreach ($sanitizedData as $sanitizedDatum)
			{
				$sanitizedDatum['code'] = generate_code($this->router->class);
				if ($this->sharedDB_model->insert('vehicles', $sanitizedDatum) != 1)
				{
					$dbGood = false;
				}
			}

			if ($dbGood)
			{
				echo "<div class='alert alert-success fade in'>";
				echo "<button type='button' class='close' data-dismiss='alert'>&times;</button><strong>Well Done! </strong>";
				echo 'All vehicles successfully inserted into the database!';
				echo "</div>\n";
			}
			else
			{
				echo "<div class='alert alert-error fade in'>";
				echo "<button type='button' class='close' data-dismiss='alert'>&times;</button><strong>Oh Snap! </strong>";
				echo 'One or more vehicle entries could not be saved.';
				echo "</div>\n";
			}
		}

		public function mileage($page = 'mileage')
		{
			$data = $this->data;
			$page = basename((string)$page);
			if ($page === '' || ! file_exists('application_fa93g/views/vehicle/' . $page . '.php'))
			{
				show_404();
			}

			$data['title'] = 'Add Fuel Data';
			$data['vehicles'] = $this->sharedDB_model->get('vehicles', array('id', 'name'), NULL, 'name ASC');

			$this->load->library('form_validation');
			$this->load->helper('form');

			$this->load->view('templates/header', $data);
			$this->load->view('vehicle/menu', $data);
			$this->load->view('vehicle/' . $page, $data);
			$this->load->view('templates/footer', $data);
		}

		public function validate_mileage($data)
		{
			$rules = array(
				'vehicle'          => 'required|numeric|max_len,11|min_len,1',
				'odometer_reading' => 'required|numeric|max_len,8|min_len,1',
				'fuel_amount'      => 'required|numeric|max_len,6|min_len,1',
				'date'             => 'required|max_len,10|min_len,1',
				'do_not_use'       => 'required|max_len,1|min_len,1',
			);
			$this->validation->validation_rules($rules);
			$validatedData = $this->validation->run($data);
			if ($validatedData === false)
			{
				return $this->validation->get_readable_errors(false);
			}
			return true;
		}

		public function add_mileage()
		{
			$this->load->library('dateconverter');

			$odometerReadings = $this->input->post('odometer_reading');
			$dates = $this->input->post('date');
			$vehicles = $this->input->post('vehicle');
			$amounts = $this->input->post('fuel_amount');
			$doNotUseFlags = $this->input->post('do_not_use');

			if ( ! is_array($odometerReadings) || empty($odometerReadings))
			{
				echo "<div class='alert alert-error fade in'>";
				echo "<button type='button' class='close' data-dismiss='alert'>&times;</button><strong>Oh Snap! </strong>";
				echo 'No mileage entries were submitted.';
				echo "</div>\n";
				return;
			}

			$data = array();
			foreach ($odometerReadings as $i => $odometerReading)
			{
				$rawDate = isset($dates[$i]) ? trim((string)$dates[$i]) : '';
				$parts = explode('-', $rawDate);
				if (count($parts) !== 3 || ! ctype_digit($parts[0]) || ! ctype_digit($parts[1]) || ! ctype_digit($parts[2]))
				{
					echo "<div class='alert alert-error fade in'>";
					echo "<button type='button' class='close' data-dismiss='alert'>&times;</button><strong>Oh Snap! </strong>";
					echo 'Invalid date format. Expected YYYY-MM-DD.';
					echo "</div>\n";
					return;
				}

				$engDate = $this->dateconverter->nep_to_eng($parts[0], $parts[1], $parts[2]);
				$timestamp = strtotime($engDate['year'] . '-' . $engDate['month'] . '-' . $engDate['date']);
				if ($timestamp === false)
				{
					echo "<div class='alert alert-error fade in'>";
					echo "<button type='button' class='close' data-dismiss='alert'>&times;</button><strong>Oh Snap! </strong>";
					echo 'Could not convert the supplied date.';
					echo "</div>\n";
					return;
				}

				$data[] = array(
					'odometer_reading' => trim((string)$odometerReading),
					'vehicle'          => isset($vehicles[$i]) ? trim((string)$vehicles[$i]) : '',
					'fuel_amount'      => isset($amounts[$i]) ? trim((string)$amounts[$i]) : '',
					'date'             => $timestamp,
					'do_not_use'       => isset($doNotUseFlags[$i]) ? trim((string)$doNotUseFlags[$i]) : '0',
				);
			}

			foreach ($data as $datum)
			{
				$errors = $this->validate_mileage($datum);
				if ($errors !== true)
				{
					foreach ($errors as $error)
					{
						echo "<div class='alert alert-error fade in'>";
						echo "<button type='button' class='close' data-dismiss='alert'>&times;</button><strong>Oh Snap! </strong>";
						echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8');
						echo "</div>\n";
					}
					return;
				}
			}

			$filterRules = array(
				'vehicle'          => 'trim|sanitize_numbers',
				'odometer_reading' => 'trim',
				'fuel_amount'      => 'trim',
				'date'             => 'trim',
				'do_not_use'       => 'trim|sanitize_numbers',
			);

			$sanitizedData = array();
			foreach ($data as $datum)
			{
				$datum = $this->validation->sanitize($datum);
				$sanitizedData[] = $this->validation->filter($datum, $filterRules);
			}

			$dbGood = true;
			foreach ($sanitizedData as $sanitizedDatum)
			{
				if ($this->sharedDB_model->insert('mileage', $sanitizedDatum) != 1)
				{
					$dbGood = false;
				}
			}

			if ($dbGood)
			{
				echo "<div class='alert alert-success fade in'>";
				echo "<button type='button' class='close' data-dismiss='alert'>&times;</button><strong>Well Done! </strong>";
				echo 'All mileage successfully inserted into the database!';
				echo "</div>\n";
			}
			else
			{
				echo "<div class='alert alert-error fade in'>";
				echo "<button type='button' class='close' data-dismiss='alert'>&times;</button><strong>Oh Snap! </strong>";
				echo 'One or more mileage entries could not be saved.';
				echo "</div>\n";
			}
		}
	}
