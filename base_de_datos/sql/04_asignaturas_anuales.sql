-- Ejecutar después de 03_prestamos_anuales.sql.
CREATE TABLE IF NOT EXISTS asignaturas_anuales (
  clave VARCHAR(80) NOT NULL,
  nombre VARCHAR(80) NOT NULL,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (clave),
  UNIQUE KEY uq_aa_nombre (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE prestamos_anuales MODIFY asignatura VARCHAR(80) NOT NULL;

INSERT IGNORE INTO asignaturas_anuales (clave, nombre) VALUES
  ('matematica', 'Matemática'),
  ('comunicacion', 'Comunicación');
