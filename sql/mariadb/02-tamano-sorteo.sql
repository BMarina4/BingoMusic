ALTER TABLE partidas
  DROP CONSTRAINT chk_partida_tamano,
  ADD CONSTRAINT chk_partida_tamano CHECK (total_sorteo BETWEEN 9 AND 15);
