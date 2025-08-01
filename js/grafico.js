let chart = null;

function dibujarGraficoTop10() {
  const mes  = document.getElementById("filtroMes").value;
  const anio = document.getElementById("filtroAnio").value;

  const url = (mes && anio)
    ? `php/grafico_top10.php?mes=${mes}&anio=${anio}`
    : `php/grafico_top10.php`;

  fetch(url)
    .then(res => {
      if (!res.ok) throw new Error(`Error ${res.status}: ${res.statusText}`);
      return res.json();
    })
    .then(({ mes, top10 }) => {
      if (!top10 || top10.length === 0) {
        alert("No hay datos del mes seleccionado.");
        return;
      }

      const labels      = top10.map(d => `${d.serie} (${d.departamento})`);
      const valores     = top10.map(d => d.total);
      const modelos     = top10.map(d => d.modelo);
      const ubicaciones = top10.map(d => d.ubicacion);

      const canvas = document.getElementById("graficoDepartamentos");
      const ctx = canvas.getContext("2d");

      if (chart) {
        chart.destroy();
        chart = null;
      }

      chart = new Chart(ctx, {
        type: "bar",
        data: {
          labels,
          datasets: [{
            label: `Top 10 consumo total – ${mes.slice(0, 7)}`,
            data: valores,
            backgroundColor: "#0dcaf0"
          }],
          customModel: modelos,
          customUbicacion: ubicaciones
        },
        options: {
          plugins: {
            title: {
              display: true,
              text: "Top 10 impresoras con mayor consumo mensual",
              color: "#fff"
            },
            tooltip: {
              callbacks: {
                label: ctx => {
                  const i = ctx.dataIndex;
                  return `${ctx.formattedValue} páginas\n📦 ${ctx.chart.data.customModel[i]}\n📍 ${ctx.chart.data.customUbicacion[i]}`;
                }
              }
            },
            legend: { display: false }
          },
          scales: {
            x: { ticks: { color: "#fff" } },
            y: { beginAtZero: true, ticks: { color: "#fff" } }
          }
        }
      });
    })
    .catch(err => {
      console.error("Error al obtener datos:", err);
      alert("Hubo un problema al cargar el gráfico. Verifica el backend.");
    });
}