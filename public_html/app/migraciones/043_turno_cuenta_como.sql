-- Un turno puede contar como otro para los ratios (p. ej. el 4 «AUXILIAR 4º» cuenta como «AUXILIAR MAÑANA»).
ALTER TABLE horarios ADD COLUMN cuenta_como INT NULL;
UPDATE horarios a JOIN horarios b ON b.nombre = 'AUXILIAR MAÑANA' AND b.id <> a.id
   SET a.cuenta_como = b.id
 WHERE a.nombre = 'AUXILIAR 4º' AND a.cuenta_como IS NULL;
