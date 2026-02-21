<?php
class ControllerExtensionModulePcsync extends Controller {
	private $error = array();

	public function index() {
		$this->load->language('extension/module/pcsync');

		$this->document->setTitle($this->language->get('heading_title'));

		$this->load->model('extension/module/pcsync');

		if (($this->request->server['REQUEST_METHOD'] == 'POST') && $this->validate()) {
			$this->model_extension_module_pcsync->saveSettings($this->request->post);
			
			$this->session->data['success'] = $this->language->get('text_success');

			$this->response->redirect($this->url->link('extension/module/pcsync', 'user_token=' . $this->session->data['user_token'], true));
		}

		if (isset($this->error['warning'])) {
			$data['error_warning'] = $this->error['warning'];
		} else {
			$data['error_warning'] = '';
		}

		if (isset($this->session->data['success'])) {
			$data['success'] = $this->session->data['success'];
			unset($this->session->data['success']);
		} else {
			$data['success'] = '';
		}

		$data['breadcrumbs'] = array();

		$data['breadcrumbs'][] = array(
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'], true)
		);

		$data['breadcrumbs'][] = array(
			'text' => $this->language->get('text_extension'),
			'href' => $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=module', true)
		);

		$data['breadcrumbs'][] = array(
			'text' => $this->language->get('heading_title'),
			'href' => $this->url->link('extension/module/pcsync', 'user_token=' . $this->session->data['user_token'], true)
		);

		$data['action'] = $this->url->link('extension/module/pcsync', 'user_token=' . $this->session->data['user_token'], true);
		$data['cancel'] = $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=module', true);

		// Загружаем текущие настройки
		$settings = $this->model_extension_module_pcsync->getSettings();

		if (isset($this->request->post['status'])) {
			$data['status'] = $this->request->post['status'];
		} else {
			$data['status'] = isset($settings['status']) ? $settings['status'] : 0;
		}

		if (isset($this->request->post['category_ids'])) {
			$data['category_ids'] = $this->request->post['category_ids'];
		} else {
			$data['category_ids'] = isset($settings['category_ids']) ? $settings['category_ids'] : array();
		}

		if (isset($this->request->post['attribute_ids'])) {
			$data['attribute_ids'] = $this->request->post['attribute_ids'];
		} else {
			$data['attribute_ids'] = isset($settings['attribute_ids']) ? $settings['attribute_ids'] : array();
		}

		if (isset($this->request->post['component_category_ids'])) {
			$data['component_category_ids'] = $this->request->post['component_category_ids'];
		} else {
			$data['component_category_ids'] = isset($settings['component_category_ids']) ? $settings['component_category_ids'] : array();
		}

		if (isset($this->request->post['in_stock_quantity'])) {
			$data['in_stock_quantity'] = $this->request->post['in_stock_quantity'];
		} else {
			$data['in_stock_quantity'] = isset($settings['in_stock_quantity']) ? $settings['in_stock_quantity'] : 999;
		}

		if (isset($this->request->post['out_of_stock_quantity'])) {
			$data['out_of_stock_quantity'] = $this->request->post['out_of_stock_quantity'];
		} else {
			$data['out_of_stock_quantity'] = isset($settings['out_of_stock_quantity']) ? $settings['out_of_stock_quantity'] : 0;
		}

		if (isset($this->request->post['in_stock_action'])) {
			$data['in_stock_action'] = $this->request->post['in_stock_action'];
		} else {
			$data['in_stock_action'] = isset($settings['in_stock_action']) ? $settings['in_stock_action'] : 'quantity';
		}

		if (isset($this->request->post['out_of_stock_action'])) {
			$data['out_of_stock_action'] = $this->request->post['out_of_stock_action'];
		} else {
			$data['out_of_stock_action'] = isset($settings['out_of_stock_action']) ? $settings['out_of_stock_action'] : 'quantity';
		}

		if (isset($this->request->post['in_stock_status'])) {
			$data['in_stock_status'] = $this->request->post['in_stock_status'];
		} else {
			$data['in_stock_status'] = isset($settings['in_stock_status']) ? $settings['in_stock_status'] : 1;
		}

		if (isset($this->request->post['out_of_stock_status'])) {
			$data['out_of_stock_status'] = $this->request->post['out_of_stock_status'];
		} else {
			$data['out_of_stock_status'] = isset($settings['out_of_stock_status']) ? $settings['out_of_stock_status'] : 0;
		}

		if (isset($this->request->post['search_method'])) {
			$data['search_method'] = $this->request->post['search_method'];
		} else {
			$data['search_method'] = isset($settings['search_method']) ? $settings['search_method'] : 'exact';
		}

		if (isset($this->request->post['batch_size'])) {
			$data['batch_size'] = $this->request->post['batch_size'];
		} else {
			$data['batch_size'] = isset($settings['batch_size']) ? $settings['batch_size'] : 500;
		}

		// URL для autocomplete (стандартные маршруты OpenCart)
		$data['category_autocomplete'] = $this->url->link('catalog/category/autocomplete', 'user_token=' . $this->session->data['user_token'], true);
		$data['attribute_autocomplete'] = $this->url->link('catalog/attribute/autocomplete', 'user_token=' . $this->session->data['user_token'], true);

		// Выбранные категории/атрибуты с названиями для отображения в well
		$data['category_selected'] = $this->getCategoryNamesByIds(isset($data['category_ids']) ? $data['category_ids'] : array());
		$data['attribute_selected'] = $this->getAttributeNamesByIds(isset($data['attribute_ids']) ? $data['attribute_ids'] : array());
		$data['component_category_selected'] = $this->getCategoryNamesByIds(isset($data['component_category_ids']) ? $data['component_category_ids'] : array());

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('extension/module/pcsync', $data));
	}

	protected function validate() {
		if (!$this->user->hasPermission('modify', 'extension/module/pcsync')) {
			$this->error['warning'] = $this->language->get('error_permission');
		}

		return !$this->error;
	}

	/**
	 * Получить названия категорий по ID (для отображения выбранных в well).
	 */
	private function getCategoryNamesByIds($ids) {
		if (empty($ids) || !is_array($ids)) {
			return array();
		}
		$ids = array_map('intval', $ids);
		$ids = array_filter($ids);
		if (empty($ids)) {
			return array();
		}
		$query = $this->db->query("
			SELECT c.category_id, cd.name
			FROM " . DB_PREFIX . "category c
			LEFT JOIN " . DB_PREFIX . "category_description cd ON (c.category_id = cd.category_id AND cd.language_id = '" . (int)$this->config->get('config_language_id') . "')
			WHERE c.category_id IN (" . implode(',', $ids) . ")
		");
		$result = array();
		foreach ($query->rows as $row) {
			$result[(int)$row['category_id']] = $row['name'];
		}
		return $result;
	}

	/**
	 * Получить названия атрибутов по ID (для отображения выбранных в well).
	 */
	private function getAttributeNamesByIds($ids) {
		if (empty($ids) || !is_array($ids)) {
			return array();
		}
		$ids = array_map('intval', $ids);
		$ids = array_filter($ids);
		if (empty($ids)) {
			return array();
		}
		$query = $this->db->query("
			SELECT a.attribute_id, ad.name AS attribute_name, agd.name AS group_name
			FROM " . DB_PREFIX . "attribute a
			LEFT JOIN " . DB_PREFIX . "attribute_description ad ON (a.attribute_id = ad.attribute_id AND ad.language_id = '" . (int)$this->config->get('config_language_id') . "')
			LEFT JOIN " . DB_PREFIX . "attribute_group_description agd ON (a.attribute_group_id = agd.attribute_group_id AND agd.language_id = '" . (int)$this->config->get('config_language_id') . "')
			WHERE a.attribute_id IN (" . implode(',', $ids) . ")
		");
		$result = array();
		foreach ($query->rows as $row) {
			$result[(int)$row['attribute_id']] = ($row['group_name'] ? $row['group_name'] . ' > ' : '') . $row['attribute_name'];
		}
		return $result;
	}

	/**
	 * Получить все категории одним запросом (без рекурсии, экономия памяти при большом дереве).
	 * Оставлено на случай использования в других местах.
	 */
	private function getCategoriesFlat() {
		$query = $this->db->query("
			SELECT c.category_id, c.parent_id, cd.name
			FROM " . DB_PREFIX . "category c
			LEFT JOIN " . DB_PREFIX . "category_description cd ON (c.category_id = cd.category_id)
			WHERE cd.language_id = '" . (int)$this->config->get('config_language_id') . "'
			ORDER BY c.sort_order, cd.name
		");
		
		$by_id = array();
		$children = array();
		foreach ($query->rows as $row) {
			$id = (int)$row['category_id'];
			$pid = (int)$row['parent_id'];
			$by_id[$id] = $row['name'];
			$children[$pid][] = $id;
		}
		unset($query);
		
		// DFS по стеку без рекурсии: выводим в порядке дерева с отступами
		$sorted = array();
		$stack = array(array(0, -1));
		while (!empty($stack)) {
			$cur = array_pop($stack);
			$id = $cur[0];
			$level = $cur[1];
			if ($id > 0 && isset($by_id[$id])) {
				$sorted[] = array(
					'category_id' => $id,
					'name'        => str_repeat('&nbsp;&nbsp;&nbsp;&nbsp;', $level) . $by_id[$id],
					'level'       => $level
				);
			}
			if (isset($children[$id])) {
				$lev = $level + 1;
				foreach (array_reverse($children[$id]) as $cid) {
					$stack[] = array($cid, $lev);
				}
			}
		}
		return $sorted;
	}

	/**
	 * Получить все атрибуты одним запросом (экономия памяти при большом количестве атрибутов).
	 */
	private function getAttributes() {
		$query = $this->db->query("
			SELECT a.attribute_id, ad.name AS attribute_name, agd.name AS group_name
			FROM " . DB_PREFIX . "attribute a
			LEFT JOIN " . DB_PREFIX . "attribute_description ad ON (a.attribute_id = ad.attribute_id AND ad.language_id = '" . (int)$this->config->get('config_language_id') . "')
			LEFT JOIN " . DB_PREFIX . "attribute_group_description agd ON (a.attribute_group_id = agd.attribute_group_id AND agd.language_id = '" . (int)$this->config->get('config_language_id') . "')
			ORDER BY a.attribute_group_id, a.sort_order, ad.name
		");
		$attributes = array();
		foreach ($query->rows as $row) {
			$attributes[] = array(
				'attribute_id' => $row['attribute_id'],
				'name'         => ($row['group_name'] ? $row['group_name'] . ' > ' : '') . $row['attribute_name']
			);
		}
		return $attributes;
	}
}
