# QR desde la cámara normal del celular

1. Inicia Apache y MySQL. En Windows ejecuta `ipconfig` y localiza la IPv4 de la red activa.
2. Conecta ambos dispositivos a la misma red y abre en la computadora y el celular `http://IP_DEL_SERVIDOR/LabControl/` (ajusta puerto y carpeta reales). Verifica que cargue el inicio de sesión.
3. Desde esa dirección en la computadora, abre Ubicaciones, Ver contenido, Ver QR y descarga o imprime nuevamente la etiqueta.
4. Escanea con la cámara normal del celular y abre el enlace. Se abrirá la consulta de solo lectura sin iniciar sesión. Las etiquetas URL anteriores también redirigen a esta vista. Cualquier persona con acceso al servidor y al código puede consultar nombres, modelos y cantidades. Mantén el servidor limitado a una red de confianza.

No imprimas etiquetas generadas con localhost. Si cambia la IP o carpeta, vuelve a generar las etiquetas. Para etiquetas duraderas configura una dirección estable (preferentemente HTTPS con certificado válido). Opcionalmente configura la variable de entorno del servidor `LABCONTROL_QR_BASE_URL` con la URL completa de la raíz del proyecto, sin la ruta del módulo. Ejemplo: `https://inventario.example.org/LabControl`. No uses ese dominio de ejemplo en producción.

Si no carga el sitio, revisa que Apache escuche en la red, que no haya aislamiento entre clientes Wi-Fi y que el firewall permita Apache en redes privadas. No es necesario exponer el servidor a Internet. HTTP local no cifra las credenciales: usa HTTPS para despliegue real. La cámara normal no requiere permiso de cámara del navegador.

Las etiquetas antiguas de texto siguen funcionando en el lector integrado, pero deben regenerarse para la cámara normal. No hay migración SQL.
