
let equipoActual = null;

// FUNCIÓN PARA COMUNICARSE CON PHP
async function enviarAPI(datos) {
    try {
        const respuesta = await fetch("api.php", {
            method: "POST",
            headers: {
                "Content-Type": "application/json"
            },
            body: JSON.stringify(datos)
        });

        if (!respuesta.ok) {
            throw new Error("Error del servidor: " + respuesta.status);
        }

        return await respuesta.json();

    } catch (error) {
        console.error(error);
        alert("No se pudo conectar con el servidor.");
        return { status: "error", mensaje: error.message };
    }
}

// PROTEGER TEXTO MOSTRADO EN HTML
function escaparHTML(texto) {
    return String(texto ?? "").replace(/[&<>"']/g, letra => ({
        "&": "&amp;",
        "<": "&lt;",
        ">": "&gt;",
        '"': "&quot;",
        "'": "&#039;"
    })[letra]);
}

// CARGAR EL TABLERO PÚBLICO
document.addEventListener("DOMContentLoaded", () => {
    cargarTableroPublico();
});

// 1. INICIAR SESIÓN
document.getElementById("formLogin").addEventListener("submit", async (e) => {
    e.preventDefault();

    const res = await enviarAPI({
        accion: "login",
        id_equipo: document.getElementById("loginEquipo").value,
        clave: document.getElementById("loginClave").value
    });

    if (res.status === "ok") {

        equipoActual = res.equipo;

        document.getElementById("seccionLogin").classList.add("oculto");
        document.getElementById("seccionPanel").classList.remove("oculto");

        // Utilizamos nombre_equipo, que es la columna de Aiven
        document.getElementById("tituloEquipo").textContent =
            `${equipoActual.nombre_equipo} - Grupo ${equipoActual.grupo}`;

        cargarMisCultivos();

    } else {
        alert(res.mensaje);
    }
});

// 2. CERRAR SESIÓN
async function cerrarSesion() {

    const res = await enviarAPI({
        accion: "logout"
    });

    if (res.status === "ok") {
        location.reload();
    } else {
        alert(res.mensaje);
    }
}

// 3. CARGAR LOS CULTIVOS DEL EQUIPO
async function cargarMisCultivos() {

    if (!equipoActual) return;

    const cultivos = await enviarAPI({
        accion: "obtener_cultivos",
        id_equipo: equipoActual.id_equipo
    });

    if (!Array.isArray(cultivos)) {
        alert(cultivos.mensaje || "No se pudieron cargar los cultivos");
        return;
    }

    const contenedor = document.getElementById("contenedorMisPlantas");

    const selectores = [
        "selectCultivoBautizo",
        "selectCultivoBitacora",
        "selectCultivoCuidado"
    ];

    contenedor.innerHTML = "";

    selectores.forEach(id => {
        document.getElementById(id).innerHTML = "";
    });

    cultivos.forEach(c => {

        const nombre = c.nombre_planta || "Sin nombre";

        // TARJETAS DE LAS MACETAS
        contenedor.innerHTML += `
            <div class="card-planta">
                <h4>Maceta #${escaparHTML(c.id_cultivo)}</h4>
                <p><strong>Nombre:</strong> ${escaparHTML(nombre)}</p>
                <p><strong>Estado:</strong> ${escaparHTML(c.estado_actual || "Pendiente")}</p>
                <p><strong>Especie:</strong> ${escaparHTML(c.especie)}</p>
            </div>
        `;

        // LISTAS DESPLEGABLES
        selectores.forEach(id => {

            document.getElementById(id).innerHTML += `
                <option value="${escaparHTML(c.id_cultivo)}">
                    Maceta ${escaparHTML(c.id_cultivo)} (${escaparHTML(nombre)})
                </option>
            `;

        });
    });
}

// 4. GUARDAR NOMBRE Y FECHA DE SIEMBRA
document.getElementById("formBautizo").addEventListener("submit", async (e) => {

    e.preventDefault();

    const res = await enviarAPI({
        accion: "bautizar",
        id_cultivo: document.getElementById("selectCultivoBautizo").value,
        nombre_planta: document.getElementById("nombrePlanta").value,
        fecha_siembra: document.getElementById("fechaSiembra").value
    });

    alert(res.mensaje);

    if (res.status === "ok") {
        e.target.reset();
        await cargarMisCultivos();
        await cargarTableroPublico();
    }
});

