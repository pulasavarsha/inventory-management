<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

	class Transaction extends CI_Controller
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

					$this->load->model('transaction_model');
			}

			public function add($page = 'add')
			{
					$data = $this->data;
					$page = basename((string)$page);
					if ($page === '' || ! file_exists('application_fa93g/views/transaction/' . $page . '.php'))
					{
						show_404();
					}
					$data['title'] = 'Add Transaction';

					$this->load->helper('form');
					$this->load->library('form_validation');

					$this->load->view('templates/header', $data);
					$this->load->view('transaction/' . $page, $data);
					$this->load->view('templates/footer', $data);
			}

			public function autocomplete_customer()
			{
					$searchTerm = $this->input->get('term');
					$findings = $this->transaction_model->autocomplete_customer($searchTerm);
					$allFindings = array();
					foreach ($findings as $finding)
					{
						$allFindings[] = $finding['name'];
					}
					echo json_encode($allFindings);
			}

			public function autocomplete_inventory()
			{
					$searchTerm = $this->input->get('term');
					$findings = $this->transaction_model->autocomplete_inventory($searchTerm);
					$allFindings = array();
					foreach ($findings as $finding)
					{
						if ($finding['quantity'] > 0)
						{
							$allFindings[] = $finding['name'];
						}
					}
					echo json_encode(array_values(array_unique($allFindings)));
			}

			public function autocomplete_inventory_for_reports()
			{
					$searchTerm = $this->input->get('term');
					$findings = $this->transaction_model->autocomplete_inventory($searchTerm);
					$allFindings = array();
					foreach ($findings as $finding)
					{
						$allFindings[] = $finding['name'];
					}
					echo json_encode(array_values(array_unique($allFindings)));
			}

			public function get_inventory()
			{
					$name = trim((string)$this->input->post('name'));
					$customer = trim((string)$this->input->post('customer'));

					if ($name === '' || $customer === '')
					{
						echo json_encode(array('error' => 'Inventory name and customer are required.'));
						return;
					}

					$this->load->model('inventory_model');

					$detailsList = $this->inventory_model->get_inventory(
						array('inventory.id', 'inventory.name'),
						array('inventory.name' => $name),
						NULL,
						NULL,
						'inventory.added_on desc'
					);
					if (empty($detailsList))
					{
						echo json_encode(array('error' => 'Inventory item not found.'));
						return;
					}
					$details = $detailsList[0];

					$customerRows = $this->sharedDB_model->get('customers', array('type'), array('name' => $customer));
					if (empty($customerRows))
					{
						echo json_encode(array('error' => 'Customer not found.'));
						return;
					}
					$customerType = $customerRows[0]['type'];

					// Oldest available batch first (FIFO).
					$allStocks = $this->sharedDB_model->get(
						'stock',
						array('id', 'cp', 'sp', 'quantity'),
						array('inventory_id' => $details['id'], 'quantity >' => 0),
						'added_on asc'
					);

					if (empty($allStocks))
					{
						echo json_encode(array('error' => 'No available stock for the selected item.'));
						return;
					}

					$latestStock = $allStocks[0];
					$details['quantity'] = $latestStock['quantity'];

					$deptRows = $this->sharedDB_model->get('customer_type', array('id'), array('name' => 'Department'));
					$departmentCustomerID = ( ! empty($deptRows)) ? $deptRows[0]['id'] : NULL;

					if ($departmentCustomerID !== NULL && $customerType == $departmentCustomerID)
					{
						$details['sp'] = $latestStock['cp'];
					}
					else
					{
						$details['sp'] = $latestStock['sp'];
					}
					$details['id'] = $latestStock['id'];

					echo json_encode($details);
			}

			public function get_customer()
			{
					$name = trim((string)$this->input->post('name'));
					if ($name === '')
					{
						echo json_encode(array('error' => 'Customer name is required.'));
						return;
					}

					$details = $this->sharedDB_model->get(
						'customers',
						array('id', 'name', 'code', 'reg_number', 'alternate_id', 'type'),
						array('name' => $name)
					);
					if (empty($details))
					{
						echo json_encode(array('error' => 'Customer not found.'));
						return;
					}
					echo json_encode($details[0]);
			}

			public function number_to_words()
			{
					$this->load->library('NumberToWords');
					$number = $this->input->post('number');
					if ( ! is_numeric($number))
					{
						echo '';
						return;
					}
					echo htmlspecialchars($this->numbertowords->convert($number), ENT_QUOTES, 'UTF-8');
			}

			public function add_transaction()
			{
					$data = $this->input->post('invoice');
					if ( ! is_array($data) || empty($data['customer']) || empty($data['inventory']) || ! is_array($data['inventory']))
					{
						echo '0';
						return;
					}

					$customerID = $data['customer'];
					$stockItems = $data['inventory'];

					$customerRows = $this->sharedDB_model->get(
						'customers',
						array('id', 'code', 'reg_number', 'alternate_id', 'name', 'type'),
						array('id' => $customerID)
					);
					if (empty($customerRows))
					{
						echo '0';
						return;
					}

					$invoice = array();
					$invoice['customer'] = $customerRows[0];
					$typeRows = $this->sharedDB_model->get('customer_type', array('name'), array('id' => $invoice['customer']['type']));
					$invoice['customer']['type'] = ( ! empty($typeRows)) ? $typeRows[0]['name'] : 'Unknown';

					$invoice['inventory'] = array();
					$stockDeductions = array();
					foreach ($stockItems as $sto)
					{
						if ( ! isset($sto['id'], $sto['quantity']) || ! is_numeric($sto['quantity']) || $sto['quantity'] <= 0)
						{
							echo '0';
							return;
						}

						$stockRows = $this->sharedDB_model->get(
							'stock',
							array('id', 'code', 'inventory_id', 'cp', 'sp', 'quantity', 'warehouse', 'supplier'),
							array('id' => $sto['id'])
						);
						if (empty($stockRows))
						{
							echo '0';
							return;
						}

						$stockRow = $stockRows[0];
						$requestedQty = floatval($sto['quantity']);
						if (floatval($stockRow['quantity']) < $requestedQty)
						{
							echo '0';
							return;
						}

						$stockDeductions[] = array(
							'id'       => $stockRow['id'],
							'new_qty'  => floatval($stockRow['quantity']) - $requestedQty,
						);

						$invRows = $this->sharedDB_model->get('inventory', array('code', 'name'), array('id' => $stockRow['inventory_id']));
						if (empty($invRows))
						{
							echo '0';
							return;
						}

						$whRows = $this->sharedDB_model->get('warehouse', array('id', 'code', 'name', 'location1', 'location2'), array('id' => $stockRow['warehouse']));
						$supRows = $this->sharedDB_model->get('suppliers', array('id', 'code', 'name', 'address1', 'address2', 'phone1', 'phone2', 'phone3', 'email', 'website'), array('id' => $stockRow['supplier']));

						$entry = $stockRow;
						$entry['quantity'] = $requestedQty;
						$entry['name'] = $invRows[0]['name'];
						$entry['inventory_code'] = $invRows[0]['code'];
						$entry['warehouse'] = ( ! empty($whRows)) ? $whRows[0] : NULL;
						$entry['supplier'] = ( ! empty($supRows)) ? $supRows[0] : NULL;
						$invoice['inventory'][] = $entry;
					}

					$sanitizedDatum = array(
						'invoice'  => json_encode($invoice),
						'customer' => $invoice['customer']['id'],
					);

					$this->load->helper('generate_code');
					$sanitizedDatum['code'] = generate_code($this->router->class);

					if ($this->sharedDB_model->insert('invoices', $sanitizedDatum) == 1)
					{
						foreach ($stockDeductions as $deduction)
						{
							$this->sharedDB_model->update(
								'stock',
								array('quantity' => $deduction['new_qty']),
								array('id' => $deduction['id'])
							);
						}

						echo '1';
					}
			}

			public function show_invoice()
			{
					show_404();
			}
	}
