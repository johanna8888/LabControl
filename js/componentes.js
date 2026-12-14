/** Selector de componentes: conserva el select como fuente del formulario. */
function inicializarComponentes() {
    const panel = document.getElementById('panelComponentes');
    if (!panel) return;
    const select = document.getElementById('componentesUnidad');
    const ubicacion = document.getElementById('ubicacionArticuloSelect');
    const buscador = document.getElementById('buscadorComponentes');
    const entrada = document.getElementById('buscarComponente');
    const lista = document.getElementById('resultadosComponentes');
    const seleccion = document.getElementById('seleccionComponentesVisual');
    const contador = document.getElementById('contadorComponentes');
    const cantidad = document.getElementById('unidadesComponente');
    const grupoCantidad = document.getElementById('cantidadComponente');
    const zona = document.getElementById('nuevosComponentes');
    const opciones = Array.from(select.options);
    let grupos = [], pendiente = [], activa = -1;
    const iniciales = new Set(opciones.filter(o=>o.selected).map(o=>o.value));
    cantidad.disabled=true;
    const normalizar = texto => String(texto || '').normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase().trim();
    const crear = (tag, clase, texto) => { const el=document.createElement(tag); if(clase)el.className=clase; if(texto!==undefined)el.textContent=texto; return el; };
    const etiqueta = o => o.dataset.nombre + (o.dataset.modelo ? ' · '+o.dataset.modelo : '') + (o.dataset.serie ? ' · Serie: '+o.dataset.serie : '');
    const identificada = o => o.dataset.tipo !== 'CONTABLE';
    function cerrar() {
        lista.hidden=true; buscador.classList.remove('abierto'); entrada.setAttribute('aria-expanded','false'); entrada.removeAttribute('aria-activedescendant'); activa=-1;
    }
    function cancelarCantidad() { pendiente=[]; grupoCantidad.hidden=true; cantidad.disabled=true; cantidad.setCustomValidity(''); }
    function agrupar(items) {
        const mapa=new Map();
        items.forEach(o=>{
            // Los identificadores individuales siempre se seleccionan explícitamente.
            const clave=identificada(o)?'u'+o.value:'a'+o.dataset.articulo;
            if(!mapa.has(clave))mapa.set(clave,[]);
            mapa.get(clave).push(o);
        });
        return [...mapa.values()];
    }
    function renderSeleccion() {
        seleccion.replaceChildren();
        const elegidas=opciones.filter(o=>o.selected);
        const totalNuevo=[...zona.querySelectorAll('input[name="componenteCantidad[]"]')].reduce((n,o)=>n+(Number(o.value)||0),0);
        contador.textContent=`${elegidas.length+totalNuevo} unidades`;
        if(!elegidas.length)seleccion.append(crear('p','texto-suave','Todavía no hay artículos existentes seleccionados.'));
        agrupar(elegidas).forEach(grupo=>{
            const o=grupo[0], fila=crear('div','fila-componente-seleccion');
            const datos=crear('div','datos-componente');
            datos.append(crear('strong','',etiqueta(o)),crear('small','',identificada(o)?o.dataset.identificacion+' · #'+o.value:grupo.length+' unidades · '+o.dataset.ruta));
            const quitar=crear('button','boton boton-secundario','Quitar'); quitar.type='button'; quitar.setAttribute('aria-label','Quitar '+etiqueta(o));
            quitar.addEventListener('click',()=>{grupo.forEach(x=>x.selected=false); select.dispatchEvent(new Event('change',{bubbles:true})); renderSeleccion(); cancelarCantidad(); cerrar(); entrada.focus();});
            fila.append(datos); if(grupo.length>1){ const uno=crear('button','boton boton-secundario','−1'); uno.type='button'; uno.setAttribute('aria-label','Retirar una unidad de '+etiqueta(o)); uno.addEventListener('click',()=>{grupo[grupo.length-1].selected=false;select.dispatchEvent(new Event('change',{bubbles:true}));renderSeleccion();cancelarCantidad();cerrar();}); fila.append(uno); quitar.textContent='Quitar grupo'; } fila.append(quitar); seleccion.append(fila);
        });
    }
    function filtrar() {
        const palabras=normalizar(entrada.value).split(/\s+/).filter(Boolean);
        if(!palabras.length){cerrar();return;}
        cancelarCantidad();
        grupos=agrupar(opciones.filter(o=>!o.selected && o.dataset.activo==='1' && o.dataset.estado==='DISPONIBLE' && ubicacion.value!=='OTRA' && o.dataset.ubicacion===ubicacion.value && palabras.every(p=>normalizar([etiqueta(o),o.dataset.identificacion,o.dataset.ruta,'#'+o.value].join(' ')).includes(p))));
        lista.replaceChildren(); activa=-1;
        grupos.slice(0,20).forEach((grupo,i)=>{
            const o=grupo[0], boton=crear('button','opcion-equipo'); boton.type='button'; boton.id='resultadoComponente'+i; boton.tabIndex=-1; boton.setAttribute('role','option'); boton.setAttribute('aria-selected','false'); boton.dataset.indice=i;
            boton.append(crear('strong','',etiqueta(o)),crear('small','detalle-coincidencia',identificada(o)?o.dataset.identificacion+' · #'+o.value+' · '+o.dataset.ruta:grupo.length+' disponibles · '+o.dataset.ruta)); lista.append(boton);
        });
        if(!grupos.length)lista.append(crear('div','mensaje-sin-resultados','No hay coincidencias disponibles en esta ubicación.'));
        else if(grupos.length>20)lista.append(crear('div','mensaje-sin-resultados','Escribe más detalles para reducir las coincidencias.'));
        lista.hidden=false; buscador.classList.add('abierto'); entrada.setAttribute('aria-expanded','true');
    }
    function agregar(items) {
        if(opciones.filter(o=>o.selected).length+items.length>500){document.getElementById('ayudaComponentes').textContent='Máximo 500 componentes por artículo.'; return;}
        items.forEach(o=>o.selected=true); select.dispatchEvent(new Event('change',{bubbles:true})); cancelarCantidad(); entrada.value=''; cerrar(); renderSeleccion(); entrada.focus();
    }
    function elegir(i) {
        const grupo=grupos[i]; if(!grupo)return; cerrar();
        if(grupo.length===1){agregar(grupo);return;}
        pendiente=grupo; cantidad.max=grupo.length; cantidad.value=1; cantidad.setCustomValidity('');
        document.getElementById('nombreGrupoComponente').textContent=etiqueta(grupo[0]);
        document.getElementById('maximoComponente').textContent=grupo.length+' unidades disponibles';
        grupoCantidad.hidden=false; cantidad.disabled=false; cantidad.focus();
    }
    entrada.addEventListener('input',filtrar); entrada.addEventListener('focus',()=>{if(entrada.value && grupoCantidad.hidden)filtrar();});
    lista.addEventListener('pointerdown',e=>{if(e.target.closest('button'))e.preventDefault();});
    lista.addEventListener('click',e=>{const b=e.target.closest('button[data-indice]');if(b)elegir(Number(b.dataset.indice));});
    entrada.addEventListener('keydown',e=>{
        const botones=[...lista.querySelectorAll('button')];
        if(e.key==='Escape'){cerrar();return;}
        if(e.key==='Enter'){e.preventDefault();if(!lista.hidden&&botones.length)elegir(Math.max(0,activa));return;}
        if(!['ArrowDown','ArrowUp'].includes(e.key)||lista.hidden||!botones.length)return;
        e.preventDefault(); activa=activa<0?(e.key==='ArrowDown'?0:botones.length-1):(activa+(e.key==='ArrowDown'?1:-1)+botones.length)%botones.length;
        botones.forEach((b,i)=>{b.classList.toggle('seleccionada',i===activa);b.setAttribute('aria-selected',String(i===activa));});
        entrada.setAttribute('aria-activedescendant',botones[activa].id); botones[activa].scrollIntoView({block:'nearest'});
    });
    document.addEventListener('click',e=>{if(!buscador.contains(e.target))cerrar();});
    entrada.addEventListener('blur',()=>cerrar());
    cantidad.addEventListener('input',()=>cantidad.setCustomValidity(''));
    document.getElementById('confirmarComponente').addEventListener('click',()=>{if(pendiente.length&&cantidad.reportValidity()&&Number(cantidad.value)>=1&&Number(cantidad.value)<=pendiente.length)agregar(pendiente.slice(0,Number(cantidad.value)));});
    cantidad.addEventListener('keydown',e=>{if(e.key==='Enter'){e.preventDefault();document.getElementById('confirmarComponente').click();}});
    document.getElementById('cancelarComponente').addEventListener('click',()=>{cancelarCantidad();entrada.value='';entrada.focus();});
    ubicacion.addEventListener('change',()=>{cerrar();cancelarCantidad();entrada.value=''; if(ubicacion.value==='OTRA')return; const incompatibles=opciones.filter(o=>o.selected&&!iniciales.has(o.value)&&o.dataset.ubicacion!==ubicacion.value); if(incompatibles.length){incompatibles.forEach(o=>o.selected=false);renderSeleccion();document.getElementById('ayudaComponentes').textContent='Se retiraron de la selección las unidades nuevas de la ubicación anterior.';}});
    const plantilla=document.getElementById('plantillaComponente');
    document.getElementById('agregarComponente').addEventListener('click',()=>{if(zona.children.length<20){zona.append(plantilla.content.cloneNode(true));zona.lastElementChild.querySelector('input').focus();renderSeleccion();}});
    zona.addEventListener('click',e=>{const b=e.target.closest('[data-quitar-componente]');if(b){b.closest('[data-componente]').remove();renderSeleccion();}});
    zona.addEventListener('input',renderSeleccion);
    // Si un campo obligatorio está en el panel cerrado, abrirlo antes de mostrar el error.
    panel.addEventListener('invalid',()=>{panel.open=true;},true);
    renderSeleccion(); cerrar();
}
