-- Horas extra preautorizadas por persona: sin ella (y sin horario flexible), las horas contadas no pasan de su turno.
ALTER TABLE usuarios ADD extras_autorizadas TINYINT(1) NOT NULL DEFAULT 0;
