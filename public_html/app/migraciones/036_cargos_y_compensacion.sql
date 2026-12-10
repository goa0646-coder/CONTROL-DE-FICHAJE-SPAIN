-- «Compensación de festivos» como tipo de ausencia (se pone desde el calendario) y cargos con el nombre bien escrito. Nada se borra.
INSERT INTO tipos_ausencia (nombre, por_horas, retribuida, dias_anuales, justificante, color, computo) SELECT 'Compensación de festivos', 0, 1, NULL, 0, '#0d9488', 'laborables' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM tipos_ausencia WHERE nombre LIKE 'Compensaci%festivo%');
UPDATE puestos SET nombre = 'Ayudante de cocina' WHERE nombre = 'ella es ayudante de cocina' AND NOT EXISTS (SELECT 1 FROM (SELECT nombre FROM puestos) p WHERE p.nombre = 'Ayudante de cocina');
UPDATE puestos SET nombre = 'Administrador' WHERE BINARY nombre = 'administrador' AND (SELECT COUNT(*) FROM (SELECT nombre FROM puestos) p WHERE p.nombre = 'Administrador') = 1;
UPDATE puestos SET nombre = 'Limpieza' WHERE BINARY nombre = 'limpieza' AND (SELECT COUNT(*) FROM (SELECT nombre FROM puestos) p WHERE p.nombre = 'Limpieza') = 1;
UPDATE puestos SET nombre = 'Recepcionista' WHERE BINARY nombre = 'recepcionista' AND (SELECT COUNT(*) FROM (SELECT nombre FROM puestos) p WHERE p.nombre = 'Recepcionista') = 1
