-- ============================================================
-- Migración: Tabla loyalty_tier (F-11 v2.0 - Tiers Dinámicos)
-- Proyecto: Estética Carolina Mora
-- Fecha: 2026-11-19
-- ============================================================

CREATE TABLE IF NOT EXISTS loyalty_tier (
    tier_id              INT UNSIGNED         AUTO_INCREMENT PRIMARY KEY,
    code                 VARCHAR(50)          NOT NULL UNIQUE,
    name                 VARCHAR(100)         NOT NULL,
    icon                 VARCHAR(10)          NOT NULL DEFAULT '🥉',
    min_visits           INT UNSIGNED         NOT NULL DEFAULT 0,
    discount_percentage  INT UNSIGNED         NOT NULL DEFAULT 0,
    badge_class          VARCHAR(255)         NULL,
    gradient             VARCHAR(255)         NULL,
    benefits             JSON                 NULL,
    is_active            TINYINT(1) UNSIGNED  NOT NULL DEFAULT 1,
    created_at           DATETIME             NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at           DATETIME             NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_is_active_min_visits (is_active, min_visits)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Tiers del Programa de Fidelidad - Administrables desde el panel';

-- Datos semilla (INSERT IGNORE para idempotencia)
INSERT IGNORE INTO loyalty_tier
    (code, name, icon, min_visits, discount_percentage, badge_class, gradient, benefits, is_active)
VALUES
(
    'BRONCE',
    'Nivel Bronce',
    '🥉',
    0,
    0,
    'bg-amber-100 text-amber-800 dark:bg-amber-950/40 dark:text-amber-300 border border-amber-300/40',
    'from-amber-600 via-yellow-700 to-amber-800',
    '["Acceso al catálogo completo y agendamiento 24/7","Recordatorios de citas mediante notificaciones web PWA","Promociones y ofertas de temporada"]',
    1
),
(
    'PLATA',
    'Nivel Plata',
    '🥈',
    3,
    5,
    'bg-slate-100 text-slate-800 dark:bg-white/10 dark:text-slate-200 border border-slate-300/50',
    'from-slate-600 via-slate-500 to-zinc-700',
    '["5% de descuento automático en cualquier servicio","Atención preferencial y prioridad en reprogramaciones","Historial estético digital y recomendaciones personalizadas"]',
    1
),
(
    'ORO',
    'Nivel Oro',
    '🥇',
    6,
    10,
    'bg-yellow-100 text-yellow-800 dark:bg-yellow-950/40 dark:text-yellow-300 border border-yellow-400/50',
    'from-amber-500 via-yellow-500 to-amber-600',
    '["10% de descuento automático en cualquier servicio","Prioridad máxima en lista de espera ante cancelaciones","Acceso prioritario a lanzamientos y nuevos tratamientos estéticos"]',
    1
),
(
    'DIAMANTE',
    'Nivel Diamante',
    '💎',
    10,
    15,
    'bg-cyan-100 text-cyan-800 dark:bg-cyan-950/40 dark:text-cyan-300 border border-cyan-400/50',
    'from-cyan-600 via-teal-600 to-sky-700',
    '["15% de descuento permanente en todos los servicios","Regalo sorpresa en tu mes de cumpleaños","Invitación exclusiva a eventos y experiencias VIP del centro"]',
    1
);
