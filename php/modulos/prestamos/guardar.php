<?php
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__, 2) . '/includes/funciones.php';
require_once dirname(__DIR__, 2) . '/includes/autenticacion.php';
exigirAutenticacion();
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__, 2) . '/includes/conexion.php';
require_once dirname(__DIR__, 2) . '/includes/funciones.php';
$nombre=trim($_POST['nombrePersona']??''); $tipo=$_POST['tipoPersona']??''; $ident=trim($_POST['identificador']??'');
$ids=array_values(array_unique(array_filter(array_map('intval',$_POST['idUnidades']??[]),fn($v)=>$v>0))); $obs=trim($_POST['observaciones']??'');
$e1=validarNombrePersona($nombre,true); $e2=validarIdentificadorNumerico($ident,true);
if($e1||$e2||!in_array($tipo,['ESTUDIANTE','DOCENTE'],true)||!$ids) redireccionar('php/modulos/prestamos/registrar.php?tipo=error&mensaje='.urlencode($e1??$e2??'Selecciona al menos un equipo.'));
$conexion->beginTransaction();
try{
    // Asociación permanente identificador -> nombre.
    $q=$conexion->prepare('SELECT idPersona,vNombrePersona FROM tbl_personas WHERE eTipoPersona=? AND vIdentificador=? FOR UPDATE');
    $q->execute([$tipo,$ident]);
    $persona=$q->fetch();

    if($persona){
        if(mb_strtolower(trim($persona['vNombrePersona']))!==mb_strtolower(trim($nombre))) {
            throw new RuntimeException(
                'El identificador '.$ident.' ya está asociado a '.$persona['vNombrePersona'].'. Verifica el nombre.'
            );
        }
        $idPersona = (int)$persona['idPersona'];
    } else {
        $conexion->prepare(
            'INSERT INTO tbl_personas(vNombrePersona,eTipoPersona,vIdentificador) VALUES(?,?,?)'
        )->execute([$nombre,$tipo,$ident]);
        $idPersona = (int)$conexion->lastInsertId();
    }

    /* Todo estudiante/docente registrado también queda asociado al catálogo de responsables. */
    asociarPersonaConResponsable($conexion, $idPersona, $nombre);

    if($tipo==='ESTUDIANTE'){
        $q=$conexion->prepare("SELECT COUNT(*) FROM tbl_prestamos WHERE eTipoPersona='ESTUDIANTE' AND vIdentificador=? AND eEstadoPrestamo='ACTIVO'"); $q->execute([$ident]);
        if((int)$q->fetchColumn()>0) throw new RuntimeException('El estudiante tiene un préstamo activo. Debe devolverlo antes de solicitar otro.');
    }

    require_once dirname(__DIR__, 2) . '/includes/componentes.php';
    // Impedir que una unidad solicitada explícitamente se cuente también dentro de un kit.
    $solicitadas = $ids;
    sort($solicitadas);
    $ids = ampliarConComponentes($conexion, $solicitadas);
    $qContenido = $conexion->prepare('SELECT idUnidadHija FROM tbl_componentes_unidad WHERE idUnidadPadre=?');
    foreach ($solicitadas as $padre) {
        $qContenido->execute([$padre]);
        foreach ($qContenido->fetchAll(PDO::FETCH_COLUMN) as $hija) {
            if (in_array((int)$hija, $solicitadas, true)) throw new RuntimeException('Un artículo seleccionado ya forma parte de un kit solicitado. Quita la selección duplicada.');
        }
    }
    sort($ids);
    $folio='P-'.date('Ymd-His').'-'.strtoupper(bin2hex(random_bytes(3)));
    $qUnidad=$conexion->prepare("
        SELECT
            unidad.eDisponibilidad,
            unidad.bPermitePrestamo,
            estado.bPermitePrestamo AS estadoPermite,
            articulo.vNombre,
            EXISTS(
                SELECT 1
                FROM tbl_reportes_dano reporte
                WHERE reporte.idUnidadInventario = unidad.idUnidadInventario
                  AND reporte.eEstadoReporte = 'ABIERTO'
            ) AS tieneDanoAbierto
        FROM tbl_unidades_inventario unidad
        INNER JOIN tbl_estados_fisicos estado ON estado.idEstadoFisico=unidad.idEstadoFisico
        INNER JOIN tbl_articulos articulo ON articulo.idArticulo=unidad.idArticulo
        WHERE unidad.idUnidadInventario=?
          AND unidad.bActivo=1
          AND articulo.bActivo=1
        FOR UPDATE
    ");
    $qIns=$conexion->prepare("INSERT INTO tbl_prestamos(idUnidadInventario,vNombrePersona,eTipoPersona,vIdentificador,dtFechaPrestamo,eEstadoPrestamo,vObservacionesPrestamo,vFolioPrestamo) VALUES(?,?,?,?,NOW(),'ACTIVO',?,?)");
    $qUp=$conexion->prepare("UPDATE tbl_unidades_inventario SET eDisponibilidad='PRESTADO' WHERE idUnidadInventario=?");
    $nombres=[];
    foreach($ids as $id){ $qUnidad->execute([$id]); $u=$qUnidad->fetch(); if (
            !$u
            || $u['eDisponibilidad'] !== 'DISPONIBLE'
            || (int)$u['bPermitePrestamo'] !== 1
            || (int)$u['estadoPermite'] !== 1
            || (int)$u['tieneDanoAbierto'] === 1
        ) {
            throw new RuntimeException('La disponibilidad cambió: '.($u['vNombre'] ?? 'una unidad solicitada').' ya no está disponible o no permite préstamo. Vuelve a seleccionar las cantidades.');
        } $qIns->execute([$id,$nombre,$tipo,$ident,$obs?:null,$folio]); $qUp->execute([$id]); $nombres[]=$u['vNombre']; }
    $conexion->commit();
    redireccionar('php/modulos/prestamos/index.php?mensaje='.urlencode('Préstamo '.$folio.' registrado correctamente para '.$nombre.' con '.count($ids).' artículo(s).'));
}catch(Throwable $e){if($conexion->inTransaction())$conexion->rollBack(); redireccionar('php/modulos/prestamos/registrar.php?tipo=error&mensaje='.urlencode($e->getMessage()?:'No fue posible registrar el préstamo'));}