// 5. GUARDAR BITÁCORA DE CRECIMIENTO
document.getElementById("formBitacora").addEventListener("submit", async (e) => {

    e.preventDefault();

    const res = await enviarAPI({
        accion: "guardar_bitacora",
        id_cultivo: document.getElementById("selectCultivoBitacora").value,
        fecha: document.getElementById("fechaBitacora").value,
        altura: document.getElementById("alturaCm").value,
        hojas: document.getElementById("numHojas").value,
        cambios: document.getElementById("cambiosObs").value
    });

    alert(res.mensaje);

    if (res.status === "ok") {
        e.target.reset();
    }
});

// 6. GUARDAR RIEGO, POLINIZACIÓN, ABONO Y COSECHA
document.getElementById("formCuidados").addEventListener("submit", async (e) => {

    e.preventDefault();

    const res = await enviarAPI({
        accion: "guardar_cuidado",
        id_cultivo: document.getElementById("selectCultivoCuidado").value,
        tipo: document.getElementById("tipoCuidado").value,
        fecha: document.getElementById("fechaCuidado").value,
        detalles: document.getElementById("detallesCuidado").value
    });

    alert(res.mensaje);

    if (res.status === "ok") {
        e.target.reset();
        await cargarMisCultivos();
        await cargarTableroPublico();
    }
});

// 7. CARGAR TABLERO PÚBLICO DE LAS 20 MACETAS
async function cargarTableroPublico() {

    const todos = await enviarAPI({
        accion: "obtener_cultivos"
    });

    if (!Array.isArray(todos)) {
        console.error("Error al cargar tablero:", todos);
        return;
    }

    const tbody = document.getElementById("tablaPublica");

    tbody.innerHTML = "";

    todos.forEach(c => {

        tbody.innerHTML += `
            <tr>
                <td><strong>${escaparHTML(c.id_cultivo)}</strong></td>

                <td>
                    Grupo ${escaparHTML(c.grupo)}
                    (${escaparHTML(c.nombre_equipo)})
                </td>

                <td>${escaparHTML(c.nombre_planta || "Sin nombre")}</td>

                <td>${escaparHTML(c.fecha_siembra || "Pendiente")}</td>

                <td>${escaparHTML(c.estado_actual || "Pendiente")}</td>

                <td>${escaparHTML(c.fecha_cosecha || "-")}</td>
            </tr>
        `;
    });
}


// Explorador del Ejercicio 2: las consultas se ejecutan en Aiven PostgreSQL.
document.addEventListener("DOMContentLoaded", () => {
    const boton = document.getElementById("btnEjecutarConsulta");
    if (boton) { boton.addEventListener("click", ejecutarConsultaSQL); ejecutarConsultaSQL(); }
});
async function ejecutarConsultaSQL() {
    const selector=document.getElementById("selectorConsultaSQL"), estado=document.getElementById("estadoConsultaSQL");
    const head=document.getElementById("encabezadoConsultaSQL"), body=document.getElementById("resultadoConsultaSQL");
    if(!selector||!estado||!head||!body)return;
    estado.textContent="Consultando Aiven PostgreSQL..."; head.innerHTML=""; body.innerHTML="";
    try {
        const response=await fetch("consultas.php?consulta="+encodeURIComponent(selector.value));
        const data=await response.json(); if(!response.ok||data.error)throw new Error(data.error||"Error de consulta");
        estado.textContent=data.titulo+" · "+data.filas.length+" resultado(s)";
        if(!data.columnas.length){body.innerHTML="<tr><td>Sin resultados</td></tr>";return;}
        head.innerHTML="<tr>"+data.columnas.map(c=>`<th>${escaparHTML(c)}</th>`).join("")+"</tr>";
        body.innerHTML=data.filas.map(row=>"<tr>"+data.columnas.map(c=>`<td>${escaparHTML(row[c]===null?"—":row[c])}</td>`).join("")+"</tr>").join("");
    } catch(err) { estado.textContent="Error: "+err.message+" Ejecuta primero database/ejercicio_2_postgresql.sql en Aiven."; }
}
