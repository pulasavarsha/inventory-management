<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

	class Reports extends CI_Controller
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

			private function escape($value)
			{
					return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
			}

			private function parse_nepali_date_to_timestamp($rawDate)
			{
					$parts = explode('-', trim((string)$rawDate));
					if (count($parts) !== 3 || ! ctype_digit($parts[0]) || ! ctype_digit($parts[1]) || ! ctype_digit($parts[2]))
					{
						return false;
					}
					$engDate = $this->dateconverter->nep_to_eng($parts[0], $parts[1], $parts[2]);
					return strtotime($engDate['year'] . '-' . $engDate['month'] . '-' . $engDate['date']);
			}

			public function stock()
			{
					$data = $this->data;
					if ( ! file_exists('application_fa93g/views/reports/stock.php'))
					{
						show_404();
					}

					$this->load->library('dateconverter');

					$data['title'] = 'Stocks Report';
					$allInventory = $this->sharedDB_model->get('inventory', array('id', 'code', 'name', 'added_on'), NULL, 'name ASC');

					$inventories = array();
					foreach ($allInventory as $inventory)
					{
							$inventory['added_on_nepali'] = $this->dateconverter->eng_to_nep(date('Y', $inventory['added_on']), date('m', $inventory['added_on']), date('j', $inventory['added_on']));
							$inventory['added_on'] = date('G:i:s (D, j M, Y)', $inventory['added_on']);

							$allStocks = $this->sharedDB_model->get('stock', array('code', 'cp', 'sp', 'quantity', 'warehouse', 'supplier', 'added_on'), array('inventory_id' => $inventory['id']), 'added_on asc');
							$stocks = array();
							foreach ($allStocks as $stock)
							{
									$warehouseRows = $this->sharedDB_model->get('warehouse', array('code', 'name'), array('id' => $stock['warehouse']));
									$stock['warehouse'] = ( ! empty($warehouseRows)) ? $warehouseRows[0] : array('code' => '', 'name' => 'Unknown');

									$supplierRows = $this->sharedDB_model->get('suppliers', array('code', 'name'), array('id' => $stock['supplier']));
									$stock['supplier'] = ( ! empty($supplierRows)) ? $supplierRows[0] : array('code' => '', 'name' => 'Unknown');

									$stock['added_on_nepali'] = $this->dateconverter->eng_to_nep(date('Y', $stock['added_on']), date('m', $stock['added_on']), date('j', $stock['added_on']));
									$stock['added_on'] = date('G:i:s <b\\r> (D, j M, Y)', $stock['added_on']);
									$stocks[] = $stock;
							}

							$inventory['stocks'] = $stocks;
							$inventories[] = $inventory;
					}

					$data['inventory'] = $inventories;

					$this->load->view('templates/header', $data);
					$this->load->view('reports/stock.php', $data);
					$this->load->view('templates/footer', $data);
			}

			public function quantity()
			{
					$data = $this->data;
					if ( ! file_exists('application_fa93g/views/reports/quantity.php'))
					{
						show_404();
					}

					$this->load->library('dateconverter');

					$data['title'] = 'Quantity Report';
					$allInventory = $this->sharedDB_model->get('inventory', array('id', 'code', 'name', 'added_on'), NULL, 'name ASC');

					$inventories = array();
					foreach ($allInventory as $inventory)
					{
						$inventory['added_on_nepali'] = $this->dateconverter->eng_to_nep(date('Y', $inventory['added_on']), date('m', $inventory['added_on']), date('j', $inventory['added_on']));
						$inventory['added_on'] = date('G:i:s (D, j M, Y)', $inventory['added_on']);

						$allStocks = $this->sharedDB_model->get('stock', array('code', 'cp', 'sp', 'quantity', 'initial_quantity', 'warehouse', 'supplier', 'added_on'), array('inventory_id' => $inventory['id']), 'added_on asc');

						$inventory['quantity'] = 0;
						$inventory['initial_quantity'] = 0;
						foreach ($allStocks as $stock)
						{
							$inventory['quantity'] += $stock['quantity'];
							$inventory['initial_quantity'] += $stock['initial_quantity'];
						}

						$inventories[] = $inventory;
					}

					$data['inventory'] = $inventories;

					$this->load->view('templates/header', $data);
					$this->load->view('reports/quantity.php', $data);
					$this->load->view('templates/footer', $data);
			}

			public function transaction()
			{
				$data = $this->data;
				if ( ! file_exists('application_fa93g/views/reports/transaction.php'))
				{
					show_404();
				}

				$data['title'] = 'Transaction Report';

				$this->load->view('templates/header', $data);
				$this->load->view('reports/transaction.php', $data);
				$this->load->view('templates/footer', $data);
			}

			public function transaction_by_inventory()
			{
					$this->load->library('dateconverter');

					$inventoryName = trim((string)$this->input->post('inventory'));
					$from = $this->parse_nepali_date_to_timestamp($this->input->post('from'));
					$to = $this->parse_nepali_date_to_timestamp($this->input->post('to'));

					if ($inventoryName === '' || $from === false || $to === false)
					{
						echo "<div class='alert alert-error'>Please provide a valid inventory name and date range.</div>";
						return;
					}

					$inventoryRows = $this->sharedDB_model->get('inventory', array('id', 'code', 'name'), array('name' => $inventoryName));
					if (empty($inventoryRows))
					{
						echo "<div class='alert alert-error'>Inventory item not found.</div>";
						return;
					}
					$inventoryDetails = $inventoryRows[0];
					$inventoryID = $inventoryDetails['id'];

					$allInvoices = $this->sharedDB_model->get('invoices', array('id', 'code', 'customer', 'invoice', 'added_on'), array('added_on >' => $from, 'added_on <' => $to), 'added_on desc');

					$allInventory = array();
					foreach ($allInvoices as $invoice)
					{
							$invoiceDetails = json_decode($invoice['invoice']);
							if ( ! is_object($invoiceDetails) || ! isset($invoiceDetails->inventory) || ! is_array($invoiceDetails->inventory))
							{
								continue;
							}
							foreach ($invoiceDetails->inventory as $invent)
							{
									if ($invent->inventory_id === $inventoryID)
									{
											$allInventory[] = array(
												'code'        => $invoice['code'],
												'customer'    => get_object_vars($invoiceDetails->customer),
												'cp'          => $invent->cp,
												'sp'          => $invent->sp,
												'stock'       => $invent->id,
												'quantity'    => $invent->quantity,
												'nepali_date' => $this->dateconverter->eng_to_nep(date('Y', $invoice['added_on']), date('m', $invoice['added_on']), date('j', $invoice['added_on'])),
												'added_on'    => date('G:i:s <b\\r> D, j M, Y', $invoice['added_on']),
											);
									}
							}
					}

					?>
					<div class="container">
						<div style="width: 7%; float: left; text-align: right; margin-right: 5px;">
							<div class="title">Name:</div>
							<div class="title">Code:</div>
						</div>

						<div style="width: 91%; float: left;">
							<div class="value">&nbsp;<?php echo $this->escape($inventoryDetails['name']); ?></div>
							<div class="value">&nbsp;<?php echo $this->escape($inventoryDetails['code']); ?></div>
						</div>
						<div class="clearfix"></div>
					</div>

					<hr>

					<div class="container">
						<table class="table table-bordered table-striped">
							<thead>
								<tr>
									<th style='width: 20px;'>S.No.</th>
									<th style='width: 100px;'>Invoice Code</th>
									<th style='width: 320px;'>Customer</th>
									<th style='width: 60px;'>Rate</th>
									<th style='width: 80px;'>Quantity</th>
									<th style='width: 80px;'>Total</th>
									<th style='width: 100px;'>Date (Gregorian)</th>
									<th style='width: 100px;'>Date (Nepali)</th>
								</tr>
							</thead>
							<tbody>
							<?php
								$i = 1;
								foreach ($allInventory as $inventory)
								{
								?>
									<tr>
										<td><?php echo $i; ?></td>
										<td><?php echo $this->escape($inventory['code']); ?></td>
										<td><?php echo '<u>' . $this->escape($inventory['customer']['name']) . '</u><br>Code: ' . $this->escape($inventory['customer']['code']) . '<br>Reg No.: ' . $this->escape($inventory['customer']['reg_number']) . '<br>Alternate ID: ' . $this->escape($inventory['customer']['alternate_id']) . '<br>Type: ' . $this->escape($inventory['customer']['type']); ?></td>
										<td style='text-align: right;'>रू <?php echo $this->escape($inventory['sp']); ?></td>
										<td style='text-align: right;'><?php echo $this->escape($inventory['quantity']); ?></td>
										<td style='text-align: right;'>रू <?php echo $this->escape($inventory['sp'] * $inventory['quantity']); ?></td>
										<td style='text-align: center;'><?php echo $inventory['added_on']; ?></td>
										<td style='text-align: center;'><?php echo $this->escape($inventory['nepali_date']['date'] . ' ' . $inventory['nepali_date']['nmonth'] . ', ' . $inventory['nepali_date']['year']); ?></td>
									</tr>
								<?php
									$i++;
								}
							?>
							</tbody>
						</table>
					</div><!--/.container -->

					<?php
			}

			public function transaction_by_customer()
			{
				$this->load->library('dateconverter');

				$customerName = trim((string)$this->input->post('customer'));
				$from = $this->parse_nepali_date_to_timestamp($this->input->post('from'));
				$to = $this->parse_nepali_date_to_timestamp($this->input->post('to'));

				if ($customerName === '' || $from === false || $to === false)
				{
					echo "<div class='alert alert-error'>Please provide a valid customer name and date range.</div>";
					return;
				}

				$customerRows = $this->sharedDB_model->get('customers', array('id', 'code', 'reg_number', 'alternate_id', 'name', 'type'), array('name' => $customerName));
				if (empty($customerRows))
				{
					echo "<div class='alert alert-error'>Customer not found.</div>";
					return;
				}
				$customerDetails = $customerRows[0];
				$typeRows = $this->sharedDB_model->get('customer_type', array('code', 'name'), array('id' => $customerDetails['type']));
				$customerDetails['type'] = ( ! empty($typeRows)) ? $typeRows[0] : array('code' => '', 'name' => 'Unknown');

				$allTransactions = $this->sharedDB_model->get('invoices', array('code', 'invoice', 'added_by', 'added_on'), array('customer' => $customerDetails['id'], 'added_on >' => $from, 'added_on <' => $to));

				?>
					<div class="container">
						<div style="width: 7%; float: left; text-align: right; margin-right: 5px;">
								<div class="title">Name:</div>
								<div class="title">Code:</div>
								<div class="title">Reg No.:</div>
								<div class="title">Alternate ID:</div>
								<div class="title">Type:</div>
						</div>

						<div style="width: 91%; float: left;">
								<div class="value">&nbsp;<?php echo $this->escape($customerDetails['name']); ?></div>
								<div class="value">&nbsp;<?php echo $this->escape($customerDetails['code']); ?></div>
								<div class="value">&nbsp;<?php echo $this->escape($customerDetails['reg_number']); ?></div>
								<div class="value">&nbsp;<?php echo $this->escape($customerDetails['alternate_id']); ?></div>
								<div class="value">&nbsp;<?php echo $this->escape($customerDetails['type']['name']); ?></div>
						</div>
						<div class="clearfix"></div>
					</div>

					<hr>

					<div class="container">
							<table class="table table-bordered table-striped">
									<thead>
										<tr>
											<th style='width: 20px;'>S.No.</th>
											<th style='width: 100px;'>TXN Code</th>
											<th style='width: 320px;'>Particulars</th>
											<th style='width: 60px;'>Quantity</th>
											<th style='width: 80px;'>Rate</th>
											<th style='width: 80px;'>Total</th>
											<th style='width: 100px;'>Date (Gregorian)</th>
											<th style='width: 100px;'>Date (Nepali)</th>
										</tr>
									</thead>
									<tbody>
									<?php
										$i = 1;
										foreach ($allTransactions as $transaction)
										{
											$invoice = json_decode($transaction['invoice']);
											if ( ! is_object($invoice) || empty($invoice->inventory))
											{
												continue;
											}
											$inventory = $invoice->inventory;
											$inventoryNumber = count($inventory);
											$nepaliDate = $this->dateconverter->eng_to_nep(date('Y', $transaction['added_on']), date('m', $transaction['added_on']), date('j', $transaction['added_on']));
										?>
											<tr>
												<td rowspan="<?php echo $inventoryNumber; ?>"><?php echo $i; ?></td>
												<td rowspan="<?php echo $inventoryNumber; ?>"><?php echo $this->escape($transaction['code']); ?></td>
												<td><?php echo $this->escape($inventory[0]->name); ?></td>
												<td style='text-align: right;'><?php echo $this->escape($inventory[0]->quantity); ?></td>
												<td style='text-align: right;'>रू <?php echo $this->escape($inventory[0]->sp); ?></td>
												<td style='text-align: right;'>रू <?php echo $this->escape($inventory[0]->sp * $inventory[0]->quantity); ?></td>
												<td style='text-align: center;' rowspan="<?php echo $inventoryNumber; ?>"><?php echo date('G:i:s <b\\r> D, j M, Y', $transaction['added_on']); ?></td>
												<td style='text-align: center;' rowspan="<?php echo $inventoryNumber; ?>"><?php echo $this->escape($nepaliDate['date'] . ' ' . $nepaliDate['nmonth'] . ', ' . $nepaliDate['year']); ?></td>
											</tr>
											<?php
												for ($j = 1; $j < $inventoryNumber; $j++)
												{
												?>
													<tr>
														<td><?php echo $this->escape($inventory[$j]->name); ?></td>
														<td style='text-align: right;'><?php echo $this->escape($inventory[$j]->quantity); ?></td>
														<td style='text-align: right;'>रू <?php echo $this->escape($inventory[$j]->sp); ?></td>
														<td style='text-align: right;'>रू <?php echo $this->escape($inventory[$j]->sp * $inventory[$j]->quantity); ?></td>
													</tr>
												<?php
												}
											?>
										<?php
										$i++;
										}
									?>
									</tbody>
							</table>
					</div><!--/.container -->

				<?php
			}

			public function fuel()
			{
					$data = $this->data;
					if ( ! file_exists('application_fa93g/views/reports/fuel.php'))
					{
						show_404();
					}

					$this->load->library('dateconverter');

					$data['title'] = 'Fuel Report';
					$data['vehicles'] = $this->sharedDB_model->get('vehicles', array('name', 'vehicle_number', 'fuel_capacity'), array());

					// Keep ascending date order so distance calculations stay accurate.
					$allRefuelingsDummy = $this->sharedDB_model->get('mileage', array('vehicle', 'fuel_amount', 'odometer_reading', 'date', 'do_not_use', 'added_on'), array(), 'date asc');

					$allRefuelings = array();
					foreach ($allRefuelingsDummy as $refueling)
					{
							$vehicleRows = $this->sharedDB_model->get('vehicles', array('id', 'name', 'vehicle_number', 'fuel_capacity'), array('id' => $refueling['vehicle']));
							if (empty($vehicleRows))
							{
								continue;
							}
							$refueling['vehicle'] = $vehicleRows[0];
							$refueling['date_exact'] = $refueling['date'];
							$refueling['date'] = date('D, j M, Y', $refueling['date']);
							$refueling['date_nepali'] = $this->dateconverter->eng_to_nep(date('Y', $refueling['date_exact']), date('m', $refueling['date_exact']), date('j', $refueling['date_exact']));
							$refueling['added_on_nepali'] = $this->dateconverter->eng_to_nep(date('Y', $refueling['added_on']), date('m', $refueling['added_on']), date('j', $refueling['added_on']));
							$refueling['added_on'] = date('G:i:s <b\\r> D, j M, Y', $refueling['added_on']);
							$allRefuelings[] = $refueling;
					}

					$allVehicleData = array();
					foreach ($allRefuelings as $refueling)
					{
							$allVehicleData[$refueling['vehicle']['id']][] = $refueling;
					}

					$data['allVehicleData'] = $allVehicleData;

					$this->load->view('templates/header', $data);
					$this->load->view('reports/fuel.php', $data);
					$this->load->view('templates/footer', $data);
			}

			public function invoice()
			{
					$data = $this->data;
					if ( ! file_exists('application_fa93g/views/reports/invoice.php'))
					{
						show_404();
					}

					$data['title'] = 'Customers Transaction Report';
					$data['allCustomerTypes'] = $this->sharedDB_model->get('customer_type', array('id', 'name'), NULL);
					$data['allGradeLevels'] = $this->sharedDB_model->get('grade_levels', array('id', 'name'), NULL, 'added_on asc');

					$this->load->view('templates/header', $data);
					$this->load->view('reports/invoice.php', $data);
					$this->load->view('templates/footer', $data);
			}

			public function invoice_expenses()
			{
					$this->load->library('dateconverter');

					$from = $this->parse_nepali_date_to_timestamp($this->input->post('from'));
					$to = $this->parse_nepali_date_to_timestamp($this->input->post('to'));
					$customerType = $this->input->post('customerType');

					if ($from === false || $to === false)
					{
						echo "<div class='alert alert-error'>Please provide a valid date range.</div>";
						return;
					}

					$studentRows = $this->sharedDB_model->get('customer_type', array('id'), array('name' => 'Student'));
					$studentCustomer = ( ! empty($studentRows)) ? $studentRows[0]['id'] : NULL;
					$gradeLevel = ($studentCustomer !== NULL && $customerType == $studentCustomer) ? $this->input->post('gradeLevel') : 0;

					$allCstmrs = ($customerType == -1)
						? $this->sharedDB_model->get('customers', array('id', 'code', 'reg_number', 'alternate_id', 'name', 'grade_level'), NULL, 'grade_level asc, name asc')
						: $this->sharedDB_model->get('customers', array('id', 'code', 'reg_number', 'alternate_id', 'name', 'grade_level'), array('type' => $customerType, 'grade_level' => $gradeLevel), 'grade_level asc, name asc');

					$allCustomers = array();
					foreach ($allCstmrs as $currentCustomer)
					{
						$currentCustomerTotal = 0;
						$invoices = $this->sharedDB_model->get('invoices', array('code', 'invoice', 'added_on'), array('customer' => $currentCustomer['id'], 'added_on >' => $from, 'added_on <' => $to));
						foreach ($invoices as $invoice)
						{
								$invoice = json_decode($invoice['invoice']);
								if ( ! is_object($invoice) || empty($invoice->inventory))
								{
									continue;
								}
								foreach ($invoice->inventory as $currentStuff)
								{
										$currentCustomerTotal += $currentStuff->sp * $currentStuff->quantity;
								}
						}
						$currentCustomer['total'] = $currentCustomerTotal;
						$allCustomers[] = $currentCustomer;
					}
					?>
						<table class="table table-bordered table-striped">
							<thead>
								<tr>
									<th style='width: 20px;'>S.No.</th>
									<th style='width: 100px;'>Code</th>
									<th style='width: 320px;'>Name</th>
									<th style='width: 60px;'>Reg. No.</th>
									<th style='width: 80px;'>Alternate ID</th>
									<th style='width: 80px;'>Total</th>
								</tr>
							</thead>
							<tbody>
							<?php
								$i = 1;
								foreach ($allCustomers as $customer)
								{
									?>
										<tr>
											<td style='text-align: center;'><?php echo $i; ?></td>
											<td style='text-align: left;'><?php echo $this->escape($customer['code']); ?></td>
											<td style='text-align: left;'><?php echo $this->escape($customer['name']); ?></td>
											<td style='text-align: left;'><?php echo $this->escape($customer['reg_number']); ?></td>
											<td style='text-align: left;'><?php echo $this->escape($customer['alternate_id']); ?></td>
											<td style='text-align: right;'>रू <?php echo $this->escape($customer['total']); ?></td>
										</tr>
							<?php
									$i++;
								}
							?>
							</tbody>
						</table>
						<?php
			}

			public function invoice_invoices()
			{
				$this->load->library('dateconverter');

				$from = $this->parse_nepali_date_to_timestamp($this->input->post('from'));
				$to = $this->parse_nepali_date_to_timestamp($this->input->post('to'));
				$customerType = $this->input->post('customerType');

				if ($from === false || $to === false)
				{
					echo "<div class='alert alert-error'>Please provide a valid date range.</div>";
					return;
				}

				$studentRows = $this->sharedDB_model->get('customer_type', array('id'), array('name' => 'Student'));
				$studentCustomer = ( ! empty($studentRows)) ? $studentRows[0]['id'] : NULL;
				$gradeLevel = ($studentCustomer !== NULL && $customerType == $studentCustomer) ? $this->input->post('gradeLevel') : 0;

				$allCstmrs = ($customerType == -1)
					? $this->sharedDB_model->get('customers', array('id', 'code', 'reg_number', 'alternate_id', 'name', 'grade_level'), NULL, 'grade_level asc, name asc')
					: $this->sharedDB_model->get('customers', array('id', 'code', 'reg_number', 'alternate_id', 'name', 'grade_level'), array('type' => $customerType, 'grade_level' => $gradeLevel), 'grade_level asc, name asc');

				$allCustomers = array();
				foreach ($allCstmrs as $currentCustomer)
				{
					$currentCustomer['invoices'] = $this->sharedDB_model->get('invoices', array('code', 'invoice', 'added_on'), array('customer' => $currentCustomer['id'], 'added_on >' => $from, 'added_on <' => $to));
					$allCustomers[] = $currentCustomer;
				}

				foreach ($allCustomers as $customer)
				{
					if (count($customer['invoices']) != 0)
					{
					?>
						<hr>

						<div style="width: 7%; float: left; text-align: right; margin-right: 5px;">
							<div class="title">Name:</div>
							<div class="title">Code:</div>
							<div class="title">Reg No.:</div>
							<div class="title">Alternate ID:</div>
						</div>

						<div style="width: 91%; float: left;">
							<div class="value">&nbsp;<?php echo $this->escape($customer['name']); ?></div>
							<div class="value">&nbsp;<?php echo $this->escape($customer['code']); ?></div>
							<div class="value">&nbsp;<?php echo $this->escape($customer['reg_number']); ?></div>
							<div class="value">&nbsp;<?php echo $this->escape($customer['alternate_id']); ?></div>
						</div>

						<div class="clearfix"></div>

							<table class="table table-bordered table-striped">
								<thead>
									<tr>
										<th style='width: 20px;'>S.No.</th>
										<th style='width: 100px;'>TXN Code</th>
										<th style='width: 320px;'>Particulars</th>
										<th style='width: 60px;'>Quantity</th>
										<th style='width: 80px;'>Rate</th>
										<th style='width: 80px;'>Total</th>
										<th style='width: 100px;'>Date (Gregorian)</th>
										<th style='width: 100px;'>Date (Nepali)</th>
									</tr>
								</thead>
								<tbody>
									<?php
										$i = 1;
										foreach ($customer['invoices'] as $transaction)
										{
											$invoice = json_decode($transaction['invoice']);
											if ( ! is_object($invoice) || empty($invoice->inventory))
											{
												continue;
											}
											$inventory = $invoice->inventory;
											$inventoryNumber = count($inventory);
											$nepaliDate = $this->dateconverter->eng_to_nep(date('Y', $transaction['added_on']), date('m', $transaction['added_on']), date('j', $transaction['added_on']));
										?>
										<tr>
											<td rowspan="<?php echo $inventoryNumber; ?>"><?php echo $i; ?></td>
											<td rowspan="<?php echo $inventoryNumber; ?>"><?php echo $this->escape($transaction['code']); ?></td>
											<td><?php echo $this->escape($inventory[0]->name); ?></td>
											<td style='text-align: right;'><?php echo $this->escape($inventory[0]->quantity); ?></td>
											<td style='text-align: right;'>रू <?php echo $this->escape($inventory[0]->sp); ?></td>
											<td style='text-align: right;'>रू <?php echo $this->escape($inventory[0]->sp * $inventory[0]->quantity); ?></td>
											<td style='text-align: center;' rowspan="<?php echo $inventoryNumber; ?>"><?php echo date('G:i:s <b\\r> D, j M, Y', $transaction['added_on']); ?></td>
											<td style='text-align: center;' rowspan="<?php echo $inventoryNumber; ?>"><?php echo $this->escape($nepaliDate['date'] . ' ' . $nepaliDate['nmonth'] . ', ' . $nepaliDate['year']); ?></td>
										</tr>
										<?php
											for ($j = 1; $j < $inventoryNumber; $j++)
											{
											?>
											<tr>
												<td><?php echo $this->escape($inventory[$j]->name); ?></td>
												<td style='text-align: right;'><?php echo $this->escape($inventory[$j]->quantity); ?></td>
												<td style='text-align: right;'>रू <?php echo $this->escape($inventory[$j]->sp); ?></td>
												<td style='text-align: right;'>रू <?php echo $this->escape($inventory[$j]->sp * $inventory[$j]->quantity); ?></td>
											</tr>
											<?php
											}
										?>
										<?php
											$i++;
										}
									?>
								</tbody>
							</table>
							<?php
					}
				}
			}
	}
