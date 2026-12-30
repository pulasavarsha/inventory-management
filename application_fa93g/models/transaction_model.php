<?php
	class transaction_model extends CI_Model {

		public function __construct()
		{
			parent::__construct();
			$this->load->database();
			$this->load->helper('date');
			$this->load->library('user_agent');
		}

		public function autocomplete_customer($searchTerm, $limit = 20)
		{
			$term = trim((string)$searchTerm);
			if ($term === '')
			{
				return array();
			}

			$this->db->select(array('name', 'reg_number', 'alternate_id', 'type'));
			$this->db->like('name', $term);
			$this->db->or_like('reg_number', $term);
			$this->db->or_like('alternate_id', $term);
			$this->db->order_by('name', 'asc');
			if ($limit !== NULL && intval($limit) > 0)
			{
				$this->db->limit(intval($limit));
			}
			$query = $this->db->get('customers');
			return $query->result_array();
		}

		public function autocomplete_inventory($searchTerm, $limit = 20)
		{
			$term = trim((string)$searchTerm);
			if ($term === '')
			{
				return array();
			}

			$this->db->select('inventory.name, stock.quantity');
			$this->db->from('inventory');
			$this->db->like('inventory.name', $term);
			$this->db->or_like('inventory.code', $term);
			$this->db->or_like('stock.code', $term);
			$this->db->join('stock', 'stock.inventory_id = inventory.id', 'inner');
			$this->db->order_by('stock.added_on', 'asc');
			if ($limit !== NULL && intval($limit) > 0)
			{
				$this->db->limit(intval($limit));
			}
			$query = $this->db->get();
			return $query->result_array();
		}
	}
