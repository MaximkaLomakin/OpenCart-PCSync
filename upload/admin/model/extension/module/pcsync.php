<?php
class ModelExtensionModulePcsync extends Model {
	
	/**
	 * Получить настройки модуля
	 * @return array Настройки модуля
	 */
	public function getSettings() {
		$query = $this->db->query("
			SELECT * FROM " . DB_PREFIX . "pcsync_settings 
			WHERE id = 1
		");
		
		if ($query->num_rows) {
			$settings = $query->row;
			$settings['category_ids'] = !empty($settings['category_ids']) ? json_decode($settings['category_ids'], true) : array();
			$settings['attribute_ids'] = !empty($settings['attribute_ids']) ? json_decode($settings['attribute_ids'], true) : array();
			$settings['component_category_ids'] = !empty($settings['component_category_ids']) ? json_decode($settings['component_category_ids'], true) : array();
			return $settings;
		}
		
		// Возвращаем настройки по умолчанию
		return array(
			'status' => 0,
			'category_ids' => array(89),
			'attribute_ids' => array(),
			'component_category_ids' => array(),
			'in_stock_quantity' => 999,
			'out_of_stock_quantity' => 0,
			'in_stock_action' => 'quantity',
			'out_of_stock_action' => 'quantity',
			'in_stock_status' => 1,
			'out_of_stock_status' => 0,
			'search_method' => 'exact',
			'batch_size' => 500
		);
	}
	
	/**
	 * Сохранить настройки модуля
	 * @param array $data Данные настроек
	 */
	public function saveSettings($data) {
		$category_ids = isset($data['category_ids']) ? json_encode($data['category_ids']) : json_encode(array());
		$attribute_ids = isset($data['attribute_ids']) ? json_encode($data['attribute_ids']) : json_encode(array());
		$component_category_ids = isset($data['component_category_ids']) ? json_encode($data['component_category_ids']) : json_encode(array());
		
		$this->db->query("
			INSERT INTO " . DB_PREFIX . "pcsync_settings 
			(id, status, category_ids, attribute_ids, component_category_ids, in_stock_quantity, out_of_stock_quantity, 
			 in_stock_action, out_of_stock_action, in_stock_status, out_of_stock_status, search_method, batch_size)
			VALUES (1, '" . (int)$data['status'] . "', '" . $this->db->escape($category_ids) . "', 
				'" . $this->db->escape($attribute_ids) . "', '" . $this->db->escape($component_category_ids) . "',
				'" . (int)$data['in_stock_quantity'] . "', '" . (int)$data['out_of_stock_quantity'] . "',
				'" . $this->db->escape($data['in_stock_action']) . "', '" . $this->db->escape($data['out_of_stock_action']) . "',
				'" . (int)$data['in_stock_status'] . "', '" . (int)$data['out_of_stock_status'] . "',
				'" . $this->db->escape($data['search_method']) . "', '" . (int)$data['batch_size'] . "')
			ON DUPLICATE KEY UPDATE
				status = '" . (int)$data['status'] . "',
				category_ids = '" . $this->db->escape($category_ids) . "',
				attribute_ids = '" . $this->db->escape($attribute_ids) . "',
				component_category_ids = '" . $this->db->escape($component_category_ids) . "',
				in_stock_quantity = '" . (int)$data['in_stock_quantity'] . "',
				out_of_stock_quantity = '" . (int)$data['out_of_stock_quantity'] . "',
				in_stock_action = '" . $this->db->escape($data['in_stock_action']) . "',
				out_of_stock_action = '" . $this->db->escape($data['out_of_stock_action']) . "',
				in_stock_status = '" . (int)$data['in_stock_status'] . "',
				out_of_stock_status = '" . (int)$data['out_of_stock_status'] . "',
				search_method = '" . $this->db->escape($data['search_method']) . "',
				batch_size = '" . (int)$data['batch_size'] . "'
		");
	}
}
