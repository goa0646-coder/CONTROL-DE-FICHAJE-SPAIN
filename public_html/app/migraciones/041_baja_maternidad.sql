-- Tipo «Baja por maternidad» (suspensión del contrato), con su letra BM.
INSERT INTO tipos_ausencia (nombre, por_horas, retribuida, dias_anuales, justificante, color, activo, computo, abreviatura)
SELECT 'Baja por maternidad', 0, 0, NULL, 1, '#ec4899', 1, 'naturales', 'BM' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM tipos_ausencia WHERE nombre = 'Baja por maternidad')
  AND NOT EXISTS (SELECT 1 FROM tipos_ausencia WHERE abreviatura = 'BM')
  AND NOT EXISTS (SELECT 1 FROM horarios WHERE abreviatura = 'BM' AND activo = 1);
