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
			'in_stock_action' => 'quantity', // quantity, status, both
			'out_of_stock_action' => 'quantity', // quantity, status, both
			'in_stock_status' => 1,
			'out_of_stock_status' => 0,
			'search_method' => 'exact', // exact, ends_with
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
	
	/**
	 * Получить все товары из указанных категорий (оптимизировано для больших объемов)
	 * @param array $category_ids Массив ID категорий
	 * @param int $offset Смещение
	 * @param int $limit Лимит
	 * @return array Массив товаров
	 */
	public function getProductsByCategories($category_ids, $offset = 0, $limit = 500) {
		if (empty($category_ids)) {
			return array();
		}
		
		$category_ids_str = implode(',', array_map('intval', $category_ids));
		$language_id = (int)$this->config->get('config_language_id');
		
		// Не фильтруем по status — обрабатываем и отключённые товары, чтобы включать их обратно при появлении комплектующих
		$query = $this->db->query("
			SELECT DISTINCT p.product_id, pd.name, p.quantity, p.status
			FROM " . DB_PREFIX . "product p
			INNER JOIN " . DB_PREFIX . "product_description pd ON (p.product_id = pd.product_id AND pd.language_id = '" . $language_id . "')
			INNER JOIN " . DB_PREFIX . "product_to_category p2c ON (p.product_id = p2c.product_id)
			WHERE p2c.category_id IN (" . $category_ids_str . ")
			ORDER BY p.product_id
			LIMIT " . (int)$offset . ", " . (int)$limit . "
		");
		
		return $query->rows;
	}
	
	/**
	 * Получить количество товаров в категориях
	 * @param array $category_ids Массив ID категорий
	 * @return int Количество товаров
	 */
	public function getProductsCountByCategories($category_ids) {
		if (empty($category_ids)) {
			return 0;
		}
		
		$category_ids_str = implode(',', array_map('intval', $category_ids));
		
		// Не фильтруем по status — считаем все товары категории для возможности повторного включения
		$query = $this->db->query("
			SELECT COUNT(DISTINCT p.product_id) as total
			FROM " . DB_PREFIX . "product p
			INNER JOIN " . DB_PREFIX . "product_to_category p2c ON (p.product_id = p2c.product_id)
			WHERE p2c.category_id IN (" . $category_ids_str . ")
		");
		
		return (int)$query->row['total'];
	}
	
	/**
	 * Получить атрибуты товаров батчами (оптимизировано)
	 * @param array $product_ids Массив ID товаров
	 * @param array $attribute_ids Массив ID атрибутов для фильтрации
	 * @return array Массив атрибутов сгруппированных по product_id
	 */
	public function getProductsAttributesBatch($product_ids, $attribute_ids = array()) {
		if (empty($product_ids)) {
			return array();
		}
		// Если список атрибутов пуст — не проверяем никакие атрибуты
		if (empty($attribute_ids)) {
			$result = array();
			foreach ($product_ids as $pid) {
				$result[$pid] = array();
			}
			return $result;
		}
		
		$product_ids_str = implode(',', array_map('intval', $product_ids));
		$language_id = (int)$this->config->get('config_language_id');
		$attribute_ids_str = implode(',', array_map('intval', $attribute_ids));
		
		$sql = "
			SELECT pa.product_id, pa.attribute_id, pa.text, ad.name as attribute_name
			FROM " . DB_PREFIX . "product_attribute pa
			LEFT JOIN " . DB_PREFIX . "attribute_description ad ON (pa.attribute_id = ad.attribute_id AND ad.language_id = '" . $language_id . "')
			WHERE pa.product_id IN (" . $product_ids_str . ")
			AND pa.text != '-'
			AND pa.attribute_id IN (" . $attribute_ids_str . ")
			AND pa.text != ''
			AND pa.text IS NOT NULL
		";
		
		$query = $this->db->query($sql);
		
		$result = array();
		foreach ($query->rows as $row) {
			$result[$row['product_id']][] = $row;
		}
		
		return $result;
	}
	
	/**
	 * Получить товары комплектующих из категорий (оптимизировано)
	 * @param array $component_category_ids Массив ID категорий комплектующих
	 * @return array Массив товаров с названиями и количеством
	 */
	public function getComponentProducts($component_category_ids) {
		if (empty($component_category_ids)) {
			return array();
		}
		
		$category_ids_str = implode(',', array_map('intval', $component_category_ids));
		$language_id = (int)$this->config->get('config_language_id');
		
		// Получаем товары с количеством
		$query = $this->db->query("
			SELECT DISTINCT p.product_id, p.quantity, p.status
			FROM " . DB_PREFIX . "product_to_category pc
			INNER JOIN " . DB_PREFIX . "product p ON pc.product_id = p.product_id
			WHERE pc.category_id IN (" . $category_ids_str . ")
			AND p.status = '1'
		");
		
		$products = array();
		$product_ids = array();
		foreach ($query->rows as $row) {
			$products[$row['product_id']] = array(
				'quantity' => (int)$row['quantity'],
				'status' => (int)$row['status']
			);
			$product_ids[] = $row['product_id'];
		}
		
		if (empty($product_ids)) {
			return array();
		}
		
		// Получаем названия товаров
		$product_ids_str = implode(',', array_map('intval', $product_ids));
		$names_query = $this->db->query("
			SELECT product_id, name
			FROM " . DB_PREFIX . "product_description
			WHERE product_id IN (" . $product_ids_str . ")
			AND language_id = '" . $language_id . "'
		");
		
		$result = array();
		foreach ($names_query->rows as $row) {
			if (!empty($row['name'])) {
				$name_lower = mb_strtolower(trim($row['name']));
				if (!isset($result[$name_lower])) {
					$result[$name_lower] = array(
						'quantity' => 0,
						'product_ids' => array()
					);
				}
				$result[$name_lower]['quantity'] += $products[$row['product_id']]['quantity'];
				$result[$name_lower]['product_ids'][] = $row['product_id'];
			}
		}
		
		return $result;
	}
	
	/**
	 * Проверить наличие комплектующего по названию
	 * @param string $component_name Название комплектующего
	 * @param array $component_products Массив товаров комплектующих
	 * @param string $search_method Метод поиска (exact, ends_with)
	 * @return array|false Данные товара или false если не найден
	 */
	public function findComponentProduct($component_name, $component_products, $search_method = 'exact') {
		if (empty($component_name) || empty($component_products)) {
			return false;
		}
		
		$search_text = mb_strtolower(trim($component_name));
		
		if ($search_method == 'exact') {
			// Точное совпадение
			if (isset($component_products[$search_text])) {
				return $component_products[$search_text];
			}
		} elseif ($search_method == 'ends_with') {
			// Поиск по окончанию названия (как в export_import.php)
			$search_length = mb_strlen($search_text);
			foreach ($component_products as $product_name => $product_data) {
				if (mb_substr($product_name, -$search_length) === $search_text) {
					return $product_data;
				}
			}
		}
		
		return false;
	}
	
	/**
	 * Обновить товар (количество и/или статус)
	 * @param int $product_id ID товара
	 * @param array $data Данные для обновления (quantity, status)
	 */
	public function updateProduct($product_id, $data) {
		$updates = array();
		
		if (isset($data['quantity'])) {
			$updates[] = "quantity = '" . (int)$data['quantity'] . "'";
		}
		
		if (isset($data['status'])) {
			$updates[] = "status = '" . (int)$data['status'] . "'";
		}
		
		if (!empty($updates)) {
			$this->db->query("
				UPDATE " . DB_PREFIX . "product 
				SET " . implode(', ', $updates) . "
				WHERE product_id = '" . (int)$product_id . "'
			");
			
			// Очищаем кеш товара
			if (isset($this->cache)) {
				$this->cache->delete('product');
			}
		}
	}
	
	/**
	 * Основная функция проверки наличия комплектующих (оптимизированная для больших объемов)
	 * @param array $settings Настройки модуля
	 * @return array Результаты проверки
	 */
	public function checkAvailabilityBatch($settings) {
		$result = array(
			'total' => 0,
			'updated' => 0,
			'in_stock' => 0,
			'out_of_stock' => 0,
			'errors' => array()
		);
		
		if (empty($settings['category_ids']) || empty($settings['component_category_ids'])) {
			$result['errors'][] = 'Categories not configured';
			return $result;
		}
		
		// Получаем товары комплектующих один раз
		$component_products = $this->getComponentProducts($settings['component_category_ids']);
		
		if (empty($component_products)) {
			$result['errors'][] = 'No component products found';
			return $result;
		}
		
		// Получаем общее количество компьютеров
		$total_count = $this->getProductsCountByCategories($settings['category_ids']);
		$result['total'] = $total_count;
		
		$batch_size = isset($settings['batch_size']) ? (int)$settings['batch_size'] : 500;
		$offset = 0;
		$updated_count = 0;
		$in_stock_count = 0;
		$out_of_stock_count = 0;
		
		// Обрабатываем батчами
		while ($offset < $total_count) {
			// Получаем батч компьютеров
			$computers = $this->getProductsByCategories($settings['category_ids'], $offset, $batch_size);
			
			if (empty($computers)) {
				break;
			}
			
			$computer_ids = array_column($computers, 'product_id');
			
			// Получаем атрибуты для всех компьютеров батча одним запросом
			$attributes = $this->getProductsAttributesBatch($computer_ids, $settings['attribute_ids']);
			
			// Обрабатываем каждый компьютер
			foreach ($computers as $computer) {
				$product_id = $computer['product_id'];
				$computer_attributes = isset($attributes[$product_id]) ? $attributes[$product_id] : array();
				
				if (empty($computer_attributes)) {
					continue; // Пропускаем компьютеры без атрибутов
				}
				
				// Проверяем наличие всех комплектующих
				$all_in_stock = true;
				$missing_components = array();
				
				foreach ($computer_attributes as $attribute) {
					$component_name = trim($attribute['text']);
					// Пустое или "-" — комплектующая необязательна, товар можно оставить включённым
					if ($component_name === '' || $component_name === '-') {
					
						continue;
					}
					// Ищем товар комплектующего
					$component_product = $this->findComponentProduct(
						$component_name, 
						$component_products, 
						$settings['search_method']
					);
					
					if (!$component_product || $component_product['quantity'] <= 0) {
						$all_in_stock = false;
						$missing_components[] = $component_name;
					}
				}
				
				// Определяем действия для обновления
				$update_data = array();
				
				if ($all_in_stock) {
					$in_stock_count++;
					
					// Действия при наличии всех комплектующих
					if ($settings['in_stock_action'] == 'quantity' || $settings['in_stock_action'] == 'both') {
						if ($computer['quantity'] != $settings['in_stock_quantity']) {
							$update_data['quantity'] = $settings['in_stock_quantity'];
						}
					}
					
					if ($settings['in_stock_action'] == 'status' || $settings['in_stock_action'] == 'both') {
						if ($computer['status'] != $settings['in_stock_status']) {
							$update_data['status'] = $settings['in_stock_status'];
						}
					}
				} else {
					$out_of_stock_count++;
					
					// Действия при отсутствии комплектующих
					if ($settings['out_of_stock_action'] == 'quantity' || $settings['out_of_stock_action'] == 'both') {
						if ($computer['quantity'] != $settings['out_of_stock_quantity']) {
							$update_data['quantity'] = $settings['out_of_stock_quantity'];
						}
					}
					
					if ($settings['out_of_stock_action'] == 'status' || $settings['out_of_stock_action'] == 'both') {
						if ($computer['status'] != $settings['out_of_stock_status']) {
							$update_data['status'] = $settings['out_of_stock_status'];
						}
					}
				}
				
				// Обновляем товар если есть изменения
				if (!empty($update_data)) {
					$this->updateProduct($product_id, $update_data);
					$updated_count++;
				}
			}
			
			$offset += $batch_size;
		}
		
		$result['updated'] = $updated_count;
		$result['in_stock'] = $in_stock_count;
		$result['out_of_stock'] = $out_of_stock_count;
		
		return $result;
	}
}
