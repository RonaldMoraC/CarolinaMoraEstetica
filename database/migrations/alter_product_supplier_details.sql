-- Migración: Ampliar tabla product_supplier con campos comerciales y unicidad de nombre
-- Estética Carolina Mora - Módulo de Inventario

ALTER TABLE `product_supplier`
    ADD COLUMN `tax_id` VARCHAR(30) NULL DEFAULT NULL COMMENT 'NIT o identificación fiscal del proveedor' AFTER `name`,
    ADD COLUMN `address` VARCHAR(255) NULL DEFAULT NULL COMMENT 'Dirección física o punto de despacho' AFTER `email`,
    ADD COLUMN `notes` VARCHAR(500) NULL DEFAULT NULL COMMENT 'Observaciones comerciales, condiciones de pago o entrega' AFTER `address`,
    ADD UNIQUE KEY `uq_supplier_name` (`name`);
