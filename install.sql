-- Таблица настроек модуля PC Sync
CREATE TABLE IF NOT EXISTS `oc_pcsync_settings` (
  `id` int(11) NOT NULL DEFAULT '1',
  `status` tinyint(1) NOT NULL DEFAULT '0',
  `category_ids` text NOT NULL,
  `attribute_ids` text NOT NULL,
  `component_category_ids` text NOT NULL,
  `in_stock_quantity` int(11) NOT NULL DEFAULT '999',
  `out_of_stock_quantity` int(11) NOT NULL DEFAULT '0',
  `in_stock_action` varchar(20) NOT NULL DEFAULT 'quantity',
  `out_of_stock_action` varchar(20) NOT NULL DEFAULT 'quantity',
  `in_stock_status` tinyint(1) NOT NULL DEFAULT '1',
  `out_of_stock_status` tinyint(1) NOT NULL DEFAULT '0',
  `search_method` varchar(20) NOT NULL DEFAULT 'exact',
  `batch_size` int(11) NOT NULL DEFAULT '500',
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

-- Вставка настроек по умолчанию
INSERT INTO `oc_pcsync_settings` 
(`id`, `status`, `category_ids`, `attribute_ids`, `component_category_ids`, `in_stock_quantity`, `out_of_stock_quantity`, 
 `in_stock_action`, `out_of_stock_action`, `in_stock_status`, `out_of_stock_status`, `search_method`, `batch_size`)
VALUES 
(1, 0, '[89]', '[]', '[]', 999, 0, 'quantity', 'quantity', 1, 0, 'exact', 500)
ON DUPLICATE KEY UPDATE `id`=`id`;
