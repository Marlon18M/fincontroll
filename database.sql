-- FinControl — Base de datos MySQL
-- Ejecutar este script en phpMyAdmin de Hostinger
-- Panel Hostinger → Hosting → Administrar → Bases de datos → phpMyAdmin

CREATE DATABASE IF NOT EXISTS fincontrol CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE fincontrol;

-- Tabla principal de datos (almacena JSON completo por usuario)
CREATE TABLE IF NOT EXISTS datos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  usuario VARCHAR(100) NOT NULL UNIQUE,
  datos_json LONGTEXT NOT NULL,
  actualizado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabla de sesiones
CREATE TABLE IF NOT EXISTS sesiones (
  token VARCHAR(64) PRIMARY KEY,
  usuario VARCHAR(100) NOT NULL,
  es_admin TINYINT(1) DEFAULT 0,
  grupo_id VARCHAR(50) DEFAULT NULL,
  perms_json TEXT DEFAULT NULL,
  expira_en TIMESTAMP NOT NULL,
  creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabla de logs (opcional, para auditoría)
CREATE TABLE IF NOT EXISTS logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  usuario VARCHAR(100),
  accion VARCHAR(100),
  detalle TEXT,
  ip VARCHAR(45),
  fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Índices para rendimiento
CREATE INDEX idx_sesiones_expira ON sesiones(expira_en);
CREATE INDEX idx_logs_usuario ON logs(usuario);
CREATE INDEX idx_logs_fecha ON logs(fecha);
