<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

	class Stock extends CI_Controller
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
					if ($page === '' || ! file_exists('application_fa93g/views/stock/' . $page . '.php'))
					{
						show_404();
					}

					$data['title'] = 'Add Stock';
					$data['inventory'] = $this->sharedDB_model->get('inventory', array('id', 'name'), NULL, 'name ASC');
					$data['warehouse'] = $this->sharedDB_model->get('warehouse', array('id', 'name'), NULL, 'name ASC');
					$data['suppliers'] = $this->sharedDB_model->get('suppliers', array('id', 'name'), NULL, 'name ASC');

					$this->load->view('templates/header', $data);
					$this->load->view('stock/menu', $data);
					$this->load->view('stock/' . $page, $data);
					$this->load->view('templates/footer', $data);
			}

			public function validate($data)
			{
					$rules = array(
						'inventory_id' => 'required|numeric|max_len,11|min_len,1',
						'cp'           => 'required|numeric|max_len,10|min_len,1',
						'sp'           => 'required|numeric|max_len,10|min_len,1',
						'quantity'     => 'required|numeric|max_len,10|min_len,1',
						'warehouse'    => 'required|numeric|max_len,11|min_len,1',
						'supplier'     => 'required|numeric|max_len,11|min_len,1',
					);
					$this->validation->validation_rules($rules);
					$validatedData = $this->validation->run($data);
					if ($validatedData === false)
					{
						return $this->validation->get_readable_errors(false);
					}
					if ($data['quantity'] <= 0 || $data['cp'] < 0 || $data['sp'] < 0)
					{
						return array('Quantity must be greater than zero and prices cannot be negative.');
					}
					return true;
			}

			public function add_data()
			{
					$inventory = $this->input->post('inventory');
					$cp = $this->input->post('cp');
					$sp = $this->input->post('sp');
					$quantity = $this->input->post('quantity');
					$supplier = $this->input->post('supplier');
					$warehouse = $this->input->post('warehouse');

					if ( ! is_array($inventory) || empty($inventory))
					{
						echo "<div class='alert alert-error fade in'>";
						echo "<button type='button' class='close' data-dismiss='alert'>&times;</button><strong>Oh Snap! </strong>";
						echo 'No stock entries were submitted.';
						echo "</div>\n";
						return;
					}

					$data = array();
					foreach ($inventory as $i => $invent)
					{
						$data[] = array(
							'inventory_id' => trim((string)$invent),
							'cp'           => isset($cp[$i]) ? trim((string)$cp[$i]) : '',
							'sp'           => isset($sp[$i]) ? trim((string)$sp[$i]) : '',
							'quantity'     => isset($quantity[$i]) ? trim((string)$quantity[$i]) : '',
							'warehouse'    => isset($warehouse[$i]) ? trim((string)$warehouse[$i]) : '',
							'supplier'     => isset($supplier[$i]) ? trim((string)$supplier[$i]) : '',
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
					}

					$filterRules = array(
						'inventory_id' => 'trim|sanitize_numbers',
						'cp'           => 'trim|sanitize_numbers',
						'sp'           => 'trim|sanitize_numbers',
						'quantity'     => 'trim|sanitize_numbers',
						'warehouse'    => 'trim|sanitize_numbers',
						'supplier'     => 'trim|sanitize_numbers',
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
						$sanitizedDatum['initial_quantity'] = $sanitizedDatum['quantity'];
						$sanitizedDatum['code'] = generate_code($this->router->class);

						if ($this->sharedDB_model->insert('stock', $sanitizedDatum) != 1)
						{
							$dbGood = false;
						}
					}

					if ($dbGood)
					{
						echo "<div class='alert alert-success fade in'>";
						echo "<button type='button' class='close' data-dismiss='alert'>&times;</button><strong>Well Done! </strong>";
						echo 'All stock entries successfully inserted into the database!';
						echo "</div>\n";
					}
					else
					{
						echo "<div class='alert alert-error fade in'>";
						echo "<button type='button' class='close' data-dismiss='alert'>&times;</button><strong>Oh Snap! </strong>";
						echo 'One or more stock entries could not be saved.';
						echo "</div>\n";
					}
			}
	}
