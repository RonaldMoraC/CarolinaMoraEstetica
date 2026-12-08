-- --------------------------------------------------------
-- Host:                         127.0.0.1
-- Versión del servidor:         10.11.19-MariaDB - MariaDB Server
-- SO del servidor:              Win64
-- HeidiSQL Versión:             12.13.0.7147
-- --------------------------------------------------------

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET NAMES utf8 */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;


-- Volcando estructura de base de datos para estetica_carolinamora
CREATE DATABASE IF NOT EXISTS `estetica_carolinamora` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci */;
USE `estetica_carolinamora`;

-- Volcando estructura para tabla estetica_carolinamora.appointment
CREATE TABLE IF NOT EXISTS `appointment` (
  `appointment_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT COMMENT 'Llave primaria transaccional del registro de la cita.',
  `client_profile_id` bigint(20) unsigned NOT NULL COMMENT 'Llave foránea que conecta la cita con el perfil del cliente receptor.',
  `professional_profile_id` bigint(20) unsigned NOT NULL COMMENT 'Llave foránea que conecta con el especialista asignado.',
  `service_id` int(10) unsigned DEFAULT NULL COMMENT 'FK al servicio agendado (1 cita = 1 servicio).',
  `branch_id` int(10) unsigned NOT NULL COMMENT 'Llave foránea que establece el establecimiento físico de la reserva.',
  `promotion_id` int(10) unsigned DEFAULT NULL COMMENT 'Llave foránea opcional que vincula la campaña de descuento aplicada.',
  `scheduled_timestamp` timestamp NOT NULL DEFAULT current_timestamp() COMMENT 'Fecha y hora exacta pactada para el inicio de la atención.',
  `estimated_end_timestamp` timestamp NOT NULL COMMENT 'Fecha y hora calculada de la finalización total.',
  `status_id` tinyint(3) unsigned NOT NULL DEFAULT 1 COMMENT 'FK al catálogo configurable de estados de la cita.',
  `total_price` decimal(10,2) NOT NULL COMMENT 'Suma total de los precios base antes de descuentos.',
  `final_price` decimal(10,2) NOT NULL COMMENT 'Importe neto final a cobrar tras promociones y cupones.',
  `notes` text DEFAULT NULL COMMENT 'Anotaciones puntuales, observaciones especiales o indicaciones específicas.',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() COMMENT 'Timestamp de creación del ticket de la reserva.',
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp() COMMENT 'Timestamp del último cambio físico del estado o metadatos.',
  PRIMARY KEY (`appointment_id`),
  KEY `fk_appointment_branch` (`branch_id`),
  KEY `fk_appointment_promotion` (`promotion_id`),
  KEY `idx_appointment_client_history` (`client_profile_id`,`scheduled_timestamp`),
  KEY `fk_appointment_service` (`service_id`),
  KEY `fk_appointment_status` (`status_id`),
  KEY `idx_appointment_concurrency` (`professional_profile_id`,`scheduled_timestamp`,`estimated_end_timestamp`,`status_id`),
  CONSTRAINT `fk_appointment_branch` FOREIGN KEY (`branch_id`) REFERENCES `branch` (`branch_id`),
  CONSTRAINT `fk_appointment_client` FOREIGN KEY (`client_profile_id`) REFERENCES `client_profile` (`client_profile_id`),
  CONSTRAINT `fk_appointment_professional` FOREIGN KEY (`professional_profile_id`) REFERENCES `professional_profile` (`professional_profile_id`),
  CONSTRAINT `fk_appointment_promotion` FOREIGN KEY (`promotion_id`) REFERENCES `promotion` (`promotion_id`),
  CONSTRAINT `fk_appointment_service` FOREIGN KEY (`service_id`) REFERENCES `service` (`service_id`),
  CONSTRAINT `fk_appointment_status` FOREIGN KEY (`status_id`) REFERENCES `appointment_status` (`status_id`),
  CONSTRAINT `chk_appointment_time` CHECK (`estimated_end_timestamp` > `scheduled_timestamp`),
  CONSTRAINT `chk_appointment_prices` CHECK (`final_price` <= `total_price` and `final_price` >= 0.00)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Eje central transaccional del negocio. Coordina ventanas temporales entre clientes, sucursales y el staff.';

-- Volcando datos para la tabla estetica_carolinamora.appointment: ~0 rows (aproximadamente)
INSERT IGNORE INTO `appointment` (`appointment_id`, `client_profile_id`, `professional_profile_id`, `service_id`, `branch_id`, `promotion_id`, `scheduled_timestamp`, `estimated_end_timestamp`, `status_id`, `total_price`, `final_price`, `notes`, `created_at`, `updated_at`) VALUES
	(1, 13, 1, 9, 1, NULL, '2026-12-07 14:00:00', '2026-12-07 17:05:00', 2, 0.00, 0.00, NULL, '2026-12-05 21:59:32', '2026-12-05 21:59:32'),
	(2, 12, 1, 5, 1, NULL, '2026-12-07 17:30:00', '2026-12-07 18:30:00', 1, 1.00, 1.00, NULL, '2026-12-06 23:12:00', '2026-12-06 23:12:00');

-- Volcando estructura para tabla estetica_carolinamora.appointment_history
CREATE TABLE IF NOT EXISTS `appointment_history` (
  `history_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT COMMENT 'Llave primaria secuencial del historial de auditoría de la cita.',
  `appointment_id` bigint(20) unsigned NOT NULL COMMENT 'Llave foránea vinculada a la cita auditada.',
  `changed_by_user_id` bigint(20) unsigned NOT NULL COMMENT 'Llave foránea vinculada al usuario responsable que gatilló el cambio de estado.',
  `previous_status_id` tinyint(3) unsigned DEFAULT NULL,
  `new_status_id` tinyint(3) unsigned NOT NULL COMMENT 'Nuevo estado consolidado en la cita.',
  `change_reason` varchar(255) DEFAULT NULL COMMENT 'Explicación del operador o sistema sobre la transición.',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() COMMENT 'Fecha y hora exacta del cambio de estado.',
  PRIMARY KEY (`history_id`),
  KEY `fk_app_hist_user` (`changed_by_user_id`),
  KEY `idx_app_history_lookup` (`appointment_id`,`created_at`),
  KEY `fk_app_hist_prev_status` (`previous_status_id`),
  KEY `fk_app_hist_new_status` (`new_status_id`),
  CONSTRAINT `fk_app_hist_appointment` FOREIGN KEY (`appointment_id`) REFERENCES `appointment` (`appointment_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_app_hist_new_status` FOREIGN KEY (`new_status_id`) REFERENCES `appointment_status` (`status_id`),
  CONSTRAINT `fk_app_hist_prev_status` FOREIGN KEY (`previous_status_id`) REFERENCES `appointment_status` (`status_id`),
  CONSTRAINT `fk_app_hist_user` FOREIGN KEY (`changed_by_user_id`) REFERENCES `user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Bitácora inmutable de auditoría para el ciclo de vida de la reserva.';

-- Volcando datos para la tabla estetica_carolinamora.appointment_history: ~0 rows (aproximadamente)

-- Volcando estructura para tabla estetica_carolinamora.appointment_product
CREATE TABLE IF NOT EXISTS `appointment_product` (
  `appointment_product_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `appointment_id` bigint(20) unsigned NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` decimal(10,2) NOT NULL DEFAULT 1.00,
  `unit_price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `discount_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `tax_rate` decimal(5,2) NOT NULL DEFAULT 19.00 COMMENT 'IVA % (Colombia 19%)',
  `tax_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `line_total` decimal(12,2) NOT NULL DEFAULT 0.00 COMMENT '(unit_price * quantity) - discount + tax',
  `supplied_by_professional_id` bigint(20) unsigned NOT NULL COMMENT 'Especialista que suministró el producto',
  `notes` varchar(500) DEFAULT NULL COMMENT 'Notas del especialista sobre el suministro',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`appointment_product_id`),
  KEY `fk_ap_appointment` (`appointment_id`),
  KEY `fk_ap_product` (`product_id`),
  KEY `fk_ap_professional` (`supplied_by_professional_id`),
  KEY `idx_ap_timeline` (`appointment_id`,`created_at`),
  CONSTRAINT `fk_appointment_product_appointment` FOREIGN KEY (`appointment_id`) REFERENCES `appointment` (`appointment_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_appointment_product_product` FOREIGN KEY (`product_id`) REFERENCES `product` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_appointment_product_professional` FOREIGN KEY (`supplied_by_professional_id`) REFERENCES `professional_profile` (`professional_profile_id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Productos suministrados al cliente durante la cita (solo estado IN_PROGRESS)';

-- Volcando datos para la tabla estetica_carolinamora.appointment_product: ~0 rows (aproximadamente)

-- Volcando estructura para tabla estetica_carolinamora.appointment_service
CREATE TABLE IF NOT EXISTS `appointment_service` (
  `appointment_service_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT COMMENT 'Llave primaria secuencial.',
  `appointment_id` bigint(20) unsigned NOT NULL COMMENT 'FK a appointment.appointment_id.',
  `service_id` int(10) unsigned NOT NULL COMMENT 'FK a service.service_id.',
  `service_order` tinyint(3) unsigned NOT NULL DEFAULT 1 COMMENT 'Orden de ejecución del servicio dentro de la cita.',
  `base_price_at_booking` decimal(10,2) NOT NULL COMMENT 'Precio base del servicio al momento de la reserva (histórico).',
  `duration_minutes_at_booking` int(10) unsigned NOT NULL COMMENT 'Duración del servicio al momento de la reserva (histórico).',
  `cleanup_margin_at_booking` int(10) unsigned NOT NULL DEFAULT 0 COMMENT 'Margen de limpieza al momento de la reserva (histórico).',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() COMMENT 'Fecha de creación del vínculo.',
  PRIMARY KEY (`appointment_service_id`),
  UNIQUE KEY `uq_appointment_service` (`appointment_id`,`service_id`),
  KEY `fk_appt_serv_appointment` (`appointment_id`),
  KEY `fk_appt_serv_service` (`service_id`),
  CONSTRAINT `fk_appt_serv_appointment` FOREIGN KEY (`appointment_id`) REFERENCES `appointment` (`appointment_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_appt_serv_service` FOREIGN KEY (`service_id`) REFERENCES `service` (`service_id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Tabla de unión N:M entre citas y servicios. Permite múltiples servicios en una misma cita con precios y duraciones históricas.';

-- Volcando datos para la tabla estetica_carolinamora.appointment_service: ~2 rows (aproximadamente)
INSERT IGNORE INTO `appointment_service` (`appointment_service_id`, `appointment_id`, `service_id`, `service_order`, `base_price_at_booking`, `duration_minutes_at_booking`, `cleanup_margin_at_booking`, `created_at`) VALUES
	(1, 1, 9, 1, 0.00, 120, 20, '2026-12-05 21:59:32'),
	(2, 1, 4, 2, 0.00, 45, 15, '2026-12-05 21:59:32'),
	(3, 2, 5, 1, 1.00, 60, 15, '2026-12-06 23:12:00');

-- Volcando estructura para tabla estetica_carolinamora.appointment_service_extra
CREATE TABLE IF NOT EXISTS `appointment_service_extra` (
  `appointment_service_extra_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `appointment_id` bigint(20) unsigned NOT NULL,
  `service_id` int(10) unsigned NOT NULL,
  `professional_profile_id` bigint(20) unsigned NOT NULL COMMENT 'Especialista que ejecuta el servicio',
  `status` enum('PENDING','IN_PROGRESS','COMPLETED','CANCELLED') NOT NULL DEFAULT 'PENDING',
  `unit_price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `discount_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `tax_rate` decimal(5,2) NOT NULL DEFAULT 19.00 COMMENT 'IVA % (Colombia 19%)',
  `tax_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `line_total` decimal(12,2) NOT NULL DEFAULT 0.00 COMMENT '(unit_price * 1) - discount + tax',
  `notes` varchar(500) DEFAULT NULL COMMENT 'Notas del especialista',
  `started_at` datetime DEFAULT NULL COMMENT 'Cuando el especialista inicia el servicio',
  `completed_at` datetime DEFAULT NULL COMMENT 'Cuando el especialista termina el servicio',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`appointment_service_extra_id`),
  KEY `fk_ase_appointment` (`appointment_id`),
  KEY `fk_ase_service` (`service_id`),
  KEY `fk_ase_professional` (`professional_profile_id`),
  KEY `idx_ase_status` (`appointment_id`,`status`),
  KEY `idx_ase_timeline` (`appointment_id`,`created_at`),
  CONSTRAINT `fk_appointment_service_extra_appointment` FOREIGN KEY (`appointment_id`) REFERENCES `appointment` (`appointment_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_appointment_service_extra_professional` FOREIGN KEY (`professional_profile_id`) REFERENCES `professional_profile` (`professional_profile_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_appointment_service_extra_service` FOREIGN KEY (`service_id`) REFERENCES `service` (`service_id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Servicios adicionales ejecutados durante la cita (solo estado IN_PROGRESS)';

-- Volcando datos para la tabla estetica_carolinamora.appointment_service_extra: ~0 rows (aproximadamente)

-- Volcando estructura para tabla estetica_carolinamora.appointment_status
CREATE TABLE IF NOT EXISTS `appointment_status` (
  `status_id` tinyint(3) unsigned NOT NULL AUTO_INCREMENT COMMENT 'Llave primaria del catálogo de estados de cita.',
  `status_code` varchar(30) NOT NULL COMMENT 'Código interno estable para reglas del sistema.',
  `label` varchar(60) NOT NULL COMMENT 'Nombre configurable mostrado en UI y notificaciones.',
  `description` varchar(255) DEFAULT NULL COMMENT 'Descripción operativa del estado.',
  `color_hex` varchar(7) NOT NULL DEFAULT '#64748B' COMMENT 'Color hexadecimal para interfaz administrativa.',
  `display_order` smallint(5) unsigned NOT NULL DEFAULT 0 COMMENT 'Orden de visualización en tableros y filtros.',
  `blocks_schedule` tinyint(1) NOT NULL DEFAULT 1 COMMENT '1 = ocupa ventana horaria del especialista.',
  `is_final_state` tinyint(1) NOT NULL DEFAULT 0 COMMENT '1 = estado terminal del ciclo de vida de la cita.',
  `is_active` tinyint(1) NOT NULL DEFAULT 1 COMMENT '1 = habilitado para uso, 0 = deshabilitado.',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`status_id`),
  UNIQUE KEY `uq_appointment_status_code` (`status_code`),
  KEY `idx_status_active_order` (`is_active`,`display_order`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Catálogo configurable de estados del ciclo de vida de una cita.';

-- Volcando datos para la tabla estetica_carolinamora.appointment_status: ~8 rows (aproximadamente)
INSERT IGNORE INTO `appointment_status` (`status_id`, `status_code`, `label`, `description`, `color_hex`, `display_order`, `blocks_schedule`, `is_final_state`, `is_active`, `created_at`, `updated_at`) VALUES
	(1, 'PENDING', 'Pendiente', 'Cita solicitada en espera de confirmación o anticipo.', '#F59E0B', 1, 1, 0, 1, '2026-12-05 18:03:13', '2026-12-05 18:03:13'),
	(2, 'CONFIRMED', 'Confirmada', 'Cita confirmada con fecha, hora y especialista asignado.', '#10B981', 2, 1, 0, 1, '2026-12-05 18:03:13', '2026-12-05 18:03:13'),
	(3, 'CHECKED_IN', 'En recepción', 'El cliente llegó a la sucursal y aguarda atención.', '#3B82F6', 3, 1, 0, 1, '2026-12-05 18:03:13', '2026-12-05 18:03:13'),
	(4, 'IN_PROGRESS', 'En curso', 'El tratamiento estético se está ejecutando actualmente.', '#8B5CF6', 4, 1, 0, 1, '2026-12-05 18:03:13', '2026-12-05 18:03:13'),
	(5, 'COMPLETED', 'Completada', 'Servicio finalizado satisfactoriamente.', '#059669', 5, 0, 1, 1, '2026-12-05 18:03:13', '2026-12-05 18:03:13'),
	(6, 'RESCHEDULED', 'Reprogramada', 'Cita movida a un nuevo horario o fecha.', '#06B6D4', 6, 0, 0, 1, '2026-12-05 18:03:13', '2026-12-05 18:03:13'),
	(7, 'CANCELLED', 'Cancelada', 'Cita anulada antes de su ejecución.', '#EF4444', 7, 0, 1, 1, '2026-12-05 18:03:13', '2026-12-05 18:03:13'),
	(8, 'NOSHOW', 'No asistió', 'El cliente no se presentó a la cita programada.', '#6B7280', 8, 0, 1, 1, '2026-12-05 18:03:13', '2026-12-05 18:03:13');

-- Volcando estructura para tabla estetica_carolinamora.branch
CREATE TABLE IF NOT EXISTS `branch` (
  `branch_id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'Llave primaria de la sucursal o sede física del negocio.',
  `branch_name` varchar(100) NOT NULL COMMENT 'Nombre comercial identificativo de la sede.',
  `physical_address` varchar(255) NOT NULL COMMENT 'Ubicación e infraestructura geográfica del local.',
  `contact_phone` varchar(20) NOT NULL COMMENT 'Teléfono base de atención e informes presenciales de la sucursal.',
  `cancellation_hours_notice` int(10) unsigned NOT NULL DEFAULT 24 COMMENT 'Horas mínimas de anticipación requeridas para cancelar sin penalización.',
  `autonomous_reschedule_limit` int(10) unsigned NOT NULL DEFAULT 2 COMMENT 'Cantidad máxima de reajustes automáticos permitidos al cliente desde la PWA.',
  `concurrency_lock_minutes` int(10) unsigned NOT NULL DEFAULT 15 COMMENT 'Tiempo de bloqueo temporal del slot en minutos durante la selección de agenda.',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() COMMENT 'Fecha de alta de la sucursal en la red.',
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp() COMMENT 'Última modificación de parámetros de la sucursal.',
  PRIMARY KEY (`branch_id`),
  CONSTRAINT `chk_branch_cancellation_hours` CHECK (`cancellation_hours_notice` >= 1),
  CONSTRAINT `chk_branch_reschedule_limit` CHECK (`autonomous_reschedule_limit` >= 0)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Estructura maestra organizacional y de configuración multisede de la franquicia de estética.';

-- Volcando datos para la tabla estetica_carolinamora.branch: ~0 rows (aproximadamente)
INSERT IGNORE INTO `branch` (`branch_id`, `branch_name`, `physical_address`, `contact_phone`, `cancellation_hours_notice`, `autonomous_reschedule_limit`, `concurrency_lock_minutes`, `created_at`, `updated_at`) VALUES
	(1, 'Carolina Mora Estetica y SPA', 'llorente barrio 30 de octubre', '3218915292', 24, 2, 15, '2026-06-14 10:01:05', '2026-06-14 10:01:05');

-- Volcando estructura para tabla estetica_carolinamora.cash_flow_transaction
CREATE TABLE IF NOT EXISTS `cash_flow_transaction` (
  `cash_flow_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT COMMENT 'Llave primaria del movimiento misceláneo de caja.',
  `session_id` bigint(20) unsigned NOT NULL COMMENT 'Turno de caja chica afectado por la transacción.',
  `transaction_type` enum('INFLOW_INVOICE','INFLOW_MANUAL','OUTFLOW_EXPENSE','OUTFLOW_WITHDRAWAL') NOT NULL COMMENT 'Naturaleza del movimiento de dinero.',
  `amount` decimal(10,2) NOT NULL COMMENT 'Magnitud monetaria del movimiento.',
  `concept` varchar(255) NOT NULL COMMENT 'Explicación del origen o destino.',
  `registered_at` timestamp NOT NULL DEFAULT current_timestamp() COMMENT 'Timestamp exacto del registro.',
  PRIMARY KEY (`cash_flow_id`),
  KEY `fk_cash_flow_session` (`session_id`),
  CONSTRAINT `fk_cash_flow_session` FOREIGN KEY (`session_id`) REFERENCES `cash_register_session` (`session_id`) ON DELETE CASCADE,
  CONSTRAINT `chk_cash_flow_amount` CHECK (`amount` > 0.00)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Historial unificado de entradas y salidas de efectivo para auditorías de caja chica.';

-- Volcando datos para la tabla estetica_carolinamora.cash_flow_transaction: ~0 rows (aproximadamente)

-- Volcando estructura para tabla estetica_carolinamora.cash_register_session
CREATE TABLE IF NOT EXISTS `cash_register_session` (
  `session_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT COMMENT 'Llave primaria de la sesión de caja chica diaria.',
  `branch_id` int(10) unsigned NOT NULL COMMENT 'Llave foránea que vincula la caja a una sucursal específica.',
  `opened_by_user_id` bigint(20) unsigned NOT NULL COMMENT 'Usuario del staff (recepcionista/admin) que abre la caja.',
  `closed_by_user_id` bigint(20) unsigned DEFAULT NULL COMMENT 'Usuario del staff que realiza el cierre de caja y arqueo.',
  `opening_timestamp` timestamp NOT NULL DEFAULT current_timestamp() COMMENT 'Fecha y hora exacta de apertura de caja.',
  `closing_timestamp` timestamp NOT NULL DEFAULT '1970-01-01 09:00:01' COMMENT 'Fecha y hora del cierre definitivo del turno.',
  `opening_balance` decimal(10,2) NOT NULL DEFAULT 0.00 COMMENT 'Monto base en efectivo con el que inicia el día.',
  `expected_closing_balance` decimal(10,2) NOT NULL DEFAULT 0.00 COMMENT 'Monto calculado por el sistema (Apertura + Ventas Efectivo - Egresos).',
  `actual_closing_balance` decimal(10,2) NOT NULL DEFAULT 0.00 COMMENT 'Monto físico real contado por el cajero durante el arqueo.',
  `cash_discrepancy` decimal(10,2) NOT NULL DEFAULT 0.00 COMMENT 'Diferencia matemática entre lo esperado y lo real (Sobrante/Faltante).',
  `session_status` enum('OPEN','CLOSED','ARCHIVED') NOT NULL DEFAULT 'OPEN' COMMENT 'Estado del turno operativo de la caja.',
  `closure_notes` text DEFAULT NULL COMMENT 'Observaciones detalladas en caso de descuadres o incidencias.',
  PRIMARY KEY (`session_id`),
  KEY `fk_cash_session_opener` (`opened_by_user_id`),
  KEY `fk_cash_session_closer` (`closed_by_user_id`),
  KEY `idx_cash_session_lookup` (`branch_id`,`session_status`),
  CONSTRAINT `fk_cash_session_branch` FOREIGN KEY (`branch_id`) REFERENCES `branch` (`branch_id`),
  CONSTRAINT `fk_cash_session_closer` FOREIGN KEY (`closed_by_user_id`) REFERENCES `user` (`user_id`),
  CONSTRAINT `fk_cash_session_opener` FOREIGN KEY (`opened_by_user_id`) REFERENCES `user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Control de flujo de efectivo en cajas físicas por turno y sucursal.';

-- Volcando datos para la tabla estetica_carolinamora.cash_register_session: ~0 rows (aproximadamente)

-- Volcando estructura para tabla estetica_carolinamora.client_profile
CREATE TABLE IF NOT EXISTS `client_profile` (
  `client_profile_id` bigint(20) unsigned NOT NULL COMMENT 'Llave primaria compartida (1:1) que hereda de user.user_id.',
  `birth_date` date NOT NULL COMMENT 'Fecha de nacimiento para controles de marketing.',
  `medical_notes_allergies` text DEFAULT NULL COMMENT 'Registro clínico de alergias o patologías para el uso seguro de químicos.',
  `consumption_preferences` text DEFAULT NULL COMMENT 'Anotaciones comerciales sobre gustos del cliente para retención en la PWA.',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() COMMENT 'Fecha de alta del perfil comercial.',
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp() COMMENT 'Última edición del perfil.',
  PRIMARY KEY (`client_profile_id`),
  CONSTRAINT `fk_client_profile_user` FOREIGN KEY (`client_profile_id`) REFERENCES `user` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Extensión 1:1 de la tabla user para datos clínicos y comerciales del cliente.';

-- Volcando datos para la tabla estetica_carolinamora.client_profile: ~8 rows (aproximadamente)
INSERT IGNORE INTO `client_profile` (`client_profile_id`, `birth_date`, `medical_notes_allergies`, `consumption_preferences`, `created_at`, `updated_at`) VALUES
	(3, '1990-01-01', NULL, NULL, '2026-11-29 21:43:32', '2026-11-29 21:43:32'),
	(4, '1990-01-01', NULL, NULL, '2026-11-29 23:07:29', '2026-11-29 23:07:29'),
	(6, '1990-01-01', NULL, NULL, '2026-12-02 13:23:57', '2026-12-02 13:23:57'),
	(8, '1990-01-01', NULL, NULL, '2026-12-02 13:27:41', '2026-12-02 13:27:41'),
	(9, '1990-01-01', NULL, NULL, '2026-12-02 13:30:48', '2026-12-02 13:30:48'),
	(10, '1990-01-01', NULL, NULL, '2026-12-02 13:33:20', '2026-12-02 13:33:20'),
	(11, '1990-01-01', NULL, NULL, '2026-12-02 13:35:23', '2026-12-02 13:35:23'),
	(12, '1990-01-01', NULL, NULL, '2026-12-02 13:38:11', '2026-12-02 13:38:11'),
	(13, '1990-01-01', NULL, NULL, '2026-12-02 21:07:50', '2026-12-02 21:07:50');

-- Volcando estructura para tabla estetica_carolinamora.clinical_history
CREATE TABLE IF NOT EXISTS `clinical_history` (
  `clinical_history_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `appointment_id` bigint(20) unsigned NOT NULL,
  `client_profile_id` bigint(20) unsigned NOT NULL,
  `professional_profile_id` bigint(20) unsigned NOT NULL,
  `anamnesis` text DEFAULT NULL,
  `diagnostico` text DEFAULT NULL,
  `tratamiento_plan` text DEFAULT NULL,
  `observaciones_evolucion` text DEFAULT NULL,
  `fotos_antes_despues` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`fotos_antes_despues`)),
  `firmado_por_cliente` tinyint(1) NOT NULL DEFAULT 0,
  `firmado_por_especialista` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`clinical_history_id`),
  UNIQUE KEY `uq_clinical_history_appointment` (`appointment_id`),
  KEY `fk_ch_client` (`client_profile_id`),
  KEY `fk_ch_professional` (`professional_profile_id`),
  KEY `idx_ch_timeline` (`client_profile_id`,`created_at` DESC),
  CONSTRAINT `fk_clinical_history_appointment` FOREIGN KEY (`appointment_id`) REFERENCES `appointment` (`appointment_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_clinical_history_client` FOREIGN KEY (`client_profile_id`) REFERENCES `client_profile` (`client_profile_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_clinical_history_professional` FOREIGN KEY (`professional_profile_id`) REFERENCES `professional_profile` (`professional_profile_id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Historia clínica / Anamnesis por cita (1:1 con appointment)';

-- Volcando datos para la tabla estetica_carolinamora.clinical_history: ~0 rows (aproximadamente)

-- Volcando estructura para tabla estetica_carolinamora.holiday
CREATE TABLE IF NOT EXISTS `holiday` (
  `holiday_id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'Llave primaria autocorrelativa global de los días de cierre oficial de la agenda.',
  `branch_id` int(10) unsigned DEFAULT NULL COMMENT 'FK a branch. Si es NULL aplica globalmente a toda la franquicia.',
  `holiday_date` date NOT NULL COMMENT 'Fecha exacta del día festivo o cierre comercial programado.',
  `description` varchar(150) NOT NULL COMMENT 'Nombre o motivo explicativo del asueto.',
  `block_entire_network` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'Flag booleano: 1 = inhabilita la agenda de toda la red de sucursales.',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() COMMENT 'Timestamp de la creación física del registro.',
  PRIMARY KEY (`holiday_id`),
  KEY `fk_holiday_branch` (`branch_id`),
  KEY `idx_holiday_lookup` (`holiday_date`,`branch_id`),
  CONSTRAINT `fk_holiday_branch` FOREIGN KEY (`branch_id`) REFERENCES `branch` (`branch_id`) ON DELETE CASCADE,
  CONSTRAINT `chk_holiday_scope` CHECK (`block_entire_network` = 1 and `branch_id` is null or `block_entire_network` = 0 and `branch_id` is not null)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Días festivos, cierres oficiales y bloqueos institucionales de agenda.';

-- Volcando datos para la tabla estetica_carolinamora.holiday: ~0 rows (aproximadamente)

-- Volcando estructura para tabla estetica_carolinamora.inventory_movement
CREATE TABLE IF NOT EXISTS `inventory_movement` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `product_id` int(11) NOT NULL,
  `movement_type` enum('ENTRADA_COMPRA','SALIDA_VENTA','CONSUMO_INTERNO','MERMA','AJUSTE') NOT NULL,
  `quantity` int(11) NOT NULL COMMENT 'Cantidad afectada (positiva o negativa)',
  `reason` varchar(255) DEFAULT NULL COMMENT 'Motivo o detalle del movimiento',
  `movement_date` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `product_id` (`product_id`),
  CONSTRAINT `inventory_movement_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `product` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

-- Volcando datos para la tabla estetica_carolinamora.inventory_movement: ~0 rows (aproximadamente)

-- Volcando estructura para tabla estetica_carolinamora.invoice
CREATE TABLE IF NOT EXISTS `invoice` (
  `invoice_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT COMMENT 'Llave primaria del encabezado de la factura comercial.',
  `appointment_id` bigint(20) unsigned NOT NULL COMMENT 'Llave foránea vinculada a la cita transaccional original.',
  `cash_session_id` bigint(20) unsigned NOT NULL COMMENT 'Asociación obligatoria al turno de caja activo para el arqueo.',
  `invoice_number` varchar(100) NOT NULL COMMENT 'Identificador único correlativo legal/fiscal de la factura.',
  `subtotal_amount` decimal(10,2) NOT NULL COMMENT 'Importe total de servicios antes de deducciones e impuestos.',
  `discount_amount` decimal(10,2) NOT NULL DEFAULT 0.00 COMMENT 'Reducción total consolidada obtenida de la tabla promotion.',
  `tax_rate` decimal(5,2) NOT NULL DEFAULT 16.00 COMMENT 'Porcentaje impositivo configurado según leyes fiscales locales.',
  `tax_amount` decimal(10,2) NOT NULL COMMENT 'Monto derivado del cálculo del tax_rate sobre el subtotal neto.',
  `grand_total` decimal(10,2) NOT NULL COMMENT 'Monto neto final liquidado por el cliente.',
  `billing_status` enum('UNPAID','PARTIALLY_PAID','PAID','REFUNDED','VOIDED') NOT NULL DEFAULT 'UNPAID' COMMENT 'Estado transaccional contable de la factura.',
  `issued_at` timestamp NOT NULL DEFAULT current_timestamp() COMMENT 'Fecha y hora exacta de la emisión comercial.',
  PRIMARY KEY (`invoice_id`),
  UNIQUE KEY `uq_invoice_number` (`invoice_number`),
  UNIQUE KEY `uq_invoice_appointment` (`appointment_id`),
  KEY `fk_invoice_cash_session` (`cash_session_id`),
  KEY `idx_invoice_reports` (`issued_at`,`billing_status`),
  CONSTRAINT `fk_invoice_appointment` FOREIGN KEY (`appointment_id`) REFERENCES `appointment` (`appointment_id`),
  CONSTRAINT `fk_invoice_cash_session` FOREIGN KEY (`cash_session_id`) REFERENCES `cash_register_session` (`session_id`),
  CONSTRAINT `chk_invoice_math` CHECK (`grand_total` >= 0.00)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Encabezado y consolidación contable de transacciones por servicios estéticos.';

-- Volcando datos para la tabla estetica_carolinamora.invoice: ~0 rows (aproximadamente)

-- Volcando estructura para tabla estetica_carolinamora.invoice_item
CREATE TABLE IF NOT EXISTS `invoice_item` (
  `invoice_item_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `invoice_id` bigint(20) unsigned NOT NULL,
  `item_type` enum('SERVICE','PRODUCT') NOT NULL,
  `reference_id` bigint(20) unsigned NOT NULL COMMENT 'service_id o product_id según item_type',
  `reference_code` varchar(50) NOT NULL COMMENT 'Código del servicio/producto para auditoría',
  `description` varchar(255) NOT NULL COMMENT 'Nombre del servicio/producto',
  `quantity` decimal(10,2) NOT NULL DEFAULT 1.00,
  `unit_price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `discount_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `tax_rate` decimal(5,2) NOT NULL DEFAULT 19.00 COMMENT 'IVA % (Colombia 19%)',
  `tax_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `line_total` decimal(12,2) NOT NULL DEFAULT 0.00 COMMENT '(unit_price * quantity) - discount + tax',
  `appointment_id` bigint(20) unsigned DEFAULT NULL COMMENT 'Referencia a la cita origen',
  `professional_profile_id` bigint(20) unsigned DEFAULT NULL COMMENT 'Especialista que ejecutó/vendió',
  `sort_order` int(10) unsigned NOT NULL DEFAULT 0 COMMENT 'Orden de impresión en factura',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`invoice_item_id`),
  KEY `fk_ii_invoice` (`invoice_id`),
  KEY `fk_ii_appointment` (`appointment_id`),
  KEY `fk_ii_professional` (`professional_profile_id`),
  KEY `idx_ii_type_ref` (`item_type`,`reference_id`),
  CONSTRAINT `fk_invoice_item_appointment` FOREIGN KEY (`appointment_id`) REFERENCES `appointment` (`appointment_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_invoice_item_invoice` FOREIGN KEY (`invoice_id`) REFERENCES `invoice` (`invoice_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_invoice_item_professional` FOREIGN KEY (`professional_profile_id`) REFERENCES `professional_profile` (`professional_profile_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Líneas de factura: servicios y productos facturados';

-- Volcando datos para la tabla estetica_carolinamora.invoice_item: ~0 rows (aproximadamente)

-- Volcando estructura para tabla estetica_carolinamora.invoice_payment
CREATE TABLE IF NOT EXISTS `invoice_payment` (
  `payment_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT COMMENT 'Llave primaria del desglose de abonos recibidos.',
  `invoice_id` bigint(20) unsigned NOT NULL COMMENT 'Llave foránea que asocia el cobro a su respectiva factura.',
  `method_id` int(10) unsigned NOT NULL COMMENT 'Forma de pago utilizada para esta transacción parcial o total.',
  `amount_paid` decimal(10,2) NOT NULL COMMENT 'Magnitud del cobro procesado.',
  `gateway_transaction_reference` varchar(255) DEFAULT NULL COMMENT 'ID o hash de confirmación provisto por la pasarela.',
  `payment_timestamp` timestamp NOT NULL DEFAULT current_timestamp() COMMENT 'Fecha exacta en que impactó el dinero.',
  PRIMARY KEY (`payment_id`),
  KEY `fk_payment_invoice` (`invoice_id`),
  KEY `fk_payment_method` (`method_id`),
  CONSTRAINT `fk_payment_invoice` FOREIGN KEY (`invoice_id`) REFERENCES `invoice` (`invoice_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_payment_method` FOREIGN KEY (`method_id`) REFERENCES `payment_method` (`method_id`),
  CONSTRAINT `chk_payment_amount` CHECK (`amount_paid` > 0.00)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Desglose de transacciones financieras. Soporta pagos híbridos (ej: mitad efectivo y mitad tarjeta).';

-- Volcando datos para la tabla estetica_carolinamora.invoice_payment: ~0 rows (aproximadamente)

-- Volcando estructura para tabla estetica_carolinamora.loyalty_tier
CREATE TABLE IF NOT EXISTS `loyalty_tier` (
  `tier_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(50) NOT NULL,
  `name` varchar(100) NOT NULL,
  `icon` varchar(10) NOT NULL DEFAULT '?',
  `min_visits` int(10) unsigned NOT NULL DEFAULT 0,
  `discount_percentage` int(10) unsigned NOT NULL DEFAULT 0,
  `badge_class` varchar(255) DEFAULT NULL,
  `gradient` varchar(255) DEFAULT NULL,
  `benefits` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`benefits`)),
  `is_active` tinyint(1) unsigned NOT NULL DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`tier_id`),
  UNIQUE KEY `code` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Volcando datos para la tabla estetica_carolinamora.loyalty_tier: ~4 rows (aproximadamente)
INSERT IGNORE INTO `loyalty_tier` (`tier_id`, `code`, `name`, `icon`, `min_visits`, `discount_percentage`, `badge_class`, `gradient`, `benefits`, `is_active`, `created_at`, `updated_at`) VALUES
	(1, 'BRONCE', 'Nivel Bronce', '🥉', 0, 0, 'bg-amber-100 text-amber-800 dark:bg-amber-950/40 dark:text-amber-300 border border-amber-300/40', 'from-amber-600 via-yellow-700 to-amber-800', '["Acceso al catálogo completo y agendamiento 24/7", "Recordatorios de citas mediante notificaciones web PWA", "Promociones y ofertas de temporada"]', 1, '2026-11-19 06:27:42', '2026-11-19 06:27:42'),
	(2, 'PLATA', 'Nivel Plata', '🥈', 3, 5, 'bg-slate-100 text-slate-800 dark:bg-white/10 dark:text-slate-200 border border-slate-300/50', 'from-slate-600 via-slate-500 to-zinc-700', '["5% de descuento automático en cualquier servicio", "Atención preferencial y prioridad en reprogramaciones", "Historial estético digital y recomendaciones personalizadas"]', 1, '2026-11-19 06:27:42', '2026-11-19 06:27:42'),
	(3, 'ORO', 'Nivel Oro', '🥇', 6, 10, 'bg-yellow-100 text-yellow-800 dark:bg-yellow-950/40 dark:text-yellow-300 border border-yellow-400/50', 'from-amber-500 via-yellow-500 to-amber-600', '["10% de descuento automático en cualquier servicio", "Prioridad máxima en lista de espera ante cancelaciones", "Acceso prioritario a lanzamientos y nuevos tratamientos estéticos"]', 1, '2026-11-19 06:27:42', '2026-11-19 06:27:42'),
	(4, 'DIAMANTE', 'Nivel Diamante', '💎', 10, 15, 'bg-cyan-100 text-cyan-800 dark:bg-cyan-950/40 dark:text-cyan-300 border border-cyan-400/50', 'from-cyan-600 via-teal-600 to-sky-700', '["15% de descuento permanente en todos los servicios", "Regalo sorpresa en tu mes de cumpleaños", "Invitación exclusiva a eventos y experiencias VIP del centro"]', 1, '2026-11-19 06:27:42', '2026-11-19 06:27:42');

-- Volcando estructura para tabla estetica_carolinamora.media_asset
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
  KEY `idx_media_type_source` (`media_type`,`source_type`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Catálogo maestro de fotos y videos para servicios y productos.';

-- Volcando datos para la tabla estetica_carolinamora.media_asset: ~0 rows (aproximadamente)
INSERT IGNORE INTO `media_asset` (`media_id`, `media_type`, `source_type`, `url_or_path`, `thumbnail_path`, `mime_type`, `file_size_bytes`, `duration_seconds`, `caption`, `created_at`, `updated_at`) VALUES
	(1, 'IMAGE', 'LOCAL_UPLOAD', 'storage/media/images/8543369b-128b-4657-b96d-83cd45803f6e.webp', NULL, 'image/webp', 130630, NULL, NULL, '2026-12-06 13:51:50', '2026-12-06 13:51:50');

-- Volcando estructura para tabla estetica_carolinamora.payment_method
CREATE TABLE IF NOT EXISTS `payment_method` (
  `method_id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'Llave primaria del catálogo de formas de pago.',
  `method_code` varchar(50) NOT NULL COMMENT 'Código único normalizado (CASH, CREDIT_CARD, DEBIT_CARD, TRANSFER, STRIPE).',
  `name` varchar(100) NOT NULL COMMENT 'Nombre legible del método de pago.',
  `is_active` tinyint(1) NOT NULL DEFAULT 1 COMMENT 'Flag de disponibilidad del método en el checkout.',
  `requires_verification` tinyint(1) NOT NULL DEFAULT 0 COMMENT '1 = requiere validación manual de ticket de transferencia.',
  PRIMARY KEY (`method_id`),
  UNIQUE KEY `uq_payment_method_code` (`method_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Catálogo paramétrico de pasarelas y métodos de pago aprobados por la franquicia.';

-- Volcando datos para la tabla estetica_carolinamora.payment_method: ~0 rows (aproximadamente)

-- Volcando estructura para tabla estetica_carolinamora.permission
CREATE TABLE IF NOT EXISTS `permission` (
  `permission_id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'Llave primaria correlativa del permiso atómico.',
  `permission_code` varchar(100) NOT NULL COMMENT 'Código técnico único del endpoint o recurso de la API REST.',
  `description` varchar(255) NOT NULL COMMENT 'Explicación detallada de la acción permitida por este privilegio.',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() COMMENT 'Timestamp del registro del permiso.',
  PRIMARY KEY (`permission_id`),
  UNIQUE KEY `uq_permission_code` (`permission_code`)
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Catálogo de privilegios granulares del backend.';

-- Volcando datos para la tabla estetica_carolinamora.permission: ~18 rows (aproximadamente)
INSERT IGNORE INTO `permission` (`permission_id`, `permission_code`, `description`, `created_at`) VALUES
	(1, 'auth:login', 'Permite el inicio de sesión en la plataforma.', '2026-06-07 15:19:53'),
	(2, 'appointments:create', 'Permite al usuario crear una nueva cita.', '2026-06-07 15:19:53'),
	(3, 'appointments:view', 'Permite visualizar sus propias citas.', '2026-06-07 15:19:53'),
	(4, 'profile:edit', 'Permite editar los datos básicos del perfil.', '2026-06-07 15:19:53'),
	(5, 'appointments:view_all', 'Permite visualizar la agenda global de citas de todos los especialistas o sucursales.', '2026-06-14 10:39:44'),
	(6, 'appointments:edit_all', 'Permite reprogramar, cancelar o modificar las citas de cualquier usuario.', '2026-06-14 10:39:44'),
	(7, 'reports:financial', 'Permite visualizar métricas financieras, ganancias globales y balance de caja.', '2026-06-14 10:39:44'),
	(8, 'commissions:view', 'Permite calcular y visualizar las comisiones generadas por los especialistas.', '2026-06-14 10:39:44'),
	(9, 'commissions:view_own', 'Permite a un especialista visualizar únicamente sus propias comisiones.', '2026-06-14 10:39:44'),
	(10, 'cashbox:manage', 'Permite realizar la apertura, registro de movimientos y cierre de la caja diaria.', '2026-06-14 10:39:44'),
	(11, 'inventory:view', 'Permite visualizar el stock de productos y suministros.', '2026-06-14 10:39:44'),
	(12, 'inventory:manage', 'Permite actualizar stock, registrar mermas y dar de alta productos en el inventario.', '2026-06-14 10:39:44'),
	(13, 'services:manage', 'Permite crear, editar o eliminar servicios del catálogo y sus precios.', '2026-06-14 10:39:44'),
	(14, 'branches:manage', 'Permite configurar los datos, horarios y recursos de las sucursales.', '2026-06-14 10:39:44'),
	(15, 'users:create', 'Permite registrar nuevos usuarios en el sistema (empleados, administradores).', '2026-06-14 10:39:44'),
	(16, 'users:view', 'Permite listar y ver el perfil de los empleados y clientes registrados.', '2026-06-14 10:39:44'),
	(17, 'users:edit', 'Permite modificar roles, permisos y datos de los usuarios del sistema.', '2026-06-14 10:39:44'),
	(18, 'users:delete', 'Permite dar de baja o inactivar usuarios en la plataforma.', '2026-06-14 10:39:44');

-- Volcando estructura para tabla estetica_carolinamora.product
CREATE TABLE IF NOT EXISTS `product` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `sku` varchar(50) DEFAULT NULL COMMENT 'Código de barras o referencia única',
  `name` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `brand_id` int(11) DEFAULT NULL,
  `category_id` int(11) DEFAULT NULL,
  `supplier_id` int(11) DEFAULT NULL,
  `unit_price` decimal(10,2) NOT NULL DEFAULT 0.00 COMMENT 'Precio de venta al público',
  `cost_price` decimal(10,2) NOT NULL DEFAULT 0.00 COMMENT 'Costo de compra al proveedor',
  `current_stock` int(11) NOT NULL DEFAULT 0 COMMENT 'Existencias actuales',
  `minimum_stock` int(11) NOT NULL DEFAULT 5 COMMENT 'Alerta de stock bajo',
  `is_active` tinyint(1) NOT NULL DEFAULT 1 COMMENT 'Flag lógico de vigencia (1=Activo, 0=Inactivo)',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `sku` (`sku`),
  KEY `brand_id` (`brand_id`),
  KEY `category_id` (`category_id`),
  KEY `supplier_id` (`supplier_id`),
  KEY `idx_product_active` (`is_active`),
  CONSTRAINT `product_ibfk_1` FOREIGN KEY (`brand_id`) REFERENCES `product_brand` (`id`) ON DELETE SET NULL,
  CONSTRAINT `product_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `product_category` (`id`) ON DELETE SET NULL,
  CONSTRAINT `product_ibfk_3` FOREIGN KEY (`supplier_id`) REFERENCES `product_supplier` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=177 DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

-- Volcando datos para la tabla estetica_carolinamora.product: ~176 rows (aproximadamente)
INSERT IGNORE INTO `product` (`id`, `sku`, `name`, `description`, `brand_id`, `category_id`, `supplier_id`, `unit_price`, `cost_price`, `current_stock`, `minimum_stock`, `is_active`, `created_at`, `updated_at`) VALUES
	(1, NULL, 'Gel Limpiador', NULL, 1, 1, NULL, 0.00, 0.00, 2, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(2, NULL, 'Gel Exfoliante', NULL, 1, 1, NULL, 0.00, 0.00, 1, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(3, NULL, 'Gel Mela B3', NULL, 1, 1, NULL, 0.00, 0.00, 1, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(4, NULL, 'Serum Effaclar', NULL, 1, 1, NULL, 0.00, 0.00, 1, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(5, NULL, 'Mela B3 Spf 30', NULL, 1, 1, NULL, 0.00, 0.00, 1, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(6, NULL, 'Kit Rutina antiedad', NULL, 1, 1, NULL, 0.00, 0.00, 1, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(7, NULL, 'Kit Proteccion solar', NULL, 1, 1, NULL, 0.00, 0.00, 1, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(8, NULL, 'Vitamina C', NULL, 2, 1, NULL, 0.00, 0.00, 2, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(9, NULL, 'Bioretinol', NULL, 2, 1, NULL, 0.00, 0.00, 1, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(10, NULL, 'Hyaluronic eyes', NULL, 2, 1, NULL, 0.00, 0.00, 1, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(11, NULL, 'Niacinamida', NULL, 2, 1, NULL, 0.00, 0.00, 2, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(12, NULL, 'Hydrapeptidos', NULL, 2, 1, NULL, 0.00, 0.00, 1, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(13, NULL, 'Glow Tonic', NULL, 2, 1, NULL, 0.00, 0.00, 2, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(14, NULL, 'La Cabine', NULL, 2, 1, NULL, 0.00, 0.00, 1, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(15, NULL, 'Hair Oil', NULL, 2, 2, NULL, 0.00, 0.00, 2, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(16, NULL, 'Glucoside Foaming', NULL, 3, 1, NULL, 0.00, 0.00, 1, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(17, NULL, 'Squalane', NULL, 3, 1, NULL, 0.00, 0.00, 1, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(18, NULL, 'Salicylic', NULL, 3, 1, NULL, 0.00, 0.00, 1, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(19, NULL, 'Crema despigmentadora', NULL, 1, 1, NULL, 0.00, 0.00, 1, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(20, NULL, 'Despigmentador', NULL, 1, 1, NULL, 0.00, 0.00, 5, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(21, NULL, 'Divalash', NULL, 1, 7, NULL, 0.00, 0.00, 4, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(22, NULL, 'Magic Repair', NULL, 4, 1, NULL, 0.00, 0.00, 4, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(23, NULL, 'Active Unify', NULL, 4, 1, NULL, 0.00, 0.00, 1, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(24, NULL, 'Active Unify Color', NULL, 4, 1, NULL, 0.00, 0.00, 4, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(25, NULL, 'Fusion Water Magic', NULL, 4, 1, NULL, 0.00, 0.00, 4, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(26, NULL, 'Fusion Water Light', NULL, 4, 1, NULL, 0.00, 0.00, 4, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(27, NULL, 'Fusion Water Bronze', NULL, 4, 1, NULL, 0.00, 0.00, 1, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(28, NULL, 'Mineral Brush', NULL, 4, 1, NULL, 0.00, 0.00, 3, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(29, NULL, 'Reparador Fluido', NULL, 4, 1, NULL, 0.00, 0.00, 10, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(30, NULL, 'Reparador Balsamo', NULL, 4, 1, NULL, 0.00, 0.00, 2, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(31, NULL, 'Protector Labial', NULL, 4, 1, NULL, 0.00, 0.00, 8, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(32, NULL, 'Reparador Rosa', NULL, 4, 1, NULL, 0.00, 0.00, 2, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(33, NULL, 'Reparador Rojo', NULL, 4, 1, NULL, 0.00, 0.00, 12, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(34, NULL, 'Retinal Intense', NULL, 4, 1, NULL, 0.00, 0.00, 1, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(35, NULL, 'Contorno', NULL, 4, 1, NULL, 0.00, 0.00, 1, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(36, NULL, 'Hyaluronic Concentrate', NULL, 4, 1, NULL, 0.00, 0.00, 1, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(37, NULL, 'Essential', NULL, 4, 1, NULL, 0.00, 0.00, 1, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(38, NULL, 'Antiestrias', NULL, 4, 3, NULL, 0.00, 0.00, 1, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(39, NULL, 'Contorno Natura', NULL, 11, 1, NULL, 0.00, 0.00, 1, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(40, NULL, 'Hidratante Facial', NULL, 10, 1, NULL, 0.00, 0.00, 2, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(41, NULL, 'Blemish Control', NULL, 10, 1, NULL, 0.00, 0.00, 1, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(42, NULL, 'Color S x 300', NULL, 5, 2, NULL, 0.00, 0.00, 3, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(43, NULL, 'Color A x 300', NULL, 5, 2, NULL, 0.00, 0.00, 2, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(44, NULL, 'Platinum S A 300', NULL, 5, 2, NULL, 0.00, 0.00, 2, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(45, NULL, 'Keratin Shampoo', NULL, 5, 2, NULL, 0.00, 0.00, 2, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(46, NULL, 'Keratin Acondicionador', NULL, 5, 2, NULL, 0.00, 0.00, 1, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(47, NULL, 'Liss Control Shampoo x litro', NULL, 5, 2, NULL, 0.00, 0.00, 1, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(48, NULL, 'Liss Control Acon x litro', NULL, 5, 2, NULL, 0.00, 0.00, 1, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(49, NULL, 'Keratina Paso 2', NULL, 5, 2, NULL, 0.00, 0.00, 2, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(50, NULL, 'Paso 3', NULL, 5, 2, NULL, 0.00, 0.00, 2, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(51, NULL, 'Paso 1', NULL, 5, 2, NULL, 0.00, 0.00, 1, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(52, NULL, 'Matizantes', NULL, 5, 2, NULL, 0.00, 0.00, 3, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(53, NULL, 'Tintes', NULL, 5, 2, NULL, 0.00, 0.00, 12, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(54, NULL, 'Liss Control S x 300', NULL, 5, 2, NULL, 0.00, 0.00, 5, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(55, NULL, 'Liss Control A x 300', NULL, 5, 2, NULL, 0.00, 0.00, 8, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(56, NULL, 'Liss Control Leave', NULL, 5, 2, NULL, 0.00, 0.00, 5, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(57, NULL, 'Liss Control Deep', NULL, 5, 2, NULL, 0.00, 0.00, 2, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(58, NULL, 'Curls S x 300', NULL, 5, 2, NULL, 0.00, 0.00, 3, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(59, NULL, 'Curls A x 300', NULL, 5, 2, NULL, 0.00, 0.00, 3, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(60, NULL, 'Curls Leave', NULL, 5, 2, NULL, 0.00, 0.00, 3, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(61, NULL, 'Curls Spray', NULL, 5, 2, NULL, 0.00, 0.00, 3, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(62, NULL, 'Repair S x 300', NULL, 5, 2, NULL, 0.00, 0.00, 1, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(63, NULL, 'Repair A x 300', NULL, 5, 2, NULL, 0.00, 0.00, 1, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(64, NULL, 'Repair Leave', NULL, 5, 2, NULL, 0.00, 0.00, 3, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(65, NULL, 'Repair Deep', NULL, 5, 2, NULL, 0.00, 0.00, 3, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(66, NULL, 'Repair SOS', NULL, 5, 2, NULL, 0.00, 0.00, 3, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(67, NULL, 'Mascarilla Banano', NULL, 6, 2, NULL, 0.00, 0.00, 2, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(68, NULL, 'Acondicionador Banano', NULL, 6, 2, NULL, 0.00, 0.00, 1, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(69, NULL, 'Acondicionador Cebolla', NULL, 6, 2, NULL, 0.00, 0.00, 2, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(70, NULL, 'Terapia Cebolla', NULL, 6, 2, NULL, 0.00, 0.00, 5, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(71, NULL, 'Tonico Cebolla', NULL, 6, 2, NULL, 0.00, 0.00, 5, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(72, NULL, 'Crema Reafirmante', NULL, 6, 3, NULL, 0.00, 0.00, 1, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(73, NULL, 'Perfume', NULL, 6, 4, NULL, 0.00, 0.00, 3, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(74, NULL, 'Crema de Coco', NULL, 6, 3, NULL, 0.00, 0.00, 2, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(75, NULL, 'Oleo', NULL, 6, 2, NULL, 0.00, 0.00, 4, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(76, NULL, 'Coctel', NULL, 6, 2, NULL, 0.00, 0.00, 3, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(77, NULL, 'Coctel Shampoo', NULL, 6, 2, NULL, 0.00, 0.00, 5, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(78, NULL, 'S. Ginseng', NULL, 6, 2, NULL, 0.00, 0.00, 2, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(79, NULL, 'A. Ginseng', NULL, 6, 2, NULL, 0.00, 0.00, 2, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(80, NULL, 'S. Aguacate', NULL, 6, 2, NULL, 0.00, 0.00, 9, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(81, NULL, 'S. Gusano', NULL, 6, 2, NULL, 0.00, 0.00, 4, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(82, NULL, 'S. Aloe Vera', NULL, 6, 2, NULL, 0.00, 0.00, 6, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(83, NULL, 'S. Cebolla', NULL, 7, 2, NULL, 0.00, 0.00, 4, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(84, NULL, 'A. Cebolla', NULL, 7, 2, NULL, 0.00, 0.00, 4, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(85, NULL, 'Mascarilla Cebolla', NULL, 7, 2, NULL, 0.00, 0.00, 3, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(86, NULL, 'S. Emergencia', NULL, 7, 2, NULL, 0.00, 0.00, 3, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(87, NULL, 'T. Emergencia', NULL, 7, 2, NULL, 0.00, 0.00, 4, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(88, NULL, 'S. Nutritivo', NULL, 7, 2, NULL, 0.00, 0.00, 4, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(89, NULL, 'A. Nutritivo', NULL, 7, 2, NULL, 0.00, 0.00, 3, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(90, NULL, 'S. Magia', NULL, 7, 2, NULL, 0.00, 0.00, 1, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(91, NULL, 'S. Anticaspa', NULL, 7, 2, NULL, 0.00, 0.00, 5, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(92, NULL, 'S. Kids', NULL, 7, 2, NULL, 0.00, 0.00, 2, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(93, NULL, 'Terapia Nutrición', NULL, 7, 2, NULL, 0.00, 0.00, 2, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(94, NULL, 'Biorepolarizador', NULL, 7, 2, NULL, 0.00, 0.00, 4, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(95, NULL, 'T. Frutas', NULL, 7, 2, NULL, 0.00, 0.00, 2, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(96, NULL, 'A. Rosada', NULL, 7, 2, NULL, 0.00, 0.00, 4, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(97, NULL, 'A. Azul', NULL, 7, 2, NULL, 0.00, 0.00, 4, 5, 1, '2026-08-10 20:25:03', '2026-11-15 14:30:38'),
	(98, NULL, 'Serum', NULL, 7, 2, NULL, 0.00, 0.00, 2, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(99, NULL, 'Perfume', NULL, 7, 4, NULL, 0.00, 0.00, 3, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(100, NULL, 'Gotas', NULL, 7, 2, NULL, 0.00, 0.00, 1, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(101, NULL, 'Desenredante', NULL, 7, 2, NULL, 0.00, 0.00, 6, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(102, NULL, 'S. Exfoliante', NULL, 7, 2, NULL, 0.00, 0.00, 2, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(103, NULL, 'Serum Corporal', NULL, 1, 3, NULL, 0.00, 0.00, 4, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(104, NULL, 'Mascarilla Morda', NULL, 1, 2, NULL, 0.00, 0.00, 2, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(105, NULL, 'Mascarilla Herbal', NULL, 1, 2, NULL, 0.00, 0.00, 2, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(106, NULL, 'Tonico Herbal', NULL, 1, 2, NULL, 0.00, 0.00, 3, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(107, NULL, 'S. Herbal', NULL, 1, 2, NULL, 0.00, 0.00, 1, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(108, NULL, 'A. Herbal', NULL, 1, 2, NULL, 0.00, 0.00, 2, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(109, NULL, 'Kit Lociones Hombre', NULL, 1, 4, NULL, 0.00, 0.00, 1, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(110, NULL, 'Lociones Hombre', NULL, 1, 4, NULL, 0.00, 0.00, 6, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(111, NULL, 'Lociones Mujer', NULL, 1, 4, NULL, 0.00, 0.00, 6, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(112, NULL, 'Kit Victoria', NULL, 1, 4, NULL, 0.00, 0.00, 5, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(113, NULL, 'Splash', NULL, 1, 4, NULL, 0.00, 0.00, 2, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(114, NULL, 'Kit Lattafa', NULL, 1, 4, NULL, 0.00, 0.00, 2, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(115, NULL, 'Cupy', NULL, 1, 7, NULL, 0.00, 0.00, 2, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(116, NULL, 'Zapatos', NULL, 1, 7, NULL, 0.00, 0.00, 4, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(117, NULL, 'Atos', NULL, 1, 7, NULL, 0.00, 0.00, 0, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(118, NULL, 'Ligera', NULL, 9, 6, NULL, 0.00, 0.00, 2, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(119, NULL, 'Clasicas', NULL, 9, 6, NULL, 0.00, 0.00, 5, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(120, NULL, 'Avanzada', NULL, 9, 6, NULL, 0.00, 0.00, 11, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(121, NULL, 'Fibra', NULL, 9, 6, NULL, 0.00, 0.00, 2, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(122, NULL, 'Vitalor', NULL, 1, 6, NULL, 0.00, 0.00, 2, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(123, NULL, 'Vitamina E', NULL, 1, 6, NULL, 0.00, 0.00, 3, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(124, NULL, 'Vinagre', NULL, 1, 6, NULL, 0.00, 0.00, 2, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(125, NULL, 'Ohems', NULL, 1, 6, NULL, 0.00, 0.00, 2, 5, 1, '2026-08-10 20:25:03', '2026-08-10 20:25:03'),
	(126, NULL, 'Faja Ref 0065 Talla M', 'Fajas Cortas Beige/Negro 3XS a 3XL', 8, 8, NULL, 230000.00, 0.00, 1, 5, 1, '2026-08-10 20:25:03', '2026-08-11 12:46:22'),
	(127, NULL, 'Faja Ref 0065 Talla XS', 'Fajas Cortas Beige/Negro 3XS a 3XL', 8, 8, NULL, 230000.00, 0.00, 1, 5, 1, '2026-08-10 20:25:03', '2026-08-11 12:46:25'),
	(128, NULL, 'Faja Ref 00474 Talla 2XL', 'Fajas Largas Beige 2XS a 2XL', 8, 5, NULL, 280000.00, 0.00, 1, 5, 1, '2026-08-10 20:25:03', '2026-08-11 12:24:22'),
	(129, NULL, 'Faja Ref 00474 Talla S', 'Fajas Largas Beige 2XS a 2XL', 8, 5, NULL, 280000.00, 0.00, 2, 5, 1, '2026-08-10 20:25:03', '2026-08-11 12:24:25'),
	(130, NULL, 'Faja Ref 00470 Talla XS', 'Reloj de arena Beige/Negro 2XS a 3XL', 8, 9, NULL, 290000.00, 0.00, 1, 5, 1, '2026-08-10 20:25:03', '2026-08-11 12:48:02'),
	(131, NULL, 'Faja Ref 00485 Talla L', 'Reloj de arena Beige/Negro 2XS a 2XL', 8, 5, NULL, 280000.00, 0.00, 1, 5, 1, '2026-08-10 20:25:03', '2026-08-11 12:53:11'),
	(132, NULL, 'Faja Ref 00485 Talla M', 'Reloj de arena Beige/Negro 2XS a 2XL', 8, 5, NULL, 280000.00, 0.00, 1, 5, 1, '2026-08-10 20:25:03', '2026-08-11 12:53:08'),
	(133, NULL, 'Faja Ref 0048 Talla XS', 'Fajas Cortas Negro 2XS a 2XL', 8, 8, NULL, 210000.00, 0.00, 1, 5, 1, '2026-08-10 20:25:03', '2026-08-11 13:00:26'),
	(134, NULL, 'Faja Ref 0048 Talla M', 'Fajas Cortas Negro 2XS a 2XL', 8, 8, NULL, 210000.00, 0.00, 1, 5, 1, '2026-08-10 20:25:03', '2026-08-11 13:00:32'),
	(135, NULL, 'Faja Ref 0048 Talla 2XS', 'Fajas Cortas Negro 2XS a 2XL', 8, 8, NULL, 210000.00, 0.00, 1, 5, 1, '2026-08-10 20:25:03', '2026-08-11 13:00:41'),
	(136, NULL, 'Faja Ref 0068 N Talla 2XS', 'Fajas Cortas Negro 3XS a 3XL', 8, 8, NULL, 230000.00, 0.00, 1, 5, 1, '2026-08-10 20:25:03', '2026-08-11 14:11:26'),
	(137, NULL, 'Faja Ref 0068 N Talla 3XS', 'Fajas Cortas Negro 3XS a 3XL', 8, 8, NULL, 230000.00, 0.00, 1, 5, 1, '2026-08-10 20:25:03', '2026-08-11 14:11:27'),
	(138, NULL, 'Faja Ref 0068 N Talla XS', 'Fajas Cortas Negro 3XS a 3XL', 8, 8, NULL, 230000.00, 0.00, 1, 5, 1, '2026-08-10 20:25:03', '2026-08-11 14:11:29'),
	(139, NULL, 'Faja Ref 0161 Talla S', 'Fajas Largas Beige Talla S', 8, 5, NULL, 280000.00, 0.00, 1, 5, 1, '2026-08-10 20:25:03', '2026-08-11 14:51:27'),
	(140, NULL, 'Faja Ref 0161 Talla M', 'Fajas Largas Beige Talla M', 8, 5, NULL, 280000.00, 0.00, 1, 5, 1, '2026-08-10 20:25:03', '2026-08-11 14:52:06'),
	(141, NULL, 'Faja Ref 0029 Talla L', 'Fajas Cortas Beige Talla L', 8, 8, NULL, 250000.00, 0.00, 1, 5, 1, '2026-08-10 20:25:03', '2026-08-11 14:59:08'),
	(142, NULL, 'Faja Ref 0029 Talla M', 'Fajas Cortas Beige Talla M', 8, 8, NULL, 250000.00, 0.00, 1, 5, 1, '2026-08-10 20:25:03', '2026-08-11 14:59:10'),
	(143, NULL, 'Faja Ref CN-0152 Talla L', 'Cinturillas Negro Talla L', 8, 10, NULL, 120000.00, 0.00, 1, 5, 1, '2026-08-10 20:25:03', '2026-08-11 15:28:12'),
	(144, NULL, 'Faja Ref CN-0152 Talla S', 'Cinturillas Negro Talla S', 8, 10, NULL, 120000.00, 0.00, 3, 5, 1, '2026-08-10 20:25:03', '2026-08-11 15:28:15'),
	(145, NULL, 'Faja Ref CN-0152 Talla M', 'Cinturillas Negro Talla M', 8, 10, NULL, 120000.00, 0.00, 2, 5, 1, '2026-08-10 20:25:03', '2026-08-11 15:28:18'),
	(146, NULL, 'Faja Ref C-4055 Talla L', 'Cinturillas Beige/Negro', 8, 10, NULL, 150000.00, 0.00, 1, 5, 1, '2026-08-10 20:25:03', '2026-08-11 15:30:15'),
	(147, NULL, 'Faja Ref C-4055 Talla M', 'Cinturillas Beige/Negro', 8, 10, NULL, 150000.00, 0.00, 1, 5, 1, '2026-08-10 20:25:03', '2026-08-11 15:30:17'),
	(148, NULL, 'Faja Ref C-4055 Talla S', 'Cinturillas Beige/Negro', 8, 10, NULL, 150000.00, 0.00, 1, 5, 1, '2026-08-10 20:25:03', '2026-08-11 15:30:19'),
	(149, NULL, 'Faja Ref C-4057 Talla M', 'Cinturillas Beige/Negro', 8, 10, NULL, 150000.00, 0.00, 1, 5, 1, '2026-08-10 20:25:03', '2026-08-11 15:34:33'),
	(150, NULL, 'Faja Ref C-4057 Talla XS', 'Cinturillas Beige/Negro', 8, 10, NULL, 150000.00, 0.00, 1, 5, 1, '2026-08-10 20:25:03', '2026-08-11 15:34:34'),
	(151, NULL, 'Faja Ref C-4057 Talla S', 'Cinturillas Beige/Negro', 8, 10, NULL, 150000.00, 0.00, 1, 5, 1, '2026-08-10 20:25:03', '2026-08-11 15:34:35'),
	(152, NULL, 'Faja Ref MLE-UNI', 'Gris/Negro', 8, 19, NULL, 80000.00, 0.00, 2, 5, 1, '2026-08-10 20:25:03', '2026-08-11 18:00:36'),
	(153, NULL, 'Faja Ref B-00204 Talla S', 'Brasier Beige - Negro', 8, 17, NULL, 120000.00, 0.00, 1, 5, 1, '2026-08-10 20:25:03', '2026-08-11 17:38:44'),
	(154, NULL, 'Faja Ref MA-108 Talla UNICA', 'Gris', 8, 19, NULL, 65000.00, 0.00, 3, 5, 1, '2026-08-10 20:25:03', '2026-08-12 08:47:02'),
	(155, NULL, 'Shorts Ref STA-08324 Talla XS', 'Beige', 8, 14, NULL, 150000.00, 0.00, 1, 5, 1, '2026-08-10 20:25:03', '2026-08-12 08:45:48'),
	(156, NULL, 'Shorts Ref SXA-00728 Talla L', 'Negro', 8, 14, NULL, 170000.00, 0.00, 1, 5, 1, '2026-08-10 20:25:03', '2026-08-12 08:50:18'),
	(157, NULL, 'Faja Ref MA-105 Talla UNICA', 'Gris/Negro', 8, 19, NULL, 100000.00, 0.00, 2, 5, 1, '2026-08-10 20:25:03', '2026-08-12 08:55:20'),
	(158, NULL, 'Shorts Ref STA-0323 Talla XS', 'Beige', 8, 14, NULL, 145000.00, 0.00, 1, 5, 1, '2026-08-10 20:25:03', '2026-08-12 08:57:56'),
	(159, NULL, 'Faja Ref TA-101', 'Tabla talla unica Beige', 8, 18, NULL, 100000.00, 0.00, 1, 5, 1, '2026-08-10 20:25:03', '2026-08-12 09:03:13'),
	(160, NULL, 'Faja Ref T-003', 'Tabla talla unica Beige', 8, 18, NULL, 50000.00, 0.00, 1, 5, 1, '2026-08-10 20:25:03', '2026-08-12 09:03:13'),
	(161, NULL, 'Faja Ref T-002', 'Tabla talla unica Beige', 8, 18, NULL, 40000.00, 0.00, 1, 5, 1, '2026-08-10 20:25:03', '2026-08-12 09:03:13'),
	(162, NULL, 'Faja Ref EX-001 Talla unica', 'Beige', 8, 20, NULL, 33000.00, 0.00, 1, 5, 1, '2026-08-10 20:25:03', '2026-08-12 09:03:13'),
	(163, NULL, 'Faja Ref CH-004 Talla M', 'Beige/Negro', 8, 19, NULL, 95000.00, 0.00, 1, 5, 1, '2026-08-10 20:25:03', '2026-08-12 09:03:13'),
	(164, NULL, 'Faja Ref CH-004 Talla S', 'Beige/Negro', 8, 19, NULL, 95000.00, 0.00, 2, 5, 1, '2026-08-10 20:25:03', '2026-08-12 09:03:13'),
	(165, NULL, 'Brasier Ref B-0015 Talla S', 'Beige', 8, 17, NULL, 100000.00, 0.00, 2, 5, 1, '2026-08-10 20:25:03', '2026-08-12 09:03:13'),
	(166, NULL, 'Faja Ref M-0810 Talla S', 'Beige', 8, 19, NULL, 70000.00, 0.00, 1, 5, 1, '2026-08-10 20:25:03', '2026-08-12 09:03:13'),
	(167, NULL, 'Shorts Ref S-0211 Talla S', 'Beige/Negro', 8, 14, NULL, 110000.00, 0.00, 1, 5, 1, '2026-08-10 20:25:03', '2026-08-12 09:03:13'),
	(168, NULL, 'Shorts Ref S-0211 Talla L', 'Beige/Negro', 8, 14, NULL, 110000.00, 0.00, 1, 5, 1, '2026-08-10 20:25:03', '2026-08-12 09:03:13'),
	(169, NULL, 'Shorts Ref SXA-0216 Talla XS', 'Beige/Negro', 8, 14, NULL, 130000.00, 0.00, 1, 5, 1, '2026-08-10 20:25:03', '2026-08-12 09:03:13'),
	(170, NULL, 'Shorts Ref SXA-0216 Talla L', 'Beige/Negro', 8, 14, NULL, 130000.00, 0.00, 2, 5, 1, '2026-08-10 20:25:03', '2026-08-12 09:03:13'),
	(171, NULL, 'Shorts Ref SXA-0216 Talla S', 'Beige/Negro', 8, 14, NULL, 130000.00, 0.00, 1, 5, 1, '2026-08-10 20:25:03', '2026-08-12 09:03:13'),
	(172, NULL, 'Shorts Ref STA-0322 Talla S', 'Beige/Negro', 8, 14, NULL, 130000.00, 0.00, 1, 5, 1, '2026-08-10 20:25:03', '2026-08-12 09:03:13'),
	(173, NULL, 'Shorts Ref STA-0322 Talla XS', 'Beige/Negro', 8, 14, NULL, 130000.00, 0.00, 2, 5, 1, '2026-08-10 20:25:03', '2026-08-12 09:03:13'),
	(174, NULL, 'Shorts Ref STA-0322 Talla 2XS', 'Beige/Negro', 8, 14, NULL, 130000.00, 0.00, 1, 5, 1, '2026-08-10 20:25:03', '2026-08-12 09:03:13'),
	(175, NULL, 'Shorts Ref STA-0321 Talla S', 'Beige/Negro', 8, 14, NULL, 133000.00, 0.00, 1, 5, 1, '2026-08-10 20:25:03', '2026-08-12 09:03:13'),
	(176, NULL, 'Shorts Ref STA-0321 Talla XS', 'Beige/Negro', 8, 14, NULL, 133000.00, 0.00, 1, 5, 1, '2026-08-10 20:25:03', '2026-08-12 09:03:13');

-- Volcando estructura para tabla estetica_carolinamora.product_brand
CREATE TABLE IF NOT EXISTS `product_brand` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

-- Volcando datos para la tabla estetica_carolinamora.product_brand: ~11 rows (aproximadamente)
INSERT IGNORE INTO `product_brand` (`id`, `name`, `created_at`) VALUES
	(1, 'Genérica / Sin Marca', '2026-08-10 20:25:00'),
	(2, 'Dermanat', '2026-08-10 20:25:00'),
	(3, 'The Ordinary', '2026-08-10 20:25:00'),
	(4, 'Isdin', '2026-08-10 20:25:00'),
	(5, 'Recamier', '2026-08-10 20:25:00'),
	(6, 'Anyeluz', '2026-08-10 20:25:00'),
	(7, 'Milagros', '2026-08-10 20:25:00'),
	(8, 'M&D', '2026-08-10 20:25:00'),
	(9, 'MW', '2026-08-10 20:25:00'),
	(10, 'Cerave', '2026-08-10 20:25:00'),
	(11, 'Natura', '2026-08-10 20:25:00');

-- Volcando estructura para tabla estetica_carolinamora.product_category
CREATE TABLE IF NOT EXISTS `product_category` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

-- Volcando datos para la tabla estetica_carolinamora.product_category: ~21 rows (aproximadamente)
INSERT IGNORE INTO `product_category` (`id`, `name`, `description`, `created_at`) VALUES
	(1, 'Cuidado Facial', 'Geles, serums, contornos y protectores', '2026-08-10 20:25:00'),
	(2, 'Cuidado Capilar', 'Shampoo, acondicionadores, mascarillas y keratinas', '2026-08-10 20:25:00'),
	(3, 'Cuidado Corporal', 'Cremas, lociones y aceites corporales', '2026-08-10 20:25:00'),
	(4, 'Perfumería y Lociones', 'Lociones para hombre, mujer y splash', '2026-08-10 20:25:00'),
	(5, 'Fajas - Largas', 'Fajas postquirúrgicas y moldeadoras', '2026-08-10 20:25:00'),
	(6, 'Suplementos y Salud', 'Vitaminas y suplementos', '2026-08-10 20:25:00'),
	(7, 'Varios', 'Maquillaje, zapatos y otros', '2026-08-10 20:25:00'),
	(8, 'Fajas - Cortas', 'Fajas tipo Short o medio muslo', '2026-08-11 12:44:36'),
	(9, 'Fajas - Reloj de Arena', 'Fajas de moldeo de alta definición cintura pequeña', '2026-08-11 12:44:36'),
	(10, 'Fajas - Cinturillas y Corsés', 'Cinturillas de avispa y chalecos de látex o powernet', '2026-08-11 12:44:36'),
	(11, 'Fajas - Línea Invisible', 'Fajas con costuras invisibles para uso diario', '2026-08-11 12:44:36'),
	(12, 'Fajas - Maternas', 'Fajas para etapa de embarazo y postparto', '2026-08-11 12:44:36'),
	(13, 'Fajas - Mastectomía / Postquirúrgicas', 'Fajas y prendas especializadas para procedimientos médicos', '2026-08-11 12:44:36'),
	(14, 'Fajas - Shorts y Levanta Cola', 'Shorts moldeadores y realzadores', '2026-08-11 12:44:36'),
	(15, 'Fajas - Línea Masculina', 'Fajas y chalecos diseñados para hombres', '2026-08-11 12:44:36'),
	(16, 'Fajas - Lanzamientos', 'Nuevos modelos y ediciones especiales de fajas', '2026-08-11 12:44:36'),
	(17, 'Fajas - Brasieres', 'Brasieres postquirúrgicos y de uso diario', '2026-08-11 12:44:36'),
	(18, 'Fajas - Tablas', 'Tablas abdominales y protectores de espuma', '2026-08-11 12:44:36'),
	(19, 'Fajas - Complementos Postquirúrgicos', 'Protectores, mentoneras, mariposas y extensores', '2026-08-11 12:44:36'),
	(20, 'Fajas - Accesorios', 'Cargaderas, extensores y complementos', '2026-08-11 12:44:36'),
	(21, 'Fajas - Medias de Compresión', 'Medias de compresión postquirúrgicas y descansadas', '2026-08-11 12:44:36');

-- Volcando estructura para tabla estetica_carolinamora.product_media
CREATE TABLE IF NOT EXISTS `product_media` (
  `product_media_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `product_id` int(11) NOT NULL COMMENT 'FK estricta a product.id (INT con signo).',
  `media_id` bigint(20) unsigned NOT NULL COMMENT 'FK estricta a media_asset.media_id.',
  `display_order` smallint(5) unsigned NOT NULL DEFAULT 0 COMMENT 'Posición dentro del carrusel (0, 1, 2...).',
  `is_cover` tinyint(1) NOT NULL DEFAULT 0 COMMENT '1 = Portada principal mostrada en la tarjeta del producto.',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`product_media_id`),
  UNIQUE KEY `uq_product_media` (`product_id`,`media_id`),
  KEY `idx_product_media_order` (`product_id`,`display_order`),
  KEY `idx_product_media_cover` (`product_id`,`is_cover`),
  KEY `fk_pm_media` (`media_id`),
  CONSTRAINT `fk_pm_media` FOREIGN KEY (`media_id`) REFERENCES `media_asset` (`media_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pm_product` FOREIGN KEY (`product_id`) REFERENCES `product` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Tabla puente entre productos de inventario y sus fotos/videos de carrusel.';

-- Volcando datos para la tabla estetica_carolinamora.product_media: ~0 rows (aproximadamente)

-- Volcando estructura para tabla estetica_carolinamora.product_supplier
CREATE TABLE IF NOT EXISTS `product_supplier` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `tax_id` varchar(30) DEFAULT NULL COMMENT 'NIT o identificación fiscal del proveedor',
  `contact_name` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL COMMENT 'Dirección física o punto de despacho',
  `notes` varchar(500) DEFAULT NULL COMMENT 'Observaciones comerciales, condiciones de pago o entrega',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_supplier_name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

-- Volcando datos para la tabla estetica_carolinamora.product_supplier: ~0 rows (aproximadamente)
INSERT IGNORE INTO `product_supplier` (`id`, `name`, `tax_id`, `contact_name`, `phone`, `email`, `address`, `notes`, `created_at`) VALUES
	(1, 'distribuidor dermanat', NULL, 'vendedor', '323456789', 'proveedor@prueba.com', NULL, NULL, '2026-08-11 10:58:43');

-- Volcando estructura para tabla estetica_carolinamora.professional_commission_ledger
CREATE TABLE IF NOT EXISTS `professional_commission_ledger` (
  `ledger_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT COMMENT 'Llave primaria de la bitácora contable de comisiones.',
  `professional_profile_id` bigint(20) unsigned NOT NULL COMMENT 'Especialista beneficiario de la comisión.',
  `invoice_id` bigint(20) unsigned NOT NULL COMMENT 'Documento comercial que detonó el ingreso.',
  `calculated_commission_rate` decimal(5,2) NOT NULL COMMENT 'Porcentaje de comisión congelado al momento del cierre de la cita.',
  `net_commission_payout` decimal(10,2) NOT NULL COMMENT 'Monto financiero neto a pagar al profesional.',
  `payout_status` enum('ACCRUED','PROCESSED','PAID','DISPUTED') NOT NULL DEFAULT 'ACCRUED' COMMENT 'Estado de la nómina de la comisión.',
  `allocated_at` timestamp NOT NULL DEFAULT current_timestamp() COMMENT 'Fecha en que se devengó el saldo.',
  `paid_at` timestamp NULL DEFAULT NULL COMMENT 'Fecha real en que tesorería liquidó la nómina al especialista.',
  PRIMARY KEY (`ledger_id`),
  KEY `fk_comm_ledger_invoice` (`invoice_id`),
  KEY `idx_professional_payroll` (`professional_profile_id`,`payout_status`),
  CONSTRAINT `fk_comm_ledger_invoice` FOREIGN KEY (`invoice_id`) REFERENCES `invoice` (`invoice_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_comm_ledger_professional` FOREIGN KEY (`professional_profile_id`) REFERENCES `professional_profile` (`professional_profile_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Libro contable auxiliar para automatización de nómina y cálculo exacto de comisiones del staff.';

-- Volcando datos para la tabla estetica_carolinamora.professional_commission_ledger: ~0 rows (aproximadamente)

-- Volcando estructura para tabla estetica_carolinamora.professional_profile
CREATE TABLE IF NOT EXISTS `professional_profile` (
  `professional_profile_id` bigint(20) unsigned NOT NULL COMMENT 'Llave primaria compartida (1:1) que hereda de user.user_id.',
  `service_commission_rate` decimal(5,2) NOT NULL DEFAULT 0.00 COMMENT 'Porcentaje de comisión asignado al especialista (0.00 a 100.00).',
  `public_biography` text DEFAULT NULL COMMENT 'Breve extracto curricular o presentación del especialista visible en la PWA.',
  `portfolio_photo_url` varchar(255) DEFAULT NULL COMMENT 'Ruta de almacenamiento de la fotografía del portafolio técnico.',
  `operational_status` enum('ACTIVE','ON_VACATION','INACTIVE') NOT NULL DEFAULT 'ACTIVE' COMMENT 'Estado del especialista para controlar su disponibilidad en los motores de reservas.',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() COMMENT 'Timestamp de la contratación o alta del profesional.',
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp() COMMENT 'Timestamp de la última actualización física de los datos del especialista.',
  PRIMARY KEY (`professional_profile_id`),
  KEY `idx_professional_status` (`operational_status`),
  CONSTRAINT `fk_professional_profile_user` FOREIGN KEY (`professional_profile_id`) REFERENCES `user` (`user_id`) ON DELETE CASCADE,
  CONSTRAINT `chk_professional_commission` CHECK (`service_commission_rate` between 0.00 and 100.00)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Extensión 1:1 de la tabla user para metadatos operativos y de nómina del staff.';

-- Volcando datos para la tabla estetica_carolinamora.professional_profile: ~2 rows (aproximadamente)
INSERT IGNORE INTO `professional_profile` (`professional_profile_id`, `service_commission_rate`, `public_biography`, `portfolio_photo_url`, `operational_status`, `created_at`, `updated_at`) VALUES
	(1, 0.00, 'Especialista Principal', NULL, 'ACTIVE', '2026-06-14 11:34:01', '2026-11-29 16:56:58'),
	(3, 0.00, 'Especialista en Uñas', NULL, 'ACTIVE', '2026-06-17 16:41:15', '2026-11-25 12:27:31');

-- Volcando estructura para tabla estetica_carolinamora.professional_service
CREATE TABLE IF NOT EXISTS `professional_service` (
  `professional_profile_id` bigint(20) unsigned NOT NULL COMMENT 'Llave foránea relacionada con professional_profile.professional_profile_id.',
  `service_id` int(10) unsigned NOT NULL COMMENT 'Llave foránea relacionada con service.service_id.',
  `internal_certification_date` date NOT NULL COMMENT 'Fecha exacta en que el profesional aprobó la homologación técnica interna del salón.',
  PRIMARY KEY (`professional_profile_id`,`service_id`),
  KEY `idx_prof_serv_service_id` (`service_id`),
  CONSTRAINT `fk_prof_serv_professional` FOREIGN KEY (`professional_profile_id`) REFERENCES `professional_profile` (`professional_profile_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_prof_serv_service` FOREIGN KEY (`service_id`) REFERENCES `service` (`service_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Matriz N:M de capacidad operativa. Controla qué profesionales pueden realizar qué servicios del menú.';

-- Volcando datos para la tabla estetica_carolinamora.professional_service: ~25 rows (aproximadamente)
INSERT IGNORE INTO `professional_service` (`professional_profile_id`, `service_id`, `internal_certification_date`) VALUES
	(1, 1, '2000-01-01'),
	(1, 2, '2000-01-01'),
	(1, 3, '2000-01-01'),
	(1, 4, '2000-01-01'),
	(1, 5, '2000-01-01'),
	(1, 6, '2000-01-01'),
	(1, 7, '2000-01-01'),
	(1, 8, '2000-01-01'),
	(1, 9, '2000-01-01'),
	(1, 10, '2000-01-01'),
	(1, 11, '2000-01-01'),
	(1, 12, '2000-01-01'),
	(1, 13, '2000-01-01'),
	(1, 14, '2000-01-01'),
	(1, 15, '2000-01-01'),
	(1, 16, '2000-01-01'),
	(1, 17, '2000-01-01'),
	(1, 18, '2000-01-01'),
	(1, 19, '2000-01-01'),
	(1, 20, '2000-01-01'),
	(1, 21, '2000-01-01'),
	(1, 22, '2000-01-01'),
	(1, 23, '2000-01-01'),
	(1, 24, '2000-01-01'),
	(1, 25, '2000-01-01');

-- Volcando estructura para tabla estetica_carolinamora.promotion
CREATE TABLE IF NOT EXISTS `promotion` (
  `promotion_id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'Llave primaria del registro de la promoción comercial.',
  `name` varchar(100) NOT NULL COMMENT 'Nombre de la campaña de marketing.',
  `discount_type` enum('PERCENTAGE','FIXED_AMOUNT') NOT NULL COMMENT 'Estrategia de cálculo del descuento.',
  `discount_value` decimal(10,2) NOT NULL COMMENT 'Magnitud del descuento (porcentaje o monto fijo).',
  `start_date` date NOT NULL COMMENT 'Fecha de inicio del periodo de vigencia de la campaña.',
  `end_date` date NOT NULL COMMENT 'Fecha de finalización de la ventana de aplicación comercial.',
  `coupon_code` varchar(50) DEFAULT NULL COMMENT 'Código alfanumérico único para activación manual (ej: PRIMERAVISITA20).',
  `usage_limit` int(10) unsigned DEFAULT NULL COMMENT 'Límite máximo global de redenciones permitidas.',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() COMMENT 'Fecha de registro de la promoción.',
  PRIMARY KEY (`promotion_id`),
  UNIQUE KEY `uq_promotion_coupon` (`coupon_code`),
  KEY `idx_promotion_validity` (`start_date`,`end_date`),
  CONSTRAINT `chk_promotion_dates` CHECK (`end_date` >= `start_date`),
  CONSTRAINT `chk_promotion_value` CHECK (`discount_value` > 0.00)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Motor paramétrico de reglas comerciales de descuento y gobernanza de campañas de retención.';

-- Volcando datos para la tabla estetica_carolinamora.promotion: ~0 rows (aproximadamente)

-- Volcando estructura para tabla estetica_carolinamora.promotion_service
CREATE TABLE IF NOT EXISTS `promotion_service` (
  `promotion_id` int(10) unsigned NOT NULL COMMENT 'Llave foránea relacionada con promotion.promotion_id.',
  `service_id` int(10) unsigned NOT NULL COMMENT 'Llave foránea relacionada con service.service_id.',
  PRIMARY KEY (`promotion_id`,`service_id`),
  KEY `fk_prom_serv_service` (`service_id`),
  CONSTRAINT `fk_prom_serv_promotion` FOREIGN KEY (`promotion_id`) REFERENCES `promotion` (`promotion_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_prom_serv_service` FOREIGN KEY (`service_id`) REFERENCES `service` (`service_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Matriz N:M que restringe el alcance de las promociones a servicios específicos del catálogo.';

-- Volcando datos para la tabla estetica_carolinamora.promotion_service: ~0 rows (aproximadamente)

-- Volcando estructura para tabla estetica_carolinamora.role
CREATE TABLE IF NOT EXISTS `role` (
  `role_id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'Llave primaria secuencial del rol operativo.',
  `role_code` varchar(50) NOT NULL COMMENT 'Código único normalizado en mayúsculas (ej: SUPER_ADMIN, CLIENT).',
  `role_name` varchar(100) NOT NULL COMMENT 'Nombre legible del rol para interfaces administrativas.',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() COMMENT 'Timestamp de inserción del rol maestro.',
  PRIMARY KEY (`role_id`),
  UNIQUE KEY `uq_role_code` (`role_code`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Catálogo maestro inmutable de perfiles y roles de acceso (RBAC).';

-- Volcando datos para la tabla estetica_carolinamora.role: ~5 rows (aproximadamente)
INSERT IGNORE INTO `role` (`role_id`, `role_code`, `role_name`, `created_at`) VALUES
	(1, 'SUPER_ADMIN', 'Administrador Principal', '2026-06-06 18:22:14'),
	(2, 'MANAGER', 'Administrador de Sucursal', '2026-06-14 10:30:38'),
	(3, 'ESPECIALIST', 'Profesional Especialista', '2026-06-14 10:31:50'),
	(4, 'RECEPTIONIST', 'Recepcionista', '2026-06-14 10:32:51'),
	(5, 'CLIENT', 'Cliente Final de Estética', '2026-06-07 15:20:12');

-- Volcando estructura para tabla estetica_carolinamora.role_permission
CREATE TABLE IF NOT EXISTS `role_permission` (
  `role_id` int(10) unsigned NOT NULL COMMENT 'Llave foránea relacionada con role.role_id.',
  `permission_id` int(10) unsigned NOT NULL COMMENT 'Llave foránea relacionada con permission.permission_id.',
  PRIMARY KEY (`role_id`,`permission_id`),
  KEY `fk_role_permission_permission` (`permission_id`),
  CONSTRAINT `fk_role_permission_permission` FOREIGN KEY (`permission_id`) REFERENCES `permission` (`permission_id`),
  CONSTRAINT `fk_role_permission_role` FOREIGN KEY (`role_id`) REFERENCES `role` (`role_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Matriz N:M de seguridad que define los privilegios técnicos asociados a cada rol.';

-- Volcando datos para la tabla estetica_carolinamora.role_permission: ~45 rows (aproximadamente)
INSERT IGNORE INTO `role_permission` (`role_id`, `permission_id`) VALUES
	(1, 1),
	(1, 2),
	(1, 3),
	(1, 4),
	(1, 5),
	(1, 6),
	(1, 7),
	(1, 8),
	(1, 9),
	(1, 10),
	(1, 11),
	(1, 12),
	(1, 13),
	(1, 14),
	(1, 15),
	(1, 16),
	(1, 17),
	(1, 18),
	(2, 1),
	(2, 2),
	(2, 4),
	(2, 5),
	(2, 6),
	(2, 10),
	(2, 11),
	(3, 1),
	(3, 2),
	(3, 4),
	(3, 5),
	(3, 6),
	(3, 10),
	(3, 11),
	(3, 12),
	(3, 13),
	(3, 15),
	(3, 16),
	(3, 17),
	(4, 1),
	(4, 3),
	(4, 4),
	(4, 9),
	(5, 1),
	(5, 2),
	(5, 3),
	(5, 4);

-- Volcando estructura para tabla estetica_carolinamora.schedule_exception
CREATE TABLE IF NOT EXISTS `schedule_exception` (
  `exception_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT COMMENT 'Llave primaria secuencial del registro de la excepción horaria.',
  `professional_profile_id` bigint(20) unsigned NOT NULL COMMENT 'Llave foránea vinculada al especialista afectado por el bloqueo dinámico.',
  `start_timestamp` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp() COMMENT 'Fecha y hora exacta del inicio de la anomalía o bloqueo de agenda.',
  `end_timestamp` timestamp NOT NULL DEFAULT '1970-01-01 09:00:01' COMMENT 'Fecha y hora exacta de la finalización de la excepción.',
  `blocking_reason` enum('VACATION','SICK_LEAVE','PERSONAL_TIME','EMERGENCY') NOT NULL COMMENT 'Justificación tipificada del bloqueo.',
  `is_full_day_block` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'Flag booleano: 1 = inhabilita la jornada ordinaria completa.',
  PRIMARY KEY (`exception_id`),
  KEY `idx_exception_timeline` (`professional_profile_id`,`start_timestamp`,`end_timestamp`),
  CONSTRAINT `fk_schedule_except_prof` FOREIGN KEY (`professional_profile_id`) REFERENCES `professional_profile` (`professional_profile_id`) ON DELETE CASCADE,
  CONSTRAINT `chk_exception_timestamps` CHECK (`end_timestamp` > `start_timestamp`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Anulaciones dinámicas temporales sobre la cuadrícula horaria base por ausencias del personal técnico.';

-- Volcando datos para la tabla estetica_carolinamora.schedule_exception: ~0 rows (aproximadamente)

-- Volcando estructura para tabla estetica_carolinamora.service
CREATE TABLE IF NOT EXISTS `service` (
  `service_id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'Llave primaria secuencial del servicio o tratamiento del catálogo comercial.',
  `category_id` int(10) unsigned NOT NULL COMMENT 'Llave foránea que clasifica taxonómicamente el servicio.',
  `name` varchar(150) NOT NULL COMMENT 'Nombre comercial del servicio.',
  `description` text DEFAULT NULL COMMENT 'Detalle técnico o comercial del procedimiento estético.',
  `duration_minutes` int(10) unsigned NOT NULL COMMENT 'Duración estándar estimada del tratamiento (en minutos).',
  `base_price` decimal(10,2) NOT NULL COMMENT 'Precio base regular antes de impuestos o promociones.',
  `cleanup_margin_minutes` int(10) unsigned NOT NULL DEFAULT 0 COMMENT 'Margen técnico post-servicio para sanitización de herramientas.',
  `is_active` tinyint(1) NOT NULL DEFAULT 1 COMMENT 'Flag lógico de vigencia comercial del ítem.',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() COMMENT 'Fecha de introducción del servicio al menú.',
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp() COMMENT 'Última modificación de precios o tiempos en el catálogo.',
  PRIMARY KEY (`service_id`),
  KEY `fk_service_category` (`category_id`),
  KEY `idx_service_lookup` (`is_active`,`category_id`),
  CONSTRAINT `fk_service_category` FOREIGN KEY (`category_id`) REFERENCES `service_category` (`category_id`),
  CONSTRAINT `chk_service_duration` CHECK (`duration_minutes` >= 1),
  CONSTRAINT `chk_service_price` CHECK (`base_price` >= 0.00)
) ENGINE=InnoDB AUTO_INCREMENT=26 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Catálogo maestro centralizado del menú de servicios, duraciones y costos operativos.';

-- Volcando datos para la tabla estetica_carolinamora.service: ~25 rows (aproximadamente)
INSERT IGNORE INTO `service` (`service_id`, `category_id`, `name`, `description`, `duration_minutes`, `base_price`, `cleanup_margin_minutes`, `is_active`, `created_at`, `updated_at`) VALUES
	(1, 1, 'Limpieza Facial Profunda', 'Tratamiento de higiene facial profunda para eliminación de impurezas.', 60, 35.00, 15, 1, '2026-06-07 09:47:45', '2026-06-17 17:11:08'),
	(2, 1, 'Plasma', 'Aplicación de plasma rico en plaquetas para regeneración celular.', 60, 0.00, 15, 1, '2026-06-07 09:47:45', '2026-06-07 09:47:45'),
	(3, 1, 'Dermapen', 'Tratamiento de microneedling para inducción de colágeno.', 45, 0.00, 15, 1, '2026-06-07 09:47:45', '2026-06-07 09:47:45'),
	(4, 1, 'Baby Botox', 'Aplicación preventiva de toxina botulínica en dosis sutiles.', 45, 0.00, 15, 1, '2026-06-07 09:47:45', '2026-06-07 09:47:45'),
	(5, 1, 'Aumento de Labios', 'Perfilado y volumen de labios con ácido hialurónico.', 60, 1.00, 15, 1, '2026-06-07 09:47:45', '2026-12-06 13:52:33'),
	(6, 1, 'Hidratación de Labios', 'Tratamiento profundo de hidratación labial.', 30, 0.00, 15, 1, '2026-06-07 09:47:45', '2026-06-07 09:47:45'),
	(7, 2, 'Delineado de ojos', 'Micropigmentación de ojos para un efecto de maquillaje permanente.', 120, 0.00, 20, 1, '2026-06-07 09:47:45', '2026-06-07 09:47:45'),
	(8, 2, 'Cejas Sombreadas', 'Técnica de micropigmentación efecto sombreado (Shadow).', 120, 0.00, 20, 1, '2026-06-07 09:47:45', '2026-06-07 09:47:45'),
	(9, 2, 'Cejas Efecto Polvo', 'Micropigmentación con acabado suave y difuminado (Powder Brows).', 120, 0.00, 20, 1, '2026-06-07 09:47:45', '2026-06-07 09:47:45'),
	(10, 2, 'Cejas Mixtas', 'Combinación de pelo a pelo y sombreado para mayor densidad.', 120, 0.00, 20, 1, '2026-06-07 09:47:45', '2026-06-07 09:47:45'),
	(11, 2, 'Microblading', 'Técnica de trazado pelo a pelo hiperrealista.', 120, 0.00, 20, 1, '2026-06-07 09:47:45', '2026-06-07 09:47:45'),
	(12, 2, 'Neutralización de Labios', 'Corrección de tonalidades oscuras o frías en los labios.', 120, 0.00, 20, 1, '2026-06-07 09:47:45', '2026-06-07 09:47:45'),
	(13, 2, 'Labios Full color', 'Micropigmentación labial con saturación de color completa.', 120, 0.00, 20, 1, '2026-06-07 09:47:45', '2026-06-07 09:47:45'),
	(14, 3, 'Lifting de pestañas', 'Elevación y curvatura de las pestañas naturales desde la raíz.', 60, 0.00, 10, 1, '2026-06-07 09:47:45', '2026-06-07 09:47:45'),
	(15, 3, 'Pestañas por punto', 'Aplicación de extensiones de pestañas en formato de grupos o puntos.', 60, 0.00, 10, 1, '2026-06-07 09:47:45', '2026-06-07 09:47:45'),
	(16, 3, 'Laminado de Cejas', 'Tratamiento semipermanente para direccionar y fijar el vello de las cejas.', 45, 0.00, 10, 1, '2026-06-07 09:47:45', '2026-06-07 09:47:45'),
	(17, 3, 'Diseño de cejas con henna', 'Diseño personalizado y tintura temporal con henna natural.', 45, 0.00, 10, 1, '2026-06-07 09:47:45', '2026-06-07 09:47:45'),
	(18, 3, 'Depilación con cera', 'Depilación tradicional con cera corporal/facial.', 30, 0.00, 10, 1, '2026-06-07 09:47:45', '2026-06-07 09:47:45'),
	(19, 4, 'Barba', 'Depilación láser diodo en zona de la barba.', 20, 0.00, 10, 1, '2026-06-07 09:47:45', '2026-06-07 09:47:45'),
	(20, 4, 'Depilación Axilas', 'Depilación láser diodo en zona de axilas.', 15, 50000.00, 10, 1, '2026-06-07 09:47:45', '2026-07-03 16:33:28'),
	(21, 4, 'Media pierna', 'Depilación láser diodo desde la rodilla hasta el tobillo.', 30, 0.00, 10, 1, '2026-06-07 09:47:45', '2026-06-07 09:47:45'),
	(22, 4, 'Depilacion de Bikini', 'Depilación láser diodo en zona íntima / bikini.', 30, 100000.00, 10, 1, '2026-06-07 09:47:45', '2026-10-25 11:19:12'),
	(23, 4, 'Piernas Completas', 'Depilación láser diodo en extremidades inferiores completas.', 45, 0.00, 10, 1, '2026-06-07 09:47:45', '2026-06-07 09:47:45'),
	(24, 4, 'Depilación Espalda', 'Depilación láser diodo en zona completa de la espalda.', 30, 50000.00, 10, 1, '2026-06-07 09:47:45', '2026-06-18 07:43:40'),
	(25, 4, 'Dedos', 'Depilación láser diodo en zona de los dedos de manos o pies.', 10, 0.00, 10, 1, '2026-06-07 09:47:45', '2026-06-07 09:47:45');

-- Volcando estructura para tabla estetica_carolinamora.service_category
CREATE TABLE IF NOT EXISTS `service_category` (
  `category_id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'Llave primaria de la categoría taxonómica.',
  `name` varchar(100) NOT NULL COMMENT 'Nombre único de la agrupación de servicios.',
  `description` varchar(255) DEFAULT NULL COMMENT 'Breve alcance de la categoría para interfaces de configuración.',
  `icon_url` varchar(255) DEFAULT NULL COMMENT 'Ruta del icono visual representativo en la PWA.',
  `display_order` smallint(5) unsigned NOT NULL DEFAULT 0 COMMENT 'Orden de visualización en la interfaz.',
  `is_active` tinyint(1) NOT NULL DEFAULT 1 COMMENT 'Estado lógico: 1 activa, 0 inactiva.',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() COMMENT 'Fecha de alta de la categoría.',
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp() COMMENT 'Fecha de última modificación.',
  PRIMARY KEY (`category_id`),
  UNIQUE KEY `uq_category_name` (`name`),
  KEY `idx_category_active_order` (`is_active`,`display_order`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Tabla maestra de categorías para estructurar el catálogo de servicios.';

-- Volcando datos para la tabla estetica_carolinamora.service_category: ~4 rows (aproximadamente)
INSERT IGNORE INTO `service_category` (`category_id`, `name`, `description`, `icon_url`, `display_order`, `is_active`, `created_at`, `updated_at`) VALUES
	(1, 'Estética Facial y Avanzada', 'Tratamientos avanzados de cuidado del rostro, regeneración celular e hidratación profunda.', 'assets/icons/facial-avanzada.svg', 1, 1, '2026-06-07 09:47:02', '2026-11-29 16:14:51'),
	(2, 'Micropigmentación', 'Procedimientos de maquillaje permanente e hiperrealista para el diseño de cejas, ojos y labios.', 'assets/icons/micropigmentacion.svg', 2, 1, '2026-06-07 09:47:02', '2026-11-29 16:14:51'),
	(3, 'Cejas, Pestañas y Cera', 'Servicios de diseño de mirada, laminados, lifting y técnicas de depilación tradicional.', 'assets/icons/cejas-pestanas.svg', 3, 1, '2026-06-07 09:47:02', '2026-11-29 16:14:51'),
	(4, 'Depilación Láser', 'Tratamientos corporales y faciales de depilación definitiva mediante tecnología láser.', 'assets/icons/depilacion-laser.svg', 4, 1, '2026-06-07 09:47:02', '2026-11-29 16:14:51');

-- Volcando estructura para tabla estetica_carolinamora.service_media
CREATE TABLE IF NOT EXISTS `service_media` (
  `service_media_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `service_id` int(10) unsigned NOT NULL COMMENT 'FK estricta a service.service_id (INT UNSIGNED).',
  `media_id` bigint(20) unsigned NOT NULL COMMENT 'FK estricta a media_asset.media_id.',
  `display_order` smallint(5) unsigned NOT NULL DEFAULT 0 COMMENT 'Posición dentro del carrusel (0, 1, 2...).',
  `is_cover` tinyint(1) NOT NULL DEFAULT 0 COMMENT '1 = Portada principal mostrada en la tarjeta del catálogo.',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`service_media_id`),
  UNIQUE KEY `uq_service_media` (`service_id`,`media_id`),
  KEY `idx_service_media_order` (`service_id`,`display_order`),
  KEY `idx_service_media_cover` (`service_id`,`is_cover`),
  KEY `fk_sm_media` (`media_id`),
  CONSTRAINT `fk_sm_media` FOREIGN KEY (`media_id`) REFERENCES `media_asset` (`media_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_sm_service` FOREIGN KEY (`service_id`) REFERENCES `service` (`service_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Tabla puente entre servicios y sus fotos/videos de carrusel.';

-- Volcando datos para la tabla estetica_carolinamora.service_media: ~0 rows (aproximadamente)
INSERT IGNORE INTO `service_media` (`service_media_id`, `service_id`, `media_id`, `display_order`, `is_cover`, `created_at`) VALUES
	(1, 5, 1, 0, 1, '2026-12-06 13:51:50');

-- Volcando estructura para tabla estetica_carolinamora.service_rating
CREATE TABLE IF NOT EXISTS `service_rating` (
  `rating_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT COMMENT 'Llave primaria secuencial del registro de calificación post-servicio.',
  `appointment_id` bigint(20) unsigned NOT NULL COMMENT 'Llave foránea vinculada a la cita completada que origina la encuesta.',
  `client_profile_id` bigint(20) unsigned NOT NULL COMMENT 'Llave foránea que identifica al cliente evaluador.',
  `professional_profile_id` bigint(20) unsigned NOT NULL COMMENT 'Llave foránea que identifica al especialista evaluado.',
  `score` tinyint(3) unsigned NOT NULL COMMENT 'Calificación numérica otorgada por el cliente [1, 5] estrellas.',
  `comments` text DEFAULT NULL COMMENT 'Observaciones textuales libres provistas por el cliente.',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() COMMENT 'Timestamp exacto del registro de la reseña.',
  `is_visible` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`rating_id`),
  UNIQUE KEY `uq_rating_appointment_client` (`appointment_id`,`client_profile_id`),
  KEY `fk_rating_client` (`client_profile_id`),
  KEY `fk_rating_professional` (`professional_profile_id`),
  KEY `idx_rating_professional_avg` (`professional_profile_id`,`score`),
  KEY `idx_rating_timeline` (`created_at`),
  CONSTRAINT `fk_rating_appointment` FOREIGN KEY (`appointment_id`) REFERENCES `appointment` (`appointment_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rating_client` FOREIGN KEY (`client_profile_id`) REFERENCES `client_profile` (`client_profile_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rating_professional` FOREIGN KEY (`professional_profile_id`) REFERENCES `professional_profile` (`professional_profile_id`) ON DELETE CASCADE,
  CONSTRAINT `chk_rating_score` CHECK (`score` between 1 and 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Registro inmutable de calificaciones post-servicio emitidas por los clientes.';

-- Volcando datos para la tabla estetica_carolinamora.service_rating: ~0 rows (aproximadamente)

-- Volcando estructura para tabla estetica_carolinamora.service_recommended_product
CREATE TABLE IF NOT EXISTS `service_recommended_product` (
  `recommendation_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `service_id` int(10) unsigned NOT NULL COMMENT 'Servicio al que se recomienda el producto.',
  `product_id` int(11) NOT NULL COMMENT 'Producto recomendado (match exacto con product.id INT).',
  `usage_moment` enum('BEFORE','AFTER','BOTH') NOT NULL DEFAULT 'AFTER' COMMENT 'Momento recomendado de uso respecto al servicio.',
  `times_purchased` int(10) unsigned NOT NULL DEFAULT 0 COMMENT 'Contador acumulado de compras asociadas al servicio.',
  `display_order` smallint(5) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`recommendation_id`),
  UNIQUE KEY `uq_service_rec_product` (`service_id`,`product_id`),
  KEY `idx_srp_service_order` (`service_id`,`display_order`,`times_purchased`),
  KEY `fk_srp_product` (`product_id`),
  CONSTRAINT `fk_srp_product` FOREIGN KEY (`product_id`) REFERENCES `product` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_srp_service` FOREIGN KEY (`service_id`) REFERENCES `service` (`service_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Productos recomendados para antes/después de un servicio y ranking de los más comprados.';

-- Volcando datos para la tabla estetica_carolinamora.service_recommended_product: ~0 rows (aproximadamente)

-- Volcando estructura para tabla estetica_carolinamora.system_audit_log
CREATE TABLE IF NOT EXISTS `system_audit_log` (
  `audit_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT COMMENT 'Llave primaria atómica de auditoría.',
  `user_id` bigint(20) unsigned DEFAULT NULL COMMENT 'Identidad del usuario operador (NULL si fue del sistema/cron).',
  `action_type` enum('CREATE','UPDATE','DELETE','AUTH_LOGIN','AUTH_LOGOUT','SECURITY_BREACH') NOT NULL COMMENT 'Operación de datos o evento perimetral ejecutado.',
  `target_table` varchar(100) NOT NULL COMMENT 'Tabla física del esquema que sufrió la mutación.',
  `record_id` bigint(20) unsigned DEFAULT NULL COMMENT 'Llave primaria del registro alterado para trazabilidad forense.',
  `pre_mutation_state` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT 'Fotografía JSON del registro ANTES del cambio (NULL en CREATE).' CHECK (json_valid(`pre_mutation_state`)),
  `post_mutation_state` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT 'Fotografía JSON del registro DESPUÉS del cambio (NULL en DELETE).' CHECK (json_valid(`post_mutation_state`)),
  `client_metadata` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL COMMENT 'Metadatos de red del emisor (IP, User Agent, Endpoint, Geolocalización).' CHECK (json_valid(`client_metadata`)),
  `executed_at` timestamp NOT NULL DEFAULT current_timestamp() COMMENT 'Fecha y hora milimétrica del evento de auditoría.',
  PRIMARY KEY (`audit_id`),
  KEY `fk_audit_log_user` (`user_id`),
  KEY `idx_audit_forensic_timeline` (`target_table`,`record_id`,`executed_at`),
  CONSTRAINT `fk_audit_log_user` FOREIGN KEY (`user_id`) REFERENCES `user` (`user_id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Bitácora inmutable de Auditoría y Captura de Cambios (CDC) para cumplimiento normativo y seguridad informática.';

-- Volcando datos para la tabla estetica_carolinamora.system_audit_log: ~14 rows (aproximadamente)
INSERT IGNORE INTO `system_audit_log` (`audit_id`, `user_id`, `action_type`, `target_table`, `record_id`, `pre_mutation_state`, `post_mutation_state`, `client_metadata`, `executed_at`) VALUES
	(1, 1, '', 'product_supplier', 1, '{"id":1,"name":"distribuidor dermanat","tax_id":null,"contact_name":"vendedor","phone":"323456789","email":"proveedor2@prueba.com","address":null,"notes":null,"created_at":"2026-08-11 05:58:43","products_count":0}', '{"id":1,"name":"distribuidor dermanat","tax_id":null,"contact_name":"vendedor","phone":"323456789","email":"proveedor@prueba.com","address":null,"notes":null,"created_at":"2026-08-11 05:58:43","products_count":0}', '{"ip":"::1","user_agent":"Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36"}', '2026-11-29 16:59:04'),
	(2, 1, '', 'appointment', 1, '{}', '{"appointment_id":1,"client_profile_id":6,"professional_profile_id":1,"service_id":5,"scheduled_timestamp":"2026-12-03 09:00:00","final_price":0,"status":"CONFIRMED"}', '{"ip":"::1","user_agent":"Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36"}', '2026-12-02 13:24:38'),
	(3, 1, '', 'appointment', 2, '{}', '{"appointment_id":2,"client_profile_id":8,"professional_profile_id":1,"service_id":10,"scheduled_timestamp":"2026-12-03 10:30:00","final_price":0,"status":"CONFIRMED"}', '{"ip":"::1","user_agent":"Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36"}', '2026-12-02 13:29:57'),
	(4, 1, '', 'appointment', 3, '{}', '{"appointment_id":3,"client_profile_id":9,"professional_profile_id":1,"service_id":10,"scheduled_timestamp":"2026-12-03 14:00:00","final_price":0,"status":"CONFIRMED"}', '{"ip":"::1","user_agent":"Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36"}', '2026-12-02 13:31:55'),
	(5, 1, '', 'appointment', 4, '{}', '{"appointment_id":4,"client_profile_id":10,"professional_profile_id":1,"service_id":8,"scheduled_timestamp":"2026-12-04 09:00:00","final_price":0,"status":"CONFIRMED"}', '{"ip":"::1","user_agent":"Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36"}', '2026-12-02 13:34:25'),
	(6, 1, '', 'appointment', 5, '{}', '{"appointment_id":5,"client_profile_id":11,"professional_profile_id":1,"service_id":10,"scheduled_timestamp":"2026-12-04 14:00:00","final_price":0,"status":"CONFIRMED"}', '{"ip":"::1","user_agent":"Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36"}', '2026-12-02 13:37:30'),
	(7, 1, '', 'work_schedule', 1, '{}', '{"professional_profile_id":1,"branch_id":1,"active_days":6,"inactive_days":[0]}', '{"ip":"::1","user_agent":"Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0"}', '2026-12-02 21:28:26'),
	(8, 1, '', 'appointment', 6, '{}', '{"appointment_id":6,"client_profile_id":13,"professional_profile_id":1,"service_ids":[10,4],"services":["Cejas Mixtas","Baby Botox"],"scheduled_timestamp":"2026-12-05 09:00:00","estimated_end_timestamp":"2026-12-05 12:05:00","total_duration_minutes":185,"total_base_price":0,"final_price":0,"status":"CONFIRMED"}', '{"ip":"::1","user_agent":"Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0"}', '2026-12-04 23:01:44'),
	(9, 1, '', 'appointment', 7, '{}', '{"appointment_id":7,"client_profile_id":11,"professional_profile_id":1,"service_ids":[4,5],"services":["Baby Botox","Aumento de Labios"],"scheduled_timestamp":"2026-12-05 14:00:00","estimated_end_timestamp":"2026-12-05 16:00:00","total_duration_minutes":120,"total_base_price":0,"final_price":0,"status":"CONFIRMED"}', '{"ip":"::1","user_agent":"Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0"}', '2026-12-04 23:24:08'),
	(10, 1, '', 'appointment', 6, '{"appointment_id":6,"status":"CONFIRMED"}', '{"appointment_id":6,"status":"IN_PROGRESS"}', '{"ip":"::1","user_agent":"Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0"}', '2026-12-05 16:41:46'),
	(11, 1, '', 'appointment', 1, '{}', '{"appointment_id":1,"client_profile_id":13,"professional_profile_id":1,"service_ids":[9,4],"services":["Cejas Efecto Polvo","Baby Botox"],"scheduled_timestamp":"2026-12-07 09:00:00","estimated_end_timestamp":"2026-12-07 12:05:00","total_duration_minutes":185,"total_base_price":0,"final_price":0,"status":"CONFIRMED"}', '{"ip":"::1","user_agent":"Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36"}', '2026-12-05 21:59:32'),
	(12, 1, '', 'service_media', 1, '{}', '{"owner_type":"SERVICE","owner_id":5,"media_type":"IMAGE","path":"storage/media/images/8543369b-128b-4657-b96d-83cd45803f6e.webp"}', '{"ip":"::1","user_agent":"Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0"}', '2026-12-06 13:51:50'),
	(13, NULL, '', 'service', 5, '{"service_id":5,"category_id":1,"category_name":"Estética Facial y Avanzada","name":"Aumento de Labios","description":"Perfilado y volumen de labios con ácido hialurónico.","duration_minutes":60,"base_price":"0.00","cleanup_margin_minutes":15,"is_active":1,"created_at":"2026-06-07 04:47:45","updated_at":"2026-06-07 04:47:45","media":[{"media_id":1,"media_type":"IMAGE","source_type":"LOCAL_UPLOAD","url_or_path":"storage/media/images/8543369b-128b-4657-b96d-83cd45803f6e.webp","thumbnail_path":null,"mime_type":"image/webp","file_size_bytes":130630,"duration_seconds":null,"caption":null,"display_order":0,"is_cover":true}],"recommended_products":[]}', '{"service_id":5,"category_id":1,"category_name":"Estética Facial y Avanzada","name":"Aumento de Labios","description":"Perfilado y volumen de labios con ácido hialurónico.","duration_minutes":60,"base_price":"1.00","cleanup_margin_minutes":15,"is_active":1,"created_at":"2026-06-07 04:47:45","updated_at":"2026-12-06 08:52:33","media":[{"media_id":1,"media_type":"IMAGE","source_type":"LOCAL_UPLOAD","url_or_path":"storage/media/images/8543369b-128b-4657-b96d-83cd45803f6e.webp","thumbnail_path":null,"mime_type":"image/webp","file_size_bytes":130630,"duration_seconds":null,"caption":null,"display_order":0,"is_cover":true}],"recommended_products":[]}', '{"ip":"::1","user_agent":"Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0"}', '2026-12-06 13:52:33'),
	(14, 12, '', 'appointment', 2, '{}', '{"appointment_id":2,"client_profile_id":12,"professional_profile_id":1,"service_ids":[5],"services":["Aumento de Labios"],"scheduled_timestamp":"2026-12-07 12:30:00","estimated_end_timestamp":"2026-12-07 13:30:00","total_duration_minutes":60,"total_base_price":1,"final_price":1,"status":"PENDING"}', '{"ip":"::1","user_agent":"Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0"}', '2026-12-06 23:12:00');

-- Volcando estructura para tabla estetica_carolinamora.user
CREATE TABLE IF NOT EXISTS `user` (
  `user_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT COMMENT 'Llave primaria autocorrelativa global de la identidad de usuario.',
  `email` varchar(191) NOT NULL COMMENT 'Dirección de correo electrónico único. Login Credential principal en la PWA.',
  `password_hash` varchar(255) NOT NULL COMMENT 'Hash seguro de la contraseña (BCrypt/Argon2id).',
  `auth_phone` varchar(20) NOT NULL COMMENT 'Número telefónico E.164. Identificador único para el Webhook del Bot de WhatsApp.',
  `first_name` varchar(100) NOT NULL COMMENT 'Nombres del usuario.',
  `last_name` varchar(100) NOT NULL COMMENT 'Apellidos del usuario.',
  `account_status` enum('ACTIVE','SUSPENDED','PENDING_VERIFICATION') NOT NULL DEFAULT 'PENDING_VERIFICATION' COMMENT 'Máquina de estados de la cuenta.',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() COMMENT 'Timestamp de la creación de la identidad de autenticación.',
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp() COMMENT 'Timestamp de la última modificación física del registro.',
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `uq_user_email` (`email`),
  UNIQUE KEY `uq_user_auth_phone` (`auth_phone`),
  KEY `idx_user_search` (`last_name`,`first_name`),
  CONSTRAINT `chk_user_email_format` CHECK (`email` like '%@%.%')
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Identidades de autenticación centrales desvinculadas de la lógica comercial (RBAC Base).';

-- Volcando datos para la tabla estetica_carolinamora.user: ~10 rows (aproximadamente)
INSERT IGNORE INTO `user` (`user_id`, `email`, `password_hash`, `auth_phone`, `first_name`, `last_name`, `account_status`, `created_at`, `updated_at`) VALUES
	(1, 'admin@estetica.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+573001234567', 'Carolina', 'Mora', 'ACTIVE', '2026-06-06 17:30:26', '2026-06-20 16:30:41'),
	(3, 'recepcion@estetica.com', '$2y$12$8S8Lj6QCLzjYsy7OsGrJk.bcaOKgKxb5a/uiPt/nDwSZdZg5WvS9m', '3112345678', 'recepcionista', '', 'ACTIVE', '2026-11-29 21:43:32', '2026-11-29 21:43:32'),
	(4, 'cliente@estetica.com', '$2y$12$1RwQ9gGMvdUO2Nb.eq1v.Od3jRNtvTcfcp7tyl6aPqc4L6Ydlx5xO', '3110000000', 'cliente', 'generico', 'ACTIVE', '2026-11-29 23:07:29', '2026-12-02 21:38:29'),
	(6, 'email@generico.com', '$2y$12$R2R0vn5Pp9tIQ6VQOmyBj.Vx7qKkSVKHn29xjMwA/MAD/GX3DczBy', '3110000001', 'kathe', '', 'ACTIVE', '2026-12-02 13:23:57', '2026-12-02 13:23:57'),
	(8, 'email2@generico.com', '$2y$12$61qV0x0GX4BzSoaaTzDCBecECSqUVgkmP7V.mVM8c6aYa4kuO1hSW', '3110000002', 'Vanesa Nancy', '', 'ACTIVE', '2026-12-02 13:27:41', '2026-12-02 13:27:41'),
	(9, 'email3@generico.com', '$2y$12$BEjboUnWSeDbehZ/iHqK8.AAcKUSG5g2IDSHfeksNO6pU5/4PJnZe', '3110000003', 'Alicia', '', 'ACTIVE', '2026-12-02 13:30:48', '2026-12-02 13:30:48'),
	(10, 'email4@generico.com', '$2y$12$HjwzTM1rIFzUopxsy8Z6Q.pPUW2EJIliNTGBlvq6tTc1s7QMVVn7a', '3110000004', 'Cliente Tumaco', '', 'ACTIVE', '2026-12-02 13:33:20', '2026-12-02 13:33:20'),
	(11, 'email5@generico.com', '$2y$12$lp6gMr9up/eEcjSWkhqT/uwo49lQ3oUqTe4URL7bcyKZVkL1MSRNm', '3110000005', 'paola', '', 'ACTIVE', '2026-12-02 13:35:23', '2026-12-02 13:35:23'),
	(12, 'email6@generico.com', '$2y$12$zEJ4PKScoUkdL1v7NeXvDuRXDA5SEqpALGlvN4iQRxQwX/Ms752sG', '3110000006', 'Cliente Llorente', '', 'ACTIVE', '2026-12-02 13:38:11', '2026-12-06 22:29:39'),
	(13, 'email7@generico.com', '$2y$12$ank0JnAvPpKJ3Cpl3gNE1udTY77ZsXmS2dEEVJCW7jXWk9qFFebXi', '3110000007', 'Laura', 'Alejandra', 'ACTIVE', '2026-12-02 21:07:50', '2026-12-02 21:26:01');

-- Volcando estructura para tabla estetica_carolinamora.user_role
CREATE TABLE IF NOT EXISTS `user_role` (
  `user_id` bigint(20) unsigned NOT NULL COMMENT 'Llave foránea que conecta con user.user_id.',
  `role_id` int(10) unsigned NOT NULL COMMENT 'Llave foránea que conecta con role.role_id.',
  `assigned_at` timestamp NOT NULL DEFAULT current_timestamp() COMMENT 'Fecha y hora exacta de la asignación del rol al usuario.',
  PRIMARY KEY (`user_id`,`role_id`),
  KEY `idx_user_role_role_id` (`role_id`),
  CONSTRAINT `fk_user_role_role` FOREIGN KEY (`role_id`) REFERENCES `role` (`role_id`),
  CONSTRAINT `fk_user_role_user` FOREIGN KEY (`user_id`) REFERENCES `user` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Tabla asociativa N:M que mapea los roles activos asignados a los usuarios del sistema.';

-- Volcando datos para la tabla estetica_carolinamora.user_role: ~9 rows (aproximadamente)
INSERT IGNORE INTO `user_role` (`user_id`, `role_id`, `assigned_at`) VALUES
	(1, 1, '2026-06-14 11:57:44'),
	(3, 4, '2026-11-29 21:43:32'),
	(4, 5, '2026-11-29 23:07:29'),
	(6, 5, '2026-12-02 13:23:57'),
	(8, 5, '2026-12-02 13:27:41'),
	(9, 5, '2026-12-02 13:30:48'),
	(10, 5, '2026-12-02 13:33:20'),
	(11, 5, '2026-12-02 13:35:23'),
	(12, 5, '2026-12-02 13:38:11'),
	(13, 5, '2026-12-02 21:07:50');

-- Volcando estructura para tabla estetica_carolinamora.user_session
CREATE TABLE IF NOT EXISTS `user_session` (
  `session_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT COMMENT 'Llave primaria única de la sesión activa.',
  `user_id` bigint(20) unsigned NOT NULL COMMENT 'Llave foránea vinculada al usuario dueño de la sesión.',
  `jwt_token_hash` varchar(64) NOT NULL COMMENT 'Hash SHA-256 del token JWT para validaciones rápidas de revocación.',
  `ip_address` varchar(45) NOT NULL COMMENT 'Dirección IP de origen compatible con IPv4 e IPv6.',
  `user_agent` text NOT NULL COMMENT 'Metadatos crudos del navegador y dispositivo emisor.',
  `expires_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp() COMMENT 'Fecha y hora de expiración física de la sesión.',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() COMMENT 'Fecha de login de la sesión.',
  PRIMARY KEY (`session_id`),
  UNIQUE KEY `uq_user_session_token` (`jwt_token_hash`),
  KEY `idx_user_session_user_expires` (`user_id`,`expires_at`),
  CONSTRAINT `fk_user_session_user` FOREIGN KEY (`user_id`) REFERENCES `user` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Control y persistencia de estados de sesiones Web para revocación de tokens y auditoría perimetral.';

-- Volcando datos para la tabla estetica_carolinamora.user_session: ~0 rows (aproximadamente)

-- Volcando estructura para tabla estetica_carolinamora.wa_chat_session
CREATE TABLE IF NOT EXISTS `wa_chat_session` (
  `chat_session_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT COMMENT 'Llave primaria de la sesión transaccional de mensajería.',
  `phone_number` varchar(20) NOT NULL COMMENT 'Identificador telefónico único del usuario de WhatsApp en formato E.164.',
  `current_node_code` varchar(50) NOT NULL DEFAULT 'START_NODE' COMMENT 'Código del nodo actual del árbol conversacional (ej: CHOOSE_DATE).',
  `session_context` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT 'Payload de estado transaccional intermedio.' CHECK (json_valid(`session_context`)),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() COMMENT 'Fecha de inicialización del chat.',
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp() COMMENT 'Última interacción registrada del usuario con el webhook.',
  PRIMARY KEY (`chat_session_id`),
  UNIQUE KEY `uq_wa_chat_phone` (`phone_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Máquina de estados persistente asíncrona para el control de flujos conversacionales del chatbot.';

-- Volcando datos para la tabla estetica_carolinamora.wa_chat_session: ~0 rows (aproximadamente)

-- Volcando estructura para tabla estetica_carolinamora.wa_message_log
CREATE TABLE IF NOT EXISTS `wa_message_log` (
  `message_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT COMMENT 'Llave primaria secuencial del log atómico de mensajería.',
  `chat_session_id` bigint(20) unsigned NOT NULL COMMENT 'Llave foránea vinculada a la sesión de chat propietaria del mensaje.',
  `direction` enum('INBOUND','OUTBOUND') NOT NULL COMMENT 'Dirección de la transmisión.',
  `message_body` text NOT NULL COMMENT 'Contenido textual o metadatos de la carga enviada o recibida.',
  `whatsapp_api_message_id` varchar(150) NOT NULL COMMENT 'Identificador canónico único retornado por la API de Meta Cloud.',
  `delivery_status` enum('SENT','DELIVERED','READ','FAILED') NOT NULL DEFAULT 'SENT' COMMENT 'Estado dinámico de confirmación de entrega.',
  `sent_at` timestamp NOT NULL DEFAULT current_timestamp() COMMENT 'Fecha y hora exacta del envío o recepción del evento.',
  PRIMARY KEY (`message_id`),
  UNIQUE KEY `uq_wa_api_msg_id` (`whatsapp_api_message_id`),
  KEY `fk_wa_msg_log_session` (`chat_session_id`),
  CONSTRAINT `fk_wa_msg_log_session` FOREIGN KEY (`chat_session_id`) REFERENCES `wa_chat_session` (`chat_session_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Historial físico completo e inmutable de la mensajería del canal oficial de WhatsApp Business API.';

-- Volcando datos para la tabla estetica_carolinamora.wa_message_log: ~0 rows (aproximadamente)

-- Volcando estructura para tabla estetica_carolinamora.wa_notification_queue
CREATE TABLE IF NOT EXISTS `wa_notification_queue` (
  `queue_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT COMMENT 'Llave primaria correlativa de la cola de envíos salientes.',
  `template_id` int(10) unsigned NOT NULL COMMENT 'Llave foránea que determina la plantilla HSM a utilizar.',
  `recipient_phone` varchar(20) NOT NULL COMMENT 'Teléfono de destino en formato E.164.',
  `dynamic_parameters` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL COMMENT 'Arreglo JSON ordenado con valores dinámicos de la plantilla (ej: ["Maria", "15:00"]).' CHECK (json_valid(`dynamic_parameters`)),
  `scheduled_send_time` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp() COMMENT 'Fecha y hora programada para el despacho.',
  `processing_status` enum('QUEUED','PROCESSING','SENT','FAILED') NOT NULL DEFAULT 'QUEUED' COMMENT 'Control de estados de procesamiento de la cola asíncrona.',
  `retry_count` int(10) unsigned NOT NULL DEFAULT 0 COMMENT 'Contador interno de intentos fallidos de transmisión.',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() COMMENT 'Fecha de inserción en cola de envío.',
  PRIMARY KEY (`queue_id`),
  KEY `fk_wa_queue_template` (`template_id`),
  KEY `idx_wa_queue_worker` (`processing_status`,`scheduled_send_time`),
  CONSTRAINT `fk_wa_queue_template` FOREIGN KEY (`template_id`) REFERENCES `wa_template` (`template_id`),
  CONSTRAINT `chk_wa_retry_limit` CHECK (`retry_count` <= 5)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Cola transaccional persistente para el despacho asíncrono masivo de recordatorios automatizados.';

-- Volcando datos para la tabla estetica_carolinamora.wa_notification_queue: ~7 rows (aproximadamente)
INSERT IGNORE INTO `wa_notification_queue` (`queue_id`, `template_id`, `recipient_phone`, `dynamic_parameters`, `scheduled_send_time`, `processing_status`, `retry_count`, `created_at`) VALUES
	(1, 1, '3110000001', '{"client_name":"kathe","service_name":"Aumento de Labios","date":"2026-12-03","time":"09:00","professional_name":"Carolina Mora","appointment_id":1,"branch_name":"Carolina Mora Estetica y SPA"}', '2026-12-02 13:24:38', 'QUEUED', 0, '2026-12-02 13:24:38'),
	(2, 1, '3110000002', '{"client_name":"Vanesa Nancy","service_name":"Cejas Mixtas","date":"2026-12-03","time":"10:30","professional_name":"Carolina Mora","appointment_id":2,"branch_name":"Carolina Mora Estetica y SPA"}', '2026-12-02 13:29:57', 'QUEUED', 0, '2026-12-02 13:29:57'),
	(3, 1, '3110000003', '{"client_name":"Alicia","service_name":"Cejas Mixtas","date":"2026-12-03","time":"14:00","professional_name":"Carolina Mora","appointment_id":3,"branch_name":"Carolina Mora Estetica y SPA"}', '2026-12-02 13:31:55', 'QUEUED', 0, '2026-12-02 13:31:55'),
	(4, 1, '3110000004', '{"client_name":"Cliente Tumaco","service_name":"Cejas Sombreadas","date":"2026-12-04","time":"09:00","professional_name":"Carolina Mora","appointment_id":4,"branch_name":"Carolina Mora Estetica y SPA"}', '2026-12-02 13:34:25', 'QUEUED', 0, '2026-12-02 13:34:25'),
	(5, 1, '3110000005', '{"client_name":"paola","service_name":"Cejas Mixtas","date":"2026-12-04","time":"14:00","professional_name":"Carolina Mora","appointment_id":5,"branch_name":"Carolina Mora Estetica y SPA"}', '2026-12-02 13:37:30', 'QUEUED', 0, '2026-12-02 13:37:30'),
	(6, 1, '3110000007', '{"client_name":"Laura Alejandra","service_name":"Cejas Mixtas, Baby Botox","date":"2026-12-05","time":"09:00","professional_name":"Carolina Mora","appointment_id":6,"branch_name":"Carolina Mora Estetica y SPA"}', '2026-12-04 23:01:44', 'QUEUED', 0, '2026-12-04 23:01:44'),
	(7, 1, '3110000005', '{"client_name":"paola","service_name":"Baby Botox, Aumento de Labios","date":"2026-12-05","time":"14:00","professional_name":"Carolina Mora","appointment_id":7,"branch_name":"Carolina Mora Estetica y SPA"}', '2026-12-04 23:24:08', 'QUEUED', 0, '2026-12-04 23:24:08'),
	(8, 1, '3110000007', '{"client_name":"Laura Alejandra","service_name":"Cejas Efecto Polvo, Baby Botox","date":"2026-12-07","time":"09:00","professional_name":"Carolina Mora","appointment_id":1,"branch_name":"Carolina Mora Estetica y SPA"}', '2026-12-05 21:59:32', 'QUEUED', 0, '2026-12-05 21:59:32'),
	(9, 1, '3110000006', '{"client_name":"Cliente Llorente","service_name":"Aumento de Labios","date":"2026-12-07","time":"12:30","professional_name":"Carolina Mora","appointment_id":2,"branch_name":"Carolina Mora Estetica y SPA"}', '2026-12-06 23:12:00', 'QUEUED', 0, '2026-12-06 23:12:00');

-- Volcando estructura para tabla estetica_carolinamora.wa_template
CREATE TABLE IF NOT EXISTS `wa_template` (
  `template_id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'Llave primaria del catálogo de plantillas HSM.',
  `template_code` varchar(100) NOT NULL COMMENT 'Nombre o código identificador único en Meta Business Manager.',
  `language_code` varchar(10) NOT NULL DEFAULT 'es' COMMENT 'Código ISO del idioma (ej: es, en).',
  `template_body` text NOT NULL COMMENT 'Cuerpo con variables posicionales (ej: Hola {{1}}, tu cita es el {{2}}).',
  `meta_status` enum('APPROVED','PENDING','REJECTED') NOT NULL DEFAULT 'PENDING' COMMENT 'Estado de homologación del recurso en Meta Cloud.',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() COMMENT 'Fecha de registro interno del recurso.',
  PRIMARY KEY (`template_id`),
  UNIQUE KEY `uq_wa_template_code_lang` (`template_code`,`language_code`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Catálogo paramétrico de plantillas HSM autorizadas por Meta para notificaciones salientes.';

-- Volcando datos para la tabla estetica_carolinamora.wa_template: ~0 rows (aproximadamente)
INSERT IGNORE INTO `wa_template` (`template_id`, `template_code`, `language_code`, `template_body`, `meta_status`, `created_at`) VALUES
	(1, 'appointment_confirmation', 'es', 'Hola {{1}}, tu cita para {{2}} el {{3}} a las {{4}} con {{5}} ha sido agendada con éxito en Carolina Mora Estética.', 'APPROVED', '2026-11-28 09:59:04');

-- Volcando estructura para tabla estetica_carolinamora.work_schedule
CREATE TABLE IF NOT EXISTS `work_schedule` (
  `work_schedule_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT COMMENT 'Llave primaria autocorrelativa de la regla horaria.',
  `professional_profile_id` bigint(20) unsigned NOT NULL COMMENT 'Llave foránea vinculada al profesional dueño de la cuadrícula horaria.',
  `branch_id` int(10) unsigned NOT NULL COMMENT 'Llave foránea vinculada a la sucursal física donde opera en este bloque horario.',
  `day_of_week` tinyint(3) unsigned NOT NULL COMMENT 'Día de la semana (0 = Domingo a 6 = Sábado).',
  `start_time` time NOT NULL COMMENT 'Hora de inicio de la jornada laboral ordinaria.',
  `end_time` time NOT NULL COMMENT 'Hora de finalización de la jornada de trabajo.',
  `lunch_start_time` time DEFAULT NULL COMMENT 'Hora de inicio del descanso/almuerzo (no disponible para citas).',
  `lunch_end_time` time DEFAULT NULL COMMENT 'Hora de finalización del periodo de descanso/almuerzo.',
  PRIMARY KEY (`work_schedule_id`),
  KEY `fk_work_schedule_professional` (`professional_profile_id`),
  KEY `idx_schedule_matrix` (`branch_id`,`day_of_week`,`professional_profile_id`),
  CONSTRAINT `fk_work_schedule_branch` FOREIGN KEY (`branch_id`) REFERENCES `branch` (`branch_id`),
  CONSTRAINT `fk_work_schedule_professional` FOREIGN KEY (`professional_profile_id`) REFERENCES `professional_profile` (`professional_profile_id`) ON DELETE CASCADE,
  CONSTRAINT `chk_work_day` CHECK (`day_of_week` between 0 and 6),
  CONSTRAINT `chk_work_hours` CHECK (`end_time` > `start_time`),
  CONSTRAINT `chk_lunch_hours` CHECK (`lunch_end_time` > `lunch_start_time` or `lunch_start_time` is null)
) ENGINE=InnoDB AUTO_INCREMENT=31 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Malla horaria maestra semanal de prestación de servicios por especialista y sucursal.';

-- Volcando datos para la tabla estetica_carolinamora.work_schedule: ~6 rows (aproximadamente)
INSERT IGNORE INTO `work_schedule` (`work_schedule_id`, `professional_profile_id`, `branch_id`, `day_of_week`, `start_time`, `end_time`, `lunch_start_time`, `lunch_end_time`) VALUES
	(25, 1, 1, 1, '09:00:00', '17:00:00', NULL, NULL),
	(26, 1, 1, 2, '09:00:00', '17:00:00', NULL, NULL),
	(27, 1, 1, 3, '09:00:00', '17:00:00', NULL, NULL),
	(28, 1, 1, 4, '09:00:00', '17:00:00', NULL, NULL),
	(29, 1, 1, 5, '09:00:00', '18:00:00', NULL, NULL),
	(30, 1, 1, 6, '09:00:00', '17:00:00', NULL, NULL);

/*!40103 SET TIME_ZONE=IFNULL(@OLD_TIME_ZONE, 'system') */;
/*!40101 SET SQL_MODE=IFNULL(@OLD_SQL_MODE, '') */;
/*!40014 SET FOREIGN_KEY_CHECKS=IFNULL(@OLD_FOREIGN_KEY_CHECKS, 1) */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40111 SET SQL_NOTES=IFNULL(@OLD_SQL_NOTES, 1) */;
