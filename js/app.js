document.addEventListener("DOMContentLoaded", () => {
  // 🔄 Navegación SPA
  window.mostrarSeccion = function (id) {
    document.querySelectorAll(".seccion").forEach((sec) => {
      sec.style.display = sec.id === id ? "block" : "none";
    });
  };

  let datos = {}; // o const datos = {};
//************************************************mostrarSeccion*carga************************ */

  mostrarSeccion("carga"); // sección inicial

  // 📥 Procesamiento de archivo Excel
  document.getElementById("formCargaExcel").addEventListener("submit", async (e) => {
      e.preventDefault();

      const archivo = document.getElementById("excelFile").files[0];
      const mes = document.getElementById("mesCarga").value;
      if (!archivo || !mes) return alert("Debes seleccionar archivo y mes");

      const formData = new FormData();
      formData.append("excelFile", archivo);
      formData.append("mesCarga", mes);

      const res = await fetch("php/upload_excel.php", { method: "POST", body: formData, });
      const datos = await res.json();
      window.datosValidados = datos;
   });

   //*************************************mostrarSeccion****************************************/
      mostrarResumen(datos);
      mostrarSeccion("resumen");
    function validarDatos() {
  const arrayDeDatos = obtenerDatosDesdeTabla(); // o desde formulario/Excel

  fetch('php/validarDatos.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(arrayDeDatos)
  })
  .then(res => res.json())
  .then(data => {
    if (data.validacionExitosa) {
      alert("✅ Datos validados correctamente");
    } else {
      console.table(data.errores);
      alert("⚠️ Hay errores en la validación");
    }
  });
}

      
  // ✅ Confirmar carga en BD
  document.getElementById("confirmarCarga").addEventListener("click", async () => {
      if (!window.datosValidados) return;

      const res = await fetch("php/guardar_excel.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(window.datosValidados),
      });

      const resultado = await res.json();
      alert(
        `Insertados: ${resultado.insertados}, Rechazados: ${resultado.rechazados}`
      );


 
      mostrarSeccion("graficos");
      dibujarGrafico();
    });

  // 🖨️ Registrar nueva impresora
  document.getElementById("formRegistroImpresora").addEventListener("submit", async (e) => {e.preventDefault();
      const fd = new FormData(e.target);
      const datos = Object.fromEntries(fd.entries());

      const res = await fetch("php/registrar_impresora.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(datos),
      });

      const resultado = await res.json();
      const contenedor = document.getElementById("resultadoRegistro");
      contenedor.innerHTML = resultado.exito
        ? `<div class="alert alert-success">Impresora registrada ✅</div>`
        : `<div class="alert alert-danger">Error: ${resultado.error}</div>`;
    });

                      //***************************mostrarSeccion graficos***********************************************/


  // 📈 Dibujar gráfico de consumo mensual
  document.getElementById("selectorAño").addEventListener("change", dibujarGrafico);
  dibujarGrafico();
});

function mostrarResumen(datos) {
  const contenedor = document.getElementById("panelResumen");
  let html = `<table class="table table-striped table-hover">
    <thead><tr>
      <th>Serie</th><th>Depto</th><th>Ubicación</th><th>Mes</th>
      <th>Total</th><th>Color</th><th>B/N</th>
      <th>Dúplex</th><th>Simples</th><th>✔️</th>
    </tr></thead><tbody>`;

  datos.forEach((d) => {
    html += `<tr>
      <td>${d.numero_serie}</td><td>${d.departamento}</td><td>${d.ubicacion}</td><td>${d.mes}</td>
      <td>${d.total}</td><td>${d.color}</td><td>${d.bn}</td>
      <td>${d.duplex}</td><td>${d.simples}</td><td>${d.validacion}</td>
    </tr>`;
  });

  html += `</tbody></table>`;
  contenedor.innerHTML = html;
  document.getElementById("confirmarCarga").style.display = "inline-block";
}

