<?php
	class sharedDB_model extends CI_Model {

		public function __construct()
		{
			parent::__construct();
			$this->load->database();
			$this->load->helper('date');
			$this->load->library('user_agent');
		}

		/**
		 * Query rows from a table with optional filters, ordering, and limit.
		 */
		public function get($tableName, $what = array('*'), $condition = NULL, $orderBy = NULL, $limit = NULL)
		{
			if (empty($what) || ! is_array($what))
			{
				$what = array('*');
			}

			$this->db->select(implode(',', $what));
			if (is_array($condition) && ! empty($condition))
			{
				$this->db->where($condition);
			}
			if ($orderBy)
			{
				$this->db->order_by($orderBy);
			}
			if ($limit !== NULL)
			{
				$this->db->limit($limit);
			}

			$query = $this->db->get($tableName);
			return $query->result_array();
		}

		/**
		 * Insert a record with timestamp and client identification metadata.
		 */
		public function insert($tableName, $data)
		{
			$data['added_on'] = now();
			$data['identification'] = $this->input->ip_address() . ', ' . $this->agent->agent_string();
			return $this->db->insert($tableName, $data);
		}

		/**
		 * Update matching records in the given table.
		 */
		public function update($tableName, $data, $condition)
		{
			return $this->db->update($tableName, $data, $condition);
		}
	}
