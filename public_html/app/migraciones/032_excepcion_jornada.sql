-- Turnos que pueden pasar de la jornada máxima diaria (p. ej. el partido): queda como aviso, no bloquea. Los descansos se siguen exigiendo.
ALTER TABLE horarios ADD excepcion_jornada TINYINT(1) NOT NULL DEFAULT 0;
UPDATE horarios SET excepcion_jornada = 1 WHERE nombre LIKE '%PARTID%';
