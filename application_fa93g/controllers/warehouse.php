<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

	class Warehouse extends CI_Controller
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
			if ($page === '' || ! file_exists('application_fa93g/views/warehouse/' . $page . '.php'))
			{
				show_404();
			}

			$data['title'] = 'Add Warehouse';

			$this->load->library('form_validation');
			$this->load->helper('form');

			$this->load->view('templates/header', $data);
			$this->load->view('warehouse/menu', $data);
			$this->load->view('warehouse/' . $page, $data);
			$this->load->view('templates/footer', $data);
		}

		public function get_warehouse($condition = array())
		{
			return $this->sharedDB_model->get('warehouse', array('*'), $condition);
		}

		public function validate($data)
		{
			$rules = array(
				'name'      => 'required|alpha_numeric|max_len,100|min_len,2',
				'location1' => 'required|alpha_numeric|max_len,100|min_len,2',
				'location2' => 'required|alpha_numeric|max_len,100|min_len,2',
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
			$warehouses = $this->input->post('name');
			$locations1 = $this->input->post('location1');
			$locations2 = $this->input->post('location2');

			if ( ! is_array($warehouses) || empty($warehouses))
			{
				echo "<div class='alert alert-error fade in'>";
				echo "<button type='button' class='close' data-dismiss='alert'>&times;</button><strong>Oh Snap! </strong>";
				echo 'No warehouse entries were submitted.';
				echo "</div>\n";
				return;
			}

			$data = array();
			foreach ($warehouses as $i => $warehouse)
			{
				$data[] = array(
					'name'      => trim((string)$warehouse),
					'location1' => isset($locations1[$i]) ? trim((string)$locations1[$i]) : '',
					'location2' => isset($locations2[$i]) ? trim((string)$locations2[$i]) : '',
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

				$there = $this->sharedDB_model->get('warehouse', array('id'), array('name' => $datum['name']));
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
				'name'      => 'trim|sanitize_string',
				'location1' => 'trim|sanitize_string',
				'location2' => 'trim|sanitize_string',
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
				if ($this->sharedDB_model->insert('warehouse', $sanitizedDatum) != 1)
				{
					$dbGood = false;
				}
			}

			if ($dbGood)
			{
				echo "<div class='alert alert-success fade in'>";
				echo "<button type='button' class='close' data-dismiss='alert'>&times;</button><strong>Well Done! </strong>";
				echo 'All warehouse entries successfully inserted into the database!';
				echo "</div>\n";
			}
			else
			{
				echo "<div class='alert alert-error fade in'>";
				echo "<button type='button' class='close' data-dismiss='alert'>&times;</button><strong>Oh Snap! </strong>";
				echo 'One or more warehouse entries could not be saved.';
				echo "</div>\n";
			}
		}
	}
