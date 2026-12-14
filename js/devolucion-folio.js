(() => {
 const form=document.getElementById('formDevolucionFolio');
 const boton=document.getElementById('confirmarDevolucion');
 if(!form||!boton)return;
 const campos=[...form.querySelectorAll('.cantidad-devolucion')];
 const actualizar=()=>{const total=campos.reduce((s,c)=>s+(Number(c.value)||0),0); document.getElementById('totalDevolucion').textContent=total; const valido=campos.every(c=>c.validity.valid); const resumen=form.querySelector("[data-pendientes]"); document.getElementById("restantesDevolucion").textContent=valido?Number(resumen.dataset.pendientes)-total:"—"; boton.disabled=total<=0||!valido;};
 campos.forEach(c=>c.addEventListener('input',actualizar));
 document.getElementById('seleccionarDevolucion').addEventListener('click',()=>{campos.forEach(c=>c.value=c.max);actualizar();});
 form.addEventListener('submit',e=>{actualizar();if(boton.disabled){e.preventDefault();return;} if(form.dataset.confirmado==='1')return; e.preventDefault();const continuar=()=>{form.dataset.confirmado='1';form.requestSubmit();};if(window.Swal){Swal.fire({title:'¿Registrar devolución?',text:'Se devolverán las cantidades seleccionadas.',icon:'question',showCancelButton:true,confirmButtonText:'Confirmar',cancelButtonText:'Cancelar'}).then(r=>{if(r.isConfirmed)continuar();});}else if(window.confirm('¿Registrar devolución?'))continuar();});
 actualizar();
})();
