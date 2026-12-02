-- ============================================================================
-- Migración: Carrusel Multimedia (Fotos/Videos) y Productos Recomendados
-- Fecha: 2026-12-02
-- Compatible con MySQL 8 / MariaDB (Hostinger Premium + XAMPP)
-- ============================================================================

CREATE TABLE IF NOT EXISTS `media_asset` (
  `media_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT COMMENT 'Llave primaria del recurso multimedia.',
  `media_type` enum('IMAGE','VIDEO') NOT NULL COMMENT 'Tipo de medio: imagen o video.',
  `source_type` enum('LOCAL_UPLOAD','EXTERNAL_URL') NOT NULL DEFAULT 'LOCAL_UPLOAD' COMMENT 'Origen físico local o URL externa (Drive, YouTube, Vimeo, Cloudinary).',
  `url_or_path` varchar(500) NOT NULL COMMENT 'Ruta relativa en storage o URL externa completa.',
  `thumbnail_path` varchar(500) DEFAULT NULL COMMENT 'Miniatura/poster (obligatoria para videos locales o vista previa rápida).',
  `mime_type` varchar(100) DEFAULT NULL COMMENT 'MIME real validado por finfo (ej. image/webp, video/mp4).',
  `file_size_bytes` int(10) unsigned DEFAULT NULL COMMENT 'Peso del archivo en bytes si es subida local.',
  `duration_seconds` smallint(5) unsigned DEFAULT NULL COMMENT 'Duración aproximada en segundos para videos.',
  `caption` varchar(255) DEFAULT NULL COMMENT 'Pie de foto o descripción breve opcional.',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`media_id`),
  KEY `idx_media_type_source` (`media_type`, `source_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Catálogo maestro de fotos y videos para servicios y productos.';

CREATE TABLE IF NOT EXISTS `service_media` (
  `service_media_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `service_id` int(10) unsigned NOT NULL COMMENT 'FK estricta a service.service_id (INT UNSIGNED).',
  `media_id` bigint(20) unsigned NOT NULL COMMENT 'FK estricta a media_asset.media_id.',
  `display_order` smallint(5) unsigned NOT NULL DEFAULT 0 COMMENT 'Posición dentro del carrusel (0, 1, 2...).',
  `is_cover` tinyint(1) NOT NULL DEFAULT 0 COMMENT '1 = Portada principal mostrada en la tarjeta del catálogo.',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`service_media_id`),
  UNIQUE KEY `uq_service_media` (`service_id`, `media_id`),
  KEY `idx_service_media_order` (`service_id`, `display_order`),
  KEY `idx_service_media_cover` (`service_id`, `is_cover`),
  CONSTRAINT `fk_sm_service` FOREIGN KEY (`service_id`) REFERENCES `service` (`service_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_sm_media` FOREIGN KEY (`media_id`) REFERENCES `media_asset` (`media_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Tabla puente entre servicios y sus fotos/videos de carrusel.';

CREATE TABLE IF NOT EXISTS `product_media` (
  `product_media_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `product_id` int(11) NOT NULL COMMENT 'FK estricta a product.id (INT con signo).',
  `media_id` bigint(20) unsigned NOT NULL COMMENT 'FK estricta a media_asset.media_id.',
  `display_order` smallint(5) unsigned NOT NULL DEFAULT 0 COMMENT 'Posición dentro del carrusel (0, 1, 2...).',
  `is_cover` tinyint(1) NOT NULL DEFAULT 0 COMMENT '1 = Portada principal mostrada en la tarjeta del producto.',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`product_media_id`),
  UNIQUE KEY `uq_product_media` (`product_id`, `media_id`),
  KEY `idx_product_media_order` (`product_id`, `display_order`),
  KEY `idx_product_media_cover` (`product_id`, `is_cover`),
  CONSTRAINT `fk_pm_product` FOREIGN KEY (`product_id`) REFERENCES `product` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pm_media` FOREIGN KEY (`media_id`) REFERENCES `media_asset` (`media_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Tabla puente entre productos de inventario y sus fotos/videos de carrusel.';

CREATE TABLE IF NOT EXISTS `service_recommended_product` (
  `recommendation_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `service_id` int(10) unsigned NOT NULL COMMENT 'Servicio al que se recomienda el producto.',
  `product_id` int(11) NOT NULL COMMENT 'Producto recomendado (match exacto con product.id INT).',
  `usage_moment` enum('BEFORE','AFTER','BOTH') NOT NULL DEFAULT 'AFTER' COMMENT 'Momento recomendado de uso respecto al servicio.',
  `times_purchased` int(10) unsigned NOT NULL DEFAULT 0 COMMENT 'Contador acumulado de compras asociadas al servicio.',
  `display_order` smallint(5) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`recommendation_id`),
  UNIQUE KEY `uq_service_rec_product` (`service_id`, `product_id`),
  KEY `idx_srp_service_order` (`service_id`, `display_order`, `times_purchased`),
  CONSTRAINT `fk_srp_service` FOREIGN KEY (`service_id`) REFERENCES `service` (`service_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_srp_product` FOREIGN KEY (`product_id`) REFERENCES `product` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Productos recomendados para antes/después de un servicio y ranking de los más comprados.';
