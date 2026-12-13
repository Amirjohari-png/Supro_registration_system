// SUPRO Rankings Chart.js Module (ranking.js)

const rankingChartInstances = [];

function destroyRankingCharts() {
  while (rankingChartInstances.length > 0) {
    const chart = rankingChartInstances.pop();
    chart.destroy();
  }
}

function getColorForRank(rankNumber) {
  if (rankNumber === 1) return '#c2b067';
  if (rankNumber === 2) return '#a5a294';
  if (rankNumber === 3) return '#be8a63';
  return '#6d2b8a';
}

function renderRankingBarChart(canvasId, standings) {
  const canvas = document.getElementById(canvasId);
  if (!canvas || typeof Chart === 'undefined') return;

  const maxRank = Math.max(4, ...standings.map((r) => Number(r.finalRank) || 1));
  const labels = standings.map((row) => row.team);
  const barHeights = standings.map((row) => {
    const r = Number(row.finalRank) || 1;
    return Math.max(1, (maxRank + 1) - r);
  });
  const barColors = standings.map((row) => getColorForRank(Number(row.finalRank) || 1));

  const chart = new Chart(canvas.getContext('2d'), {
    type: 'bar',
    data: {
      labels,
      datasets: [
        {
          label: 'Ranking',
          data: barHeights,
          backgroundColor: barColors,
          borderRadius: 3,
          maxBarThickness: 52
        }
      ]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: {
          display: false
        },
        tooltip: {
          callbacks: {
            label: (ctx) => {
              const row = standings[ctx.dataIndex];
              if (!row) return '';
              return `Rank ${row.finalRank} — ${row.team} (${row.wonText} | ${row.lostText})`;
            }
          }
        }
      },
      scales: {
        x: {
          title: {
            display: true,
            text: 'Course',
            color: '#241e38',
            font: { size: 13, weight: '700' },
            padding: { top: 6 }
          },
          ticks: {
            color: '#1e1a2d',
            font: { size: 12, weight: '600' }
          },
          grid: {
            display: false
          },
          border: {
            display: true,
            color: '#1e1a2d',
            width: 1.5
          }
        },
        y: {
          min: 0,
          max: maxRank,
          title: {
            display: true,
            text: 'Ranking',
            align: 'end',
            color: '#241e38',
            font: { size: 13, weight: '700' }
          },
          ticks: {
            stepSize: 1,
            color: '#1e1a2d',
            font: { size: 12, weight: '600' },
            callback: (val) => {
              const num = Number(val);
              if (!Number.isInteger(num) || num <= 0 || num > maxRank) return '';
              return String((maxRank + 1) - num);
            }
          },
          grid: {
            display: false
          },
          border: {
            display: true,
            color: '#1e1a2d',
            width: 1.5
          }
        }
      }
    }
  });

  rankingChartInstances.push(chart);
}

window.SuproRankingCharts = {
  destroyAll: destroyRankingCharts,
  renderBarChart: renderRankingBarChart
};