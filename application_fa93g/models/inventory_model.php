<?php
	class Inventory_model extends CI_Model {

		private $tableName = 'inventory';

		public function __construct()
		{
			parent::__construct();
			$this->load->database();
			$this->load->helper('date');
			$this->load->library('user_agent');
		}

		public function get_inventory($what = array('*'), $condition = NULL, $limit = NULL, $offset = NULL, $orderBy = NULL)
		{
			if (empty($what) || ! is_array($what))
			{
				$what = array('*');
			}

			$this->db->select(implode(',', $what));
			$this->db->from($this->tableName);

			if ($condition)
			{
				$this->db->where($condition);
			}

			if ($orderBy)
			{
				$this->db->order_by($orderBy);
			}

			if ($limit !== NULL)
			{
				$this->db->limit($limit, ($offset !== NULL) ? $offset : 0);
			}

			$this->db->join('stock', 'stock.inventory_id = inventory.id', 'inner');

			$query = $this->db->get();
			return $query->result_array();
		}

		public function insert_inventory($data)
		{
			$data['added_on'] = now();
			$data['identification'] = $this->input->ip_address() . ', ' . $this->agent->agent_string();
			return $this->db->insert($this->tableName, $data);
		}

		public function update_inventory($data, $where)
		{
			return $this->db->update($this->tableName, $data, $where);
		}
	}
