-- Ejecutar después de 04_asignaturas_anuales.sql.
CREATE TABLE IF NOT EXISTS asignaciones_anuales (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  lector_id INT UNSIGNED NOT NULL,
  anio SMALLINT UNSIGNED NOT NULL,
  asignatura VARCHAR(80) NOT NULL,
  material_id INT UNSIGNED NOT NULL,
  fecha_limite DATE NOT NULL,
  observacion VARCHAR(255) DEFAULT NULL,
  asignado_por INT UNSIGNED NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_asignacion_anual (lector_id, anio, asignatura),
  KEY idx_asignacion_anio (anio, asignatura),
  FOREIGN KEY (lector_id) REFERENCES usuarios(id),
  FOREIGN KEY (material_id) REFERENCES materiales(id),
  FOREIGN KEY (asignado_por) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO asignaciones_anuales (lector_id, anio, asignatura, material_id, fecha_limite, observacion, asignado_por)
SELECT a.lector_id, a.anio, a.asignatura, p.material_id, p.fecha_vencimiento, p.observacion, p.registrado_por
FROM prestamos_anuales a JOIN prestamos p ON p.id = a.prestamo_id
WHERE NOT EXISTS (
  SELECT 1 FROM asignaciones_anuales x
  WHERE x.lector_id = a.lector_id AND x.anio = a.anio AND x.asignatura = a.asignatura
);
