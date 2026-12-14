<?php
require_once __DIR__.'/../php/includes/funciones.php';
require_once __DIR__.'/../php/includes/clasificacion_inventario.php';
function verificar($ok, $mensaje) { if (!$ok) throw new RuntimeException($mensaje); echo "OK: $mensaje\n"; }
foreach ([1=>[1,2,3,31],15=>[1,14,15,16,31],31=>[1,29,30,31]] as $actual=>$esperadas) {
    $html=renderizarPaginacion($actual,31);
    preg_match_all('/>(\d+)<\/(?:a|span)>/u',$html,$m);
    verificar(array_map('intval',$m[1])===$esperadas,"Páginas visibles: $actual de 31");
    verificar(str_contains($html,'Página anterior') && str_contains($html,'Página siguiente'),'Ambas flechas');
}
verificar(renderizarPaginacion(1,1)==='', 'Una página sin controles');
verificar(str_contains(renderizarPaginacion(1,3,'foco-reportes',['buscar'=>'cable']),'buscar=cable&amp;pagina=2#foco-reportes'),'Conserva filtro y ancla');
foreach ([['Modelo A','','CONTABLE'],['Modelo A','SN123','NO_CONTABLE'],['','','CONTABLE'],['Cisco','','CONTABLE'],['Genérico','','CONTABLE'],['','SN123','NO_CONTABLE'],['CAT 6','','CONTABLE']] as [$modelo,$serie,$esperado]) verificar(clasificarInventario($modelo,$serie)===$esperado,"Clasificación $modelo / $serie: $esperado");
verificar(clasificarInventario('Modelo A','SN123',2)==='CONTABLE','Serie repetida: contable');
verificar(claveInventario(' Equipo ','Modelo A',' SN123 ')===claveInventario('equipo','modelo a','sn123'),'Normalización de la clave');
verificar(claveInventario('Equipo','Modelo A','SN123')!==claveInventario('Equipo','Modelo A','SN124'),'Series distintas');
verificar(claveInventario('Equipo','Modelo A','SN123')!==claveInventario('Equipo','Modelo B','SN123'),'Modelos distintos');
