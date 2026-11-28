UPDATE servicios
SET duracion_min = 60
WHERE nombre = 'Corte + Barba' AND duracion_min = 45;

UPDATE servicios
SET duracion_min = 45
WHERE nombre = 'Corte Clásico' AND duracion_min = 30;
