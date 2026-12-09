-- «Asuntos propios» y «Libre disposición» eran lo mismo: queda solo Libre disposición (6 días por convenio). Nada se borra: el tipo antiguo se desactiva y su historial se conserva.
INSERT INTO tipos_ausencia (nombre, por_horas, retribuida, dias_anuales, justificante, color, activo, computo) SELECT 'Libre disposición', 0, 1, 6, 0, '#9333ea', 1, 'laborables' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM tipos_ausencia WHERE nombre LIKE 'Libre disposici%');
UPDATE tipos_ausencia SET activo = 1, dias_anuales = COALESCE(dias_anuales, 6) WHERE nombre LIKE 'Libre disposici%';
UPDATE tipos_ausencia SET activo = 0 WHERE nombre = 'Asuntos propios'
