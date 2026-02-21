<?php
class ControllerExtensionModulePcsync extends Controller {
	
	/**
	 * Проверка наличия комплектующих и обновление количества компьютеров
	 * Вызывается через cron или напрямую по URL: index.php?route=extension/module/pcsync/checkAvailability
	 * Для безопасности можно добавить ключ: ?route=extension/module/pcsync/checkAvailability&key=YOUR_SECRET_KEY
	 */
	public function checkAvailability() {
		// Опциональная проверка ключа безопасности (раскомментируйте при необходимости)
		/*
		$secret_key = 'YOUR_SECRET_KEY_HERE'; // Измените на свой секретный ключ
		if (isset($this->request->get['key']) && $this->request->get['key'] !== $secret_key) {
			$this->response->addHeader('Content-Type: application/json');
			$this->response->setOutput(json_encode(array('error' => 'Invalid key')));
			return;
		}
		*/
		
		$this->load->model('extension/module/pcsync');
		
		// Получаем настройки из БД
		$settings = $this->model_extension_module_pcsync->getSettings();
		
		// Проверяем, включен ли модуль
		if (!$settings['status']) {
			if (isset($this->request->get['route']) && strpos($this->request->get['route'], 'pcsync') !== false) {
				$this->response->addHeader('Content-Type: application/json');
				$this->response->setOutput(json_encode(array(
					'success' => false,
					'error' => 'Module is disabled'
				)));
			}
			return;
		}
		
		// Выполняем проверку наличия
		$result = $this->model_extension_module_pcsync->checkAvailabilityBatch($settings);
		
		// Логирование результатов
		$this->log->write('PC Sync: Проверено ' . $result['total'] . ' компьютеров. Обновлено: ' . $result['updated'] . '. В наличии: ' . $result['in_stock'] . '. Нет в наличии: ' . $result['out_of_stock']);
		
		// Если вызвано через URL, возвращаем JSON ответ
		if (isset($this->request->get['route']) && strpos($this->request->get['route'], 'pcsync') !== false) {
			$this->response->addHeader('Content-Type: application/json');
			$this->response->setOutput(json_encode(array(
				'success' => true,
				'updated' => $result['updated'],
				'total' => $result['total'],
				'in_stock' => $result['in_stock'],
				'out_of_stock' => $result['out_of_stock'],
				'errors' => $result['errors']
			)));
		}
	}
}
