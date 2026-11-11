<?php
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__, 2) . '/includes/funciones.php';
require_once dirname(__DIR__, 2) . '/includes/autenticacion.php';
exigirAutenticacion();
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__, 2) . '/includes/conexion.php';
require_once dirname(__DIR__, 2) . '/includes/funciones.php';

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
    $ruta=guardarImagen($_FILES['evidencia']??[],dirname(__DIR__,3).'/uploads/danos','uploads/danos');
    $qVal=$conexion->prepare('SELECT eDisponibilidad FROM tbl_unidades_inventario WHERE idUnidadInventario=? AND bActivo=1 FOR UPDATE');
    $qIns=$conexion->prepare('INSERT INTO tbl_reportes_dano(idUnidadInventario,eOrigenReporte,vNombrePersona,eTipoPersona,vIdentificador,vMotivo,vDetalle,vRutaEvidencia) VALUES(?,?,?,?,?,?,?,?)');
    $qUp=$conexion->prepare("UPDATE tbl_unidades_inventario SET idEstadoFisico=2,eDisponibilidad='NO_DISPONIBLE' WHERE idUnidadInventario=?");
    foreach($ids as $id){
        $qVal->execute([$id]); $disp=$qVal->fetchColumn(); if($disp===false) throw new RuntimeException('Uno de los equipos seleccionados ya no existe.');
        $qIns->execute([$id,$origenReporte,$nombrePersona,$tipoPersona,$identificador?:null,$motivo,$detalle?:null,$ruta]);
        $qUp->execute([$id]);
    }
    $conexion->commit();
    redireccionar('php/modulos/danos/index.php?mensaje='.urlencode(count($ids)===1?'Daño registrado correctamente':'Daño registrado correctamente en '.count($ids).' unidades'));
}catch(Throwable $e){if($conexion->inTransaction())$conexion->rollBack(); redireccionar('php/modulos/danos/registrar.php?tipo=error&mensaje='.urlencode($e->getMessage()?:'No fue posible registrar el daño'));}
