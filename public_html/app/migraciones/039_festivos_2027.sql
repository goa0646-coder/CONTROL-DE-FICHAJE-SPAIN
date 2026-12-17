-- Una «F» del cuadrante = festivo de esa persona, aunque el día no sea festivo del centro.
ALTER TABLE planificacion ADD festivo TINYINT(1) NOT NULL DEFAULT 0;

-- Festivos 2027: nacionales y de Galicia (Decreto 68/2026, DOG 2/7/2026) y locales de Pontedeume (DOG 26/10/2026).
INSERT INTO festivos (centro_id, fecha, nombre)
SELECT NULL, v.f, v.n FROM (
  SELECT '2027-01-01' f, 'Año Nuevo' n UNION ALL SELECT '2027-01-06', 'Epifanía del Señor'
  UNION ALL SELECT '2027-03-19', 'San José'
  UNION ALL SELECT '2027-03-25', 'Jueves Santo' UNION ALL SELECT '2027-03-26', 'Viernes Santo'
  UNION ALL SELECT '2027-05-01', 'Fiesta del Trabajo' UNION ALL SELECT '2027-05-17', 'Día das Letras Galegas'
  UNION ALL SELECT '2027-10-12', 'Fiesta Nacional de España' UNION ALL SELECT '2027-11-01', 'Todos los Santos'
  UNION ALL SELECT '2027-12-06', 'Día de la Constitución' UNION ALL SELECT '2027-12-08', 'Inmaculada Concepción'
  UNION ALL SELECT '2027-12-25', 'Navidad'
  UNION ALL SELECT '2027-09-08', 'Festa das Peras (Pontedeume)' UNION ALL SELECT '2027-09-10', 'Festa das Peras (Pontedeume)'
) v WHERE NOT EXISTS (SELECT 1 FROM festivos x WHERE x.fecha = v.f AND x.centro_id IS NULL);
