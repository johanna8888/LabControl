-- Ejecutar una vez, después de 002. No elimina ni renumera unidades.
CREATE TABLE tbl_componentes_unidad (
 idUnidadHija INT UNSIGNED NOT NULL PRIMARY KEY,
 idUnidadPadre INT UNSIGNED NOT NULL,
 dtFechaRegistro DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY idx_componente_padre (idUnidadPadre),
 CONSTRAINT fk_componente_hija FOREIGN KEY (idUnidadHija) REFERENCES tbl_unidades_inventario(idUnidadInventario) ON DELETE RESTRICT,
 CONSTRAINT fk_componente_padre FOREIGN KEY (idUnidadPadre) REFERENCES tbl_unidades_inventario(idUnidadInventario) ON DELETE RESTRICT,
 CONSTRAINT chk_componente_distinto CHECK (idUnidadHija <> idUnidadPadre)
) ENGINE=InnoDB;
DELIMITER $$
CREATE TRIGGER trg_componente_insertar BEFORE INSERT ON tbl_componentes_unidad FOR EACH ROW
BEGIN
 IF EXISTS (SELECT 1 FROM tbl_componentes_unidad WHERE idUnidadHija=NEW.idUnidadPadre OR idUnidadPadre=NEW.idUnidadHija) THEN
 SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='No se permite anidar contenedores.';
 END IF;
 IF NOT EXISTS (SELECT 1 FROM tbl_unidades_inventario p JOIN tbl_unidades_inventario h ON h.idUnidadInventario=NEW.idUnidadHija WHERE p.idUnidadInventario=NEW.idUnidadPadre AND p.bActivo=1 AND h.bActivo=1 AND p.idUbicacion <=> h.idUbicacion AND p.eDisponibilidad='DISPONIBLE' AND h.eDisponibilidad='DISPONIBLE') THEN
 SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Las unidades deben estar activas, disponibles y en la misma ubicación.';
 END IF;
END$$
CREATE TRIGGER trg_componente_no_editar BEFORE UPDATE ON tbl_componentes_unidad FOR EACH ROW
BEGIN
 SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Retire la asociación antes de cambiarla.';
END$$
CREATE TRIGGER trg_componente_proteger_baja BEFORE UPDATE ON tbl_unidades_inventario FOR EACH ROW
BEGIN
 IF NEW.bActivo=0 AND OLD.bActivo=1 AND EXISTS (SELECT 1 FROM tbl_componentes_unidad WHERE idUnidadPadre=OLD.idUnidadInventario OR idUnidadHija=OLD.idUnidadInventario) THEN
 SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Retire las asociaciones de componentes antes de dar de baja.';
 END IF;
END$$
DELIMITER ;
-- Vincular registros existentes solo cuando coinciden sus identificadores y notas.
INSERT INTO tbl_componentes_unidad(idUnidadPadre,idUnidadHija)
SELECT p.idUnidadInventario,h.idUnidadInventario FROM tbl_unidades_inventario p JOIN tbl_articulos a ON a.idArticulo=p.idArticulo JOIN tbl_unidades_inventario h ON h.idUbicacion=p.idUbicacion WHERE p.idUnidadInventario=337 AND a.vNombre='Caja de herramientas (roja)' AND h.idUnidadInventario BETWEEN 338 AND 372 AND h.vObservaciones LIKE 'Dentro de la caja de herramientas roja.%' AND p.bActivo=1 AND h.bActivo=1 AND p.eDisponibilidad='DISPONIBLE' AND h.eDisponibilidad='DISPONIBLE';
INSERT INTO tbl_componentes_unidad(idUnidadPadre,idUnidadHija)
SELECT p.idUnidadInventario,h.idUnidadInventario FROM tbl_unidades_inventario p JOIN tbl_articulos a ON a.idArticulo=p.idArticulo JOIN tbl_unidades_inventario h ON h.idUbicacion=p.idUbicacion WHERE p.idUnidadInventario=253 AND a.vNombre='Caja de jacks' AND h.idUnidadInventario BETWEEN 254 AND 256 AND h.vObservaciones LIKE 'Dentro de la caja de jacks Optronics.%' AND p.bActivo=1 AND h.bActivo=1 AND p.eDisponibilidad='DISPONIBLE' AND h.eDisponibilidad='DISPONIBLE';
