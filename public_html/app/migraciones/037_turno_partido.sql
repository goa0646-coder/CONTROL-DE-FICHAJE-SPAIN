-- Turno partido: una franja por la mañana y otra por la tarde. entrada/salida siguen siendo el inicio y el fin del día;
-- corte_desde/corte_hasta son el descanso del medio (p. ej. 12:15–15:45).
ALTER TABLE horario_dias ADD corte_desde TIME NULL, ADD corte_hasta TIME NULL;
-- La R de recepción (09:45–12:15 y 15:45–18:15) se usa en el cuadrante: se vuelve a activar y se le pone su descanso.
UPDATE horarios SET activo = 1 WHERE nombre = 'RECEPCIÓN';
UPDATE horario_dias d JOIN horarios h ON h.id = d.horario_id AND h.nombre = 'RECEPCIÓN'
  SET d.corte_desde = '12:15:00', d.corte_hasta = '15:45:00' WHERE d.entrada = '09:45:00' AND d.salida = '18:15:00';
