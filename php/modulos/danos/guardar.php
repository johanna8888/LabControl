<?php
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__, 2) . '/includes/funciones.php';
require_once dirname(__DIR__, 2) . '/includes/autenticacion.php';
exigirAutenticacion();
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__, 2) . '/includes/conexion.php';
require_once dirname(__DIR__, 2) . '/includes/funciones.php';

if (!is_array($_POST['idUnidades'] ?? null)) redireccionar('php/modulos/danos/registrar.php?tipo=error&mensaje='.urlencode('Selecciona unidades válidas.'));
$ids = array_values(array_unique(array_filter(array_map('intval', $_POST['idUnidades'] ?? []), fn($v)=>$v>0)));
$origenReporte=$_POST['origenReporte']??'PERSONA';
$nombrePersona=trim($_POST['nombrePersona']??''); $tipoPersona=$_POST['tipoPersona']??''; $identificador=trim($_POST['identificador']??'');
$motivo=trim($_POST['motivo']??''); $detalle=trim($_POST['detalle']??'');
if(!$ids || $motivo==='' || !in_array($origenReporte,['PERSONA','OTRA_CAUSA'],true)) redireccionar('php/modulos/danos/registrar.php?tipo=error&mensaje='.urlencode('Selecciona al menos un equipo y completa los datos obligatorios.'));
if($origenReporte==='PERSONA'){
    $e1=validarNombrePersona($nombrePersona,true); $e2=validarIdentificadorNumerico($identificador,true);
    if($e1||$e2||!in_array($tipoPersona,['ESTUDIANTE','DOCENTE','OTRO'],true)) redireccionar('php/modulos/danos/registrar.php?tipo=error&mensaje='.urlencode($e1??$e2??'Tipo de persona inválido.'));
}else{$nombrePersona=$tipoPersona=$identificador=null;}
$conexion->beginTransaction();
try{
    if ($origenReporte === 'PERSONA' && in_array($tipoPersona, ['ESTUDIANTE','DOCENTE'], true)) {
        $qPersona = $conexion->prepare('SELECT idPersona,vNombrePersona FROM tbl_personas WHERE eTipoPersona=? AND vIdentificador=? FOR UPDATE');
        $qPersona->execute([$tipoPersona, $identificador]);
        $personaAsociada = $qPersona->fetch();

        if (
            $personaAsociada
            && mb_strtolower(trim($personaAsociada['vNombrePersona'])) !== mb_strtolower(trim($nombrePersona))
        ) {
            throw new RuntimeException(
                'El identificador ' . $identificador
                . ' ya está asociado a ' . $personaAsociada['vNombrePersona']
                . '. Verifica el nombre.'
            );
        }

        if ($personaAsociada) {
            $idPersona = (int)$personaAsociada['idPersona'];
        } else {
            $conexion->prepare(
                'INSERT INTO tbl_personas(vNombrePersona,eTipoPersona,vIdentificador) VALUES(?,?,?)'
            )->execute([$nombrePersona,$tipoPersona,$identificador]);
            $idPersona = (int)$conexion->lastInsertId();
        }

        asociarPersonaConResponsable($conexion, $idPersona, $nombrePersona);
    }
    sort($ids, SORT_NUMERIC);
    $qAbierto=$conexion->prepare("SELECT idUnidadInventario FROM tbl_reportes_dano WHERE idUnidadInventario=? AND eEstadoReporte='ABIERTO' FOR UPDATE");
    $qVal=$conexion->prepare('SELECT u.eDisponibilidad FROM tbl_unidades_inventario u JOIN tbl_articulos a ON a.idArticulo=u.idArticulo WHERE u.idUnidadInventario=? AND u.bActivo=1 AND a.bActivo=1 FOR UPDATE');
    $qIns=$conexion->prepare('INSERT INTO tbl_reportes_dano(idUnidadInventario,eOrigenReporte,vNombrePersona,eTipoPersona,vIdentificador,vMotivo,vDetalle,vRutaEvidencia,dtFechaReporte) VALUES(?,?,?,?,?,?,?,?,?)');
    $qUp=$conexion->prepare("UPDATE tbl_unidades_inventario SET idEstadoFisico=2,eDisponibilidad='NO_DISPONIBLE' WHERE idUnidadInventario=?");
    foreach($ids as $id){
        $qVal->execute([$id]); $disp=$qVal->fetchColumn(); if($disp===false) throw new RuntimeException('Uno de los equipos seleccionados ya no existe.');
        $qAbierto->execute([$id]); if($qAbierto->fetchColumn()!==false) throw new RuntimeException('Una unidad seleccionada ya tiene un reporte de daño abierto. Actualiza la selección.');
    }
    $ruta=guardarImagen($_FILES['evidencia']??[],dirname(__DIR__,3).'/uploads/danos','uploads/danos');
    $fechaIncidente=$conexion->query("SELECT NOW()")->fetchColumn();
    foreach($ids as $id){
        $qIns->execute([$id,$origenReporte,$nombrePersona,$tipoPersona,$identificador?:null,$motivo,$detalle?:null,$ruta,$fechaIncidente]);
        $qUp->execute([$id]);
    }
    $conexion->commit();
    redireccionar('php/modulos/danos/index.php?mensaje='.urlencode(count($ids)===1?'Daño registrado correctamente':'Daño registrado correctamente en '.count($ids).' unidades'));
}catch(Throwable $e){if($conexion->inTransaction())$conexion->rollBack(); redireccionar('php/modulos/danos/registrar.php?tipo=error&mensaje='.urlencode($e->getMessage()?:'No fue posible registrar el daño'));}
