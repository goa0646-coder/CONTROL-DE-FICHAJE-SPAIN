-- «EN» (HORARIO ENFERMERIA) no existe en el cuadrante: lo que lo tenía pasa a ENFERMERIA MAÑANA (E) y el turno se desactiva.
UPDATE planificacion p JOIN horarios h ON h.id = p.horario_id AND h.nombre = 'HORARIO ENFERMERIA' JOIN horarios e ON e.nombre = 'ENFERMERIA MAÑANA' SET p.horario_id = e.id;
UPDATE usuarios u JOIN horarios h ON h.id = u.horario_id AND h.nombre = 'HORARIO ENFERMERIA' JOIN horarios e ON e.nombre = 'ENFERMERIA MAÑANA' SET u.horario_id = e.id;
UPDATE horarios SET activo = 0 WHERE nombre = 'HORARIO ENFERMERIA' AND EXISTS (SELECT 1 FROM (SELECT 1 FROM horarios WHERE nombre = 'ENFERMERIA MAÑANA') x);
