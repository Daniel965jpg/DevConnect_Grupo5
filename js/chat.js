// Recarga automática del chat si el usuario no está escribiendo

const campoMensaje = document.getElementById("contenido");
const campoArchivos = document.getElementById("archivos");
const botonAdjuntar = document.getElementById("boton-adjuntar");
const contadorArchivos = document.getElementById("contador-archivos");
// El id del amigo lo saco del campo oculto del formulario, así no hace falta meter PHP dentro del JavaScript
const idContacto = document.getElementById("id-receptor").value;

// Al cargar la conversación, la zona de mensajes baja sola al último mensaje
const contenedorMensajes = document.getElementById("chat-mensajes");
contenedorMensajes.scrollTop = contenedorMensajes.scrollHeight;

let tieneFoco = false;
let recargaBloqueada = false;

// Decide si se puede recargar o no según el estado actual del formulario
function comprobarRecarga() {
    const texto = campoMensaje.value;
    const archivos = campoArchivos.value;

    let hayTexto = true;
    if (texto == null || texto.length == 0 || /^\s+$/.test(texto)) {
        hayTexto = false;
    }

    let hayArchivo = false;
    if (archivos.length > 0) {
        hayArchivo = true;
    }

    if (tieneFoco || hayTexto || hayArchivo) {
        recargaBloqueada = true;
    } else {
        recargaBloqueada = false;
    }
}

// onfocus: el usuario ha pinchado en el campo, va a escribir
function entrarEnCampo() {
    tieneFoco = true;
    comprobarRecarga();
}

// onblur: ha salido del campo; si lo ha dejado vacío y sin archivos, la recarga vuelve a funcionar
function salirDelCampo() {
    tieneFoco = false;
    comprobarRecarga();
}

// Pone en el clip cuántos archivos hay elegidos
function avisarAdjuntos() {
    const total = campoArchivos.files.length;
    if (total > 0) {
        contadorArchivos.textContent = total;
        botonAdjuntar.title = total + " archivo(s) adjunto(s)";
    } else {
        contadorArchivos.textContent = "";
        botonAdjuntar.title = "Adjuntar archivos";
    }
}

// onchange del input de archivos: actualiza el contador y vuelve a mirar si se puede recargar
function cambiarArchivos() {
    avisarAdjuntos();
    comprobarRecarga();
}

// Recarga cada 5 segundos
function recargarChat() {
    if (!recargaBloqueada) {
        location.href = "../procs/chat_leer.php?usuario=" + idContacto;
    }
}

// Manejadores de eventos
campoMensaje.onfocus = entrarEnCampo;
campoMensaje.onkeyup = comprobarRecarga;
campoMensaje.onblur = salirDelCampo;
campoArchivos.onchange = cambiarArchivos;

setInterval(recargarChat, 5000);