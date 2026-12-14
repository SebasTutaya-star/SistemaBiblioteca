-- Ejecutar en la base de datos de la biblioteca después de su estructura.
CREATE TABLE IF NOT EXISTS prestamos_anuales (
  prestamo_id INT UNSIGNED NOT NULL,
  lector_id INT UNSIGNED NOT NULL,
  anio SMALLINT UNSIGNED NOT NULL,
  asignatura ENUM('matematica','comunicacion') NOT NULL,
  dni VARCHAR(15) NOT NULL,
  nombres VARCHAR(100) NOT NULL,
  apellidos VARCHAR(100) NOT NULL,
  grado VARCHAR(20) DEFAULT NULL,
  seccion VARCHAR(10) DEFAULT NULL,
  registrado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (prestamo_id),
  UNIQUE KEY uq_pa_alumno_asignatura (lector_id, anio, asignatura),
  KEY idx_pa_anio (anio, asignatura),
  CONSTRAINT fk_pa_prestamo FOREIGN KEY (prestamo_id) REFERENCES prestamos(id),
  CONSTRAINT fk_pa_lector FOREIGN KEY (lector_id) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
