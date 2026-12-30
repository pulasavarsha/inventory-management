<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

	class Inventory extends CI_Controller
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
					if ($page === '' || ! file_exists('application_fa93g/views/inventory/' . $page . '.php'))
					{
						show_404();
					}

					$data['title'] = 'Add Inventory';

					$this->load->view('templates/header', $data);
					$this->load->view('inventory/menu', $data);
					$this->load->view('inventory/' . $page, $data);
					$this->load->view('templates/footer', $data);
			}

			public function validate($data)
			{
					$rules = array(
						'name' => 'required|alpha_numeric|max_len,100|min_len,2'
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
					if ( ! is_array($names) || empty($names))
					{
						echo "<div class='alert alert-error fade in'>";
						echo "<button type='button' class='close' data-dismiss='alert'>&times;</button><strong>Oh Snap! </strong>";
						echo 'No inventory entries were submitted.';
						echo "</div>\n";
						return;
					}

					$data = array();
					$seenNames = array();
					foreach ($names as $name)
					{
						$data[] = array('name' => trim((string)$name));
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

						$normalized = strtolower($datum['name']);
						if (isset($seenNames[$normalized]))
						{
							echo "<div class='alert alert-error fade in'>";
							echo "<button type='button' class='close' data-dismiss='alert'>&times;</button><strong>Oh Snap! </strong>";
							echo 'Duplicate inventory name found in submitted entries.';
							echo "</div>\n";
							return;
						}
						$seenNames[$normalized] = true;

						$there = $this->sharedDB_model->get('inventory', array('id'), array('name' => $datum['name']));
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
						'name' => 'trim|sanitize_string'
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
						if ($this->sharedDB_model->insert('inventory', $sanitizedDatum) != 1)
						{
							$dbGood = false;
						}
					}

					if ($dbGood)
					{
						echo "<div class='alert alert-success fade in'>";
						echo "<button type='button' class='close' data-dismiss='alert'>&times;</button><strong>Well Done! </strong>";
						echo 'All inventory successfully inserted into the database!';
						echo "</div>\n";
					}
					else
					{
						echo "<div class='alert alert-error fade in'>";
						echo "<button type='button' class='close' data-dismiss='alert'>&times;</button><strong>Oh Snap! </strong>";
						echo 'One or more inventory entries could not be saved.';
						echo "</div>\n";
					}
			}
	}
