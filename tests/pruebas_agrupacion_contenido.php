<?php
require __DIR__.'/../php/includes/componentes.php';
$u = function($id,$art,$nombre,$modelo,$tipo,$serie,$estado){return ['idUnidadInventario'=>$id,'idArticulo'=>$art,'vNombre'=>$nombre,'vMarcaModelo'=>$modelo,'eTipoInventario'=>$tipo,'vNumeroSerie'=>$serie,'eDisponibilidad'=>$estado];};
$grupos=agruparContenidoVisual([
$u(1,128,'Base Keystone',null,'CONTABLE',null,'DISPONIBLE'),
$u(2,128,'Base Keystone',null,'CONTABLE',null,'PRESTADO'),
$u(3,128,'Base Keystone',null,'CONTABLE',null,'NO_DISPONIBLE'),
$u(4,129,'Base Keystone','Modelo B','CONTABLE',null,'DISPONIBLE'),
$u(5,130,'Equipo','Modelo C','NO_CONTABLE','S1','DISPONIBLE'),
$u(6,130,'Equipo','Modelo C','NO_CONTABLE','S2','DISPONIBLE')]);
if(count($grupos)!==4 || count($grupos[0]['unidades'])!==3 || $grupos[0]['disponibles']!==1 || $grupos[0]['prestadas']!==1 || $grupos[0]['noDisponibles']!==1) throw new RuntimeException('Agrupación incorrecta');
echo "Correcto: cantidades, estados, modelos separados y unidades con serie.\n";
$series=agruparContenidoVisual([$u(7,131,'Equipo','Modelo C','CONTABLE','S1','DISPONIBLE'),$u(8,131,'Equipo','Modelo C','CONTABLE','S1','PRESTADO'),$u(9,132,'Equipo','Modelo C','NO_CONTABLE','S2','DISPONIBLE')]);
if(count($series)!==2 || count($series[0]['unidades'])!==2) throw new RuntimeException('Serie compartida desagrupada');
echo "Correcto: serie compartida agrupada.\n";
