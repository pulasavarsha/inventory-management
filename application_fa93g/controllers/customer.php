<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

	class Customer extends CI_Controller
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
			if ($page === '' || ! file_exists('application_fa93g/views/customer/' . $page . '.php'))
			{
				show_404();
			}

			$data['title'] = 'Add Customer';
			$data['customerType'] = $this->sharedDB_model->get('customer_type', array('id', 'name'), NULL, 'name ASC');
			$data['gradeLevels'] = $this->sharedDB_model->get('grade_levels', array('id', 'name'), NULL, 'added_on ASC');

			$this->load->view('templates/header', $data);
			$this->load->view('customer/menu', $data);
			$this->load->view('customer/' . $page, $data);
			$this->load->view('templates/footer', $data);
		}

		public function validate($data)
		{
			$rules = array(
				'name'         => 'required|alpha_numeric|max_len,100|min_len,2',
				'reg_number'   => 'required|alpha_numeric|max_len,20|min_len,1',
				'alternate_id' => 'required|alpha_numeric|max_len,20|min_len,1',
				'type'         => 'required|numeric|max_len,11|min_len,1',
				'grade_level'  => 'required|numeric|max_len,11|min_len,1'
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
			$names = $this->input->post('name');
			$regNumbers = $this->input->post('reg_number');
			$alternateIds = $this->input->post('alternate_id');
			$gradeLevels = $this->input->post('grade_level');
			$types = $this->input->post('type');

			if ( ! is_array($names) || empty($names))
			{
				echo "<div class='alert alert-error fade in'>";
				echo "<button type='button' class='close' data-dismiss='alert'>&times;</button><strong>Oh Snap! </strong>";
				echo 'No customer entries were submitted.';
				echo "</div>\n";
				return;
			}

			$studentTypes = $this->sharedDB_model->get('customer_type', array('id'), array('name' => 'Student'));
			$studentTypeID = ( ! empty($studentTypes)) ? $studentTypes[0]['id'] : NULL;

			$data = array();
			foreach ($names as $i => $name)
			{
				$temp = array(
					'name'         => trim((string)$name),
					'reg_number'   => isset($regNumbers[$i]) ? trim((string)$regNumbers[$i]) : '',
					'alternate_id' => isset($alternateIds[$i]) ? trim((string)$alternateIds[$i]) : '',
					'type'         => isset($types[$i]) ? trim((string)$types[$i]) : '',
					'grade_level'  => isset($gradeLevels[$i]) ? trim((string)$gradeLevels[$i]) : '0',
				);

				if ($studentTypeID === NULL || $temp['type'] != $studentTypeID)
				{
					$temp['grade_level'] = '0';
				}

				$data[] = $temp;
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

				$there = $this->sharedDB_model->get('customers', array('id'), array(
					'name'       => $datum['name'],
					'reg_number' => $datum['reg_number'],
					'type'       => $datum['type'],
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
				'name'         => 'trim|sanitize_string',
				'reg_number'   => 'trim|sanitize_string',
				'alternate_id' => 'trim|sanitize_string',
				'type'         => 'trim|sanitize_numbers',
				'grade_level'  => 'trim|sanitize_numbers',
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
				if ($this->sharedDB_model->insert('customers', $sanitizedDatum) != 1)
				{
					$dbGood = false;
				}
			}

			if ($dbGood)
			{
				echo "<div class='alert alert-success fade in'>";
				echo "<button type='button' class='close' data-dismiss='alert'>&times;</button><strong>Well Done! </strong>";
				echo 'All customer/s successfully inserted into the database!';
				echo "</div>\n";
			}
			else
			{
				echo "<div class='alert alert-error fade in'>";
				echo "<button type='button' class='close' data-dismiss='alert'>&times;</button><strong>Oh Snap! </strong>";
				echo 'One or more customer entries could not be saved.';
				echo "</div>\n";
			}
		}
	}
