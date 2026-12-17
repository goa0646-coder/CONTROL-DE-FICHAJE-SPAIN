-- Letra propia de cada tipo de ausencia (hasta 3), distinta de las de los turnos, para que el calendario y el Excel hablen igual.
ALTER TABLE tipos_ausencia ADD abreviatura VARCHAR(3) NOT NULL DEFAULT '';
UPDATE tipos_ausencia SET abreviatura = CASE
  WHEN nombre = 'Vacaciones' THEN 'V'
  WHEN nombre = 'Libre disposición' THEN 'LD'
  WHEN nombre = 'Baja por IT' THEN 'IT'
  WHEN nombre LIKE 'Accidente de trabajo%' THEN 'AT'
  WHEN nombre = 'Compensación de festivos' THEN 'CF'
  WHEN nombre = 'Excedencia' THEN 'EX'
  WHEN nombre LIKE 'Exámenes oficiales%' THEN 'EO'
  WHEN nombre LIKE 'Fallecimiento%' THEN 'FA'
  WHEN nombre LIKE 'Accidente, enfermedad grave%' THEN 'HF'
  WHEN nombre LIKE 'Matrimonio%' THEN 'MT'
  WHEN nombre LIKE 'Nacimiento y cuidado%' THEN 'NM'
  WHEN nombre = 'Permiso no retribuido' THEN 'PN'
  WHEN nombre LIKE 'Permiso parental%' THEN 'PP'
  WHEN nombre = 'Permiso retribuido' THEN 'PR'
  WHEN nombre LIKE 'Traslado de domicilio%' THEN 'TD'
  WHEN nombre LIKE 'Visita médica%' THEN 'VM'
  ELSE '' END
WHERE abreviatura = '';
