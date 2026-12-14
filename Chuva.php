<?php
// Página que mostra um gráfico com a chance de chuva, usando a API Open-Meteo.
// Toda a lógica roda em JavaScript no navegador.
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Chance de chuva</title>

  <!-- Biblioteca de gráficos -->
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>

  <style>
    body {
      font-family: sans-serif;
      background: #0f1720;
      color: #e6edf3;
      margin: 0;
      padding: 20px;
    }
    .caixa { max-width: 900px; margin: 0 auto; }
    form { display: flex; gap: 8px; margin-bottom: 16px; }
    input {
      flex: 1; padding: 10px; border-radius: 6px;
      border: 1px solid #334; background: #1a2430; color: inherit;
    }
    button {
      padding: 10px 18px; border: 0; border-radius: 6px;
      background: #2f81f7; color: white; cursor: pointer;
    }
    #status { margin-bottom: 12px; color: #9fb0c0; }
    .grafico { background: #1a2430; padding: 16px; border-radius: 8px; }
  </style>
</head>
<body>
  <div class="caixa">
    <h1>Chance de chuva</h1>

    <form id="formulario">
      <input type="text" id="cidade" value="São Paulo" placeholder="Digite uma cidade">
      <button type="submit">Buscar</button>
    </form>

    <div id="status"></div>

    <div class="grafico">
      <canvas id="grafico"></canvas>
    </div>
  </div>

  <script>
    const statusEl = document.getElementById('status');
    let grafico = null; // guarda o gráfico atual para podermos recriá-lo

    // 1) Converte o nome da cidade em latitude/longitude
    async function buscarCidade(nome) {
      const url = 'https://geocoding-api.open-meteo.com/v1/search'
                + '?name=' + encodeURIComponent(nome)
                + '&count=1&language=pt';

      const resposta = await fetch(url);
      const dados = await resposta.json();

      if (!dados.results || dados.results.length === 0) {
        throw new Error('Cidade não encontrada');
      }
      return dados.results[0];
    }

    // 2) Busca a previsão de chuva dessa localização
    async function buscarChuva(latitude, longitude) {
      const url = 'https://api.open-meteo.com/v1/forecast'
                + '?latitude=' + latitude
                + '&longitude=' + longitude
                + '&hourly=precipitation_probability'
                + '&forecast_days=3'
                + '&timezone=auto';

      const resposta = await fetch(url);
      if (!resposta.ok) throw new Error('Erro ao consultar a previsão');
      return await resposta.json();
    }

    // 3) Desenha o gráfico
    function desenharGrafico(horas, probabilidades) {
      // Transforma "2026-12-14T15:00" em "14/12 15h"
      const rotulos = horas.map(h => {
        const d = new Date(h);
        const dia = String(d.getDate()).padStart(2, '0');
        const mes = String(d.getMonth() + 1).padStart(2, '0');
        return dia + '/' + mes + ' ' + d.getHours() + 'h';
      });

      // Se já existe um gráfico, destrói antes de criar outro
      if (grafico) grafico.destroy();

      grafico = new Chart(document.getElementById('grafico'), {
        type: 'line',
        data: {
          labels: rotulos,
          datasets: [{
            label: 'Chance de chuva (%)',
            data: probabilidades,
            borderColor: '#2f81f7',
            backgroundColor: 'rgba(47, 129, 247, 0.25)',
            fill: true,
            tension: 0.3,
            pointRadius: 0
          }]
        },
        options: {
          scales: {
            y: { min: 0, max: 100, title: { display: true, text: '%' } },
            x: { ticks: { maxTicksLimit: 12 } }
          }
        }
      });
    }

    // 4) Junta tudo
    async function atualizar(nomeCidade) {
      try {
        statusEl.textContent = 'Carregando...';

        const local = await buscarCidade(nomeCidade);
        const previsao = await buscarChuva(local.latitude, local.longitude);

        desenharGrafico(
          previsao.hourly.time,
          previsao.hourly.precipitation_probability
        );

        statusEl.textContent = 'Previsão para ' + local.name
          + (local.admin1 ? ' - ' + local.admin1 : '');
      } catch (erro) {
        statusEl.textContent = 'Erro: ' + erro.message;
      }
    }

    // Quando o formulário é enviado
    document.getElementById('formulario').addEventListener('submit', (e) => {
      e.preventDefault(); // evita recarregar a página
      atualizar(document.getElementById('cidade').value);
    });

    // Carrega algo logo ao abrir a página
    atualizar('São Paulo');
  </script>
</body>
</html>