// 🗂️ Filtrar consumo mensual ******************************************************************************Consulta*************************************************
document.getElementById("formFiltroConsumo").addEventListener("submit", async (e) => {e.preventDefault();

    const anio = document.getElementById("filtroAnio").value;
    const desde = document.getElementById("filtroDesde").value;
    const hasta = document.getElementById("filtroHasta").value;
    const serie = document.getElementById("filtroSerie").value;

    const params = new URLSearchParams();
    if (anio) params.append("anio", anio);
    if (desde && hasta) {
      params.append("desde", desde + "-01");
      params.append("hasta", hasta + "-01");
    }
    if (serie) params.append("serie", serie.trim());

    const res = await fetch(`php/filtrar_consumo.php?${params.toString()}`);
    const datos = await res.json();

    let html = `<table class="table table-striped table-bordered table-sm">
    <thead><tr>
      <th>Serie</th><th>Modelo</th><th>Departamento</th><th>Ubicación</th><th>Mes</th>
      <th>Total</th><th>Color</th><th>B/N</th><th>Dúplex</th><th>Simples</th>
    </tr></thead><tbody>`;

    datos.forEach((d) => {
      html += `<tr>
      <td>${d.numero_serie}</td><td>${d.modelo}</td><td>${
        d.departamento
      }</td><td>${d.ubicacion}</td><td>${d.mes.slice(0, 7)}</td>
      <td>${d.total}</td><td>${d.color}</td><td>${d.bn}</td><td>${
        d.duplex
      }</td><td>${d.simples}</td>
    </tr>`;
    });

    html += `</tbody></table>`;
    document.getElementById("resultadoFiltro").innerHTML = html;
  });


  //**********************************mostrarSeccion progreso**************************************/

  mostrarSeccion("progreso")
  // 📊 Cargar progreso mensual
async function cargarProgreso() {
  const res = await fetch("php/progreso_meses.php");
  const datos = await res.json();

  const meses = Object.values(datos)[0]?.meses ?? {};
  const ordenMeses = Object.keys(meses);
  let html = `<table class="table table-sm table-striped table-bordered">
    <thead><tr>
      <th>Serie</th><th>Modelo</th><th>Departamento</th>`;
  ordenMeses.forEach((m) => (html += `<th>${m.slice(0, 7)}</th>`));
  html += `</tr></thead><tbody>`;

  Object.values(datos).forEach((imp) => {
    html += `<tr>
      <td>${imp.serie}</td>
      <td>${imp.modelo}</td>
      <td>${imp.departamento}</td>`;
    ordenMeses.forEach((m) => {
      const estado = imp.meses[m];
      html += `<td>${estado ? "✅" : "❌"}</td>`;
    });
    html += `</tr>`;
  });

  html += `</tbody></table>`;
  document.getElementById("tablaProgreso").innerHTML = html;
}
//*********************************************Consumo Mensual**************************************************** */

// 🗂️ Filtrar consumo mensual

mostrarSeccion("consumoMensual")

document.addEventListener("DOMContentLoaded", function () {
  const formFiltro = document.getElementById("formFiltroConsumo");
  const tablaBody = document.getElementById("tablaConsumoBody");
  const graficoCanvas = document.getElementById("graficoConsumo");
  let grafico; // Referencia para actualizar el gráfico

  formFiltro.addEventListener("submit", async function (e) {
    e.preventDefault();
    const mes = document.getElementById("mesConsumo").value;
    const impresora = document.getElementById("impresoraSelect").value;

    if (!mes) {
      alert("Por favor selecciona un mes para consultar.");
      return;
    }

    try {
      const response = await fetch("php/consumoMensualAjax.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ mes, impresora }),
      });

      const data = await response.json();
      console.log("Respuesta del backend:", data);
      pintarTabla(data);
      pintarGrafico(data);
    } catch (error) {
      console.error("Error al consultar consumo:", error);
    }
  });

  function pintarTabla(data) {
    tablaBody.innerHTML = "";
    data.forEach((item) => {
      const fila = `
        <tr>
          <td>${item.impresora}</td>
          <td>${item.color}</td>
          <td>${item.bn}</td>
          <td>${item.duplex}</td>
          <td>${item.simples}</td>
        </tr>`;
      tablaBody.innerHTML += fila;
    });
  }

  function pintarGrafico(data) {
    const labels = data.map((item) => item.impresora);
    const color = data.map((item) => item.color);
    const bn = data.map((item) => item.bn);

    if (grafico) grafico.destroy();

    grafico = new Chart(graficoCanvas, {
      type: "bar",
      data: {
        labels: labels,
        datasets: [
          {
            label: "Color",
            data: color,
            backgroundColor: "rgba(54, 162, 235, 0.6)",
          },
          {
            label: "B/N",
            data: bn,
            backgroundColor: "rgba(255, 206, 86, 0.6)",
          },
        ],
      },
      options: {
        responsive: true,
        plugins: {
          legend: { position: "top" },
          title: { display: true, text: "Consumo por Impresora" },
        },
      },
    });
  }
});