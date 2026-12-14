<?php
// La base actual no dispone de folio de incidente. Agrupar únicamente coincidencias
// exactas de fecha y datos del reporte, sin depender del estado actual de la unidad.
function claveIncidenteDano(string $alias = 'r'): string {
    return "SHA2(JSON_ARRAY($alias.dtFechaReporte,$alias.eOrigenReporte,$alias.vNombrePersona,$alias.eTipoPersona,$alias.vIdentificador,$alias.vMotivo,$alias.vDetalle,$alias.vRutaEvidencia),256)";
}
