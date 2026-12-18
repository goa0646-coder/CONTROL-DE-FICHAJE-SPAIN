-- El turno de peluquería (11 h) puede pasar de la jornada diaria máxima: queda como aviso, no como bloqueo.
UPDATE horarios SET excepcion_jornada = 1 WHERE nombre LIKE '%PELUQ%';
