/*
 * CBO dashboard charts. Same chart types, colours and options as the
 * template's js/dashboard.js, fed with real data from window.samDashboard.
 */
(function ($) {
  'use strict';
  $(function () {
    var d = window.samDashboard;
    if (!d) {
      return;
    }

    function ksh(v) {
      return 'KSh ' + Number(v).toLocaleString(undefined, { maximumFractionDigits: 0 });
    }

    // Tooltips show the dataset name and a KSh amount
    var moneyTooltips = {
      backgroundColor: 'rgba(2, 171, 254, 1)',
      callbacks: {
        label: function (item, data) {
          return data.datasets[item.datasetIndex].label + ': ' + ksh(item.yLabel);
        }
      }
    };

    /* Weekly collection rate - template "circleProgress6" */
    if ($('#circleProgress6').length) {
      var bar = new ProgressBar.Circle(document.getElementById('circleProgress6'), {
        color: '#001737',
        strokeWidth: 10,
        trailWidth: 10,
        easing: 'easeInOut',
        duration: 1400,
        text: { autoStyleContainer: false },
        from: { color: '#aaa', width: 10 },
        to: { color: '#2617c9', width: 10 },
        step: function (state, circle) {
          circle.path.setAttribute('stroke', state.color);
          circle.path.setAttribute('stroke-width', state.width);
          circle.setText('<p class="text-center mb-0">Collected</p>' + Math.round(circle.value() * 100) + '%');
        }
      });
      bar.text.style.fontSize = '1.875rem';
      bar.text.style.fontWeight = '700';
      bar.animate(Math.min(1, Number($('#circleProgress6').data('value')) || 0));
    }

    /* Money in vs out - template "eventChart" (filled lines, hidden axes) */
    if ($('#eventChart').length) {
      new Chart($('#eventChart').get(0).getContext('2d'), {
        type: 'line',
        data: {
          labels: d.months,
          datasets: [{
            label: 'Money in',
            data: d.money['in'],
            borderColor: ['rgba(23, 23, 201)'],
            backgroundColor: ['rgba(23, 23, 201,.1)'],
            borderWidth: 1,
            fill: true
          }, {
            label: 'Money out',
            data: d.money.out,
            borderColor: ['rgba(242, 18, 38)'],
            backgroundColor: ['rgba(242, 18, 38,.1)'],
            borderWidth: 1,
            fill: true
          }]
        },
        options: {
          scales: {
            yAxes: [{ display: false, ticks: { beginAtZero: true } }],
            xAxes: [{ display: false, position: 'bottom', gridLines: { drawBorder: false, display: true }, ticks: { display: false } }]
          },
          legend: { display: false },
          elements: { point: { radius: 0, hitRadius: 8 }, line: { tension: .1 } },
          tooltips: moneyTooltips
        }
      });
    }

    /* Sales by payment channel - template "salesanalyticChart" */
    if ($('#salesanalyticChart').length) {
      new Chart($('#salesanalyticChart').get(0).getContext('2d'), {
        type: 'line',
        data: {
          labels: d.months,
          datasets: [{
            label: 'Cash',
            data: d.sales.cash,
            borderColor: ['#3022cb'],
            borderWidth: 3,
            fill: false
          }, {
            label: 'M-Pesa & bank',
            data: d.sales.mobile,
            borderColor: ['#ff8300'],
            borderWidth: 3,
            fill: false
          }, {
            label: 'Member credit',
            data: d.sales.credit,
            borderColor: ['#f2125e'],
            borderWidth: 3,
            fill: false
          }]
        },
        options: {
          scales: {
            yAxes: [{ display: true, gridLines: { drawBorder: false, display: true }, ticks: { display: false, beginAtZero: true } }],
            xAxes: [{ display: true, position: 'bottom', gridLines: { drawBorder: false, display: false }, ticks: { display: true } }]
          },
          legend: { display: false },
          elements: { point: { radius: 0, hitRadius: 8 }, line: { tension: .4 } },
          tooltips: moneyTooltips
        }
      });
    }

    /* Contributions vs sales - template "barChartStacked" */
    if ($('#barChartStacked').length) {
      new Chart($('#barChartStacked').get(0).getContext('2d'), {
        type: 'bar',
        data: {
          labels: d.months,
          datasets: [{
            label: 'Contributions',
            data: d.contributions,
            backgroundColor: d.months.map(function () { return '#2b80ff'; }),
            borderColor: d.months.map(function () { return '#2b80ff'; }),
            borderWidth: 1,
            fill: false
          }, {
            label: 'Sales',
            data: d.sales.total,
            backgroundColor: d.months.map(function () { return '#bfccda'; }),
            borderColor: d.months.map(function () { return '#bfccda'; }),
            borderWidth: 1,
            fill: false
          }]
        },
        options: {
          scales: {
            xAxes: [{ display: false, stacked: true, gridLines: { display: false } }],
            yAxes: [{ stacked: true, display: false }]
          },
          legend: { display: false, position: 'bottom' },
          elements: { point: { radius: 0 } },
          tooltips: moneyTooltips
        }
      });
    }

    /* Position by year - template "ecommerceAnalytic" */
    if ($('#ecommerceAnalytic').length) {
      new Chart($('#ecommerceAnalytic').get(0).getContext('2d'), {
        type: 'line',
        data: {
          labels: d.periods.labels,
          datasets: [{
            label: 'Closing position',
            data: d.periods.closing,
            borderColor: ['#392ccd'],
            borderWidth: 3,
            fill: true,
            backgroundColor: 'rgba(242, 250, 247, .6)'
          }, {
            label: 'Opening capital',
            data: d.periods.opening,
            borderColor: ['#17c964'],
            borderWidth: 3,
            fill: true,
            backgroundColor: 'rgba(200, 200, 200,.5)'
          }]
        },
        options: {
          scales: {
            yAxes: [{ display: true, gridLines: { drawBorder: false, display: true }, ticks: { display: false, beginAtZero: true } }],
            xAxes: [{ display: true, position: 'bottom', gridLines: { drawBorder: false, display: false }, ticks: { display: true } }]
          },
          legend: { display: false },
          elements: { point: { radius: 3, hitRadius: 10 }, line: { tension: .4 } },
          tooltips: moneyTooltips
        }
      });
    }

    /* Daily sales - template "salesTopChart" (gradient area) */
    if ($('#salesTopChart').length) {
      var ctx = document.getElementById('salesTopChart').getContext('2d');
      var gradient = ctx.createLinearGradient(25, 0, 25, 110);
      gradient.addColorStop(0, 'rgba(242,18,94, 1)');
      gradient.addColorStop(1, 'rgba(255, 255, 255, 1)');
      new Chart(ctx, {
        type: 'line',
        data: {
          labels: d.daily.labels,
          datasets: [{
            label: 'Sales',
            data: d.daily.values,
            backgroundColor: gradient,
            borderColor: ['rgba(242,18,94)'],
            borderWidth: 2,
            fill: true
          }]
        },
        options: {
          scales: {
            yAxes: [{ display: true, gridLines: { display: true, drawBorder: true }, ticks: { display: false, beginAtZero: true } }],
            xAxes: [{ display: true, gridLines: { display: true, drawBorder: false }, ticks: { beginAtZero: true, maxTicksLimit: 4, maxRotation: 360, minRotation: 360, padding: 10 } }]
          },
          legend: { display: false },
          elements: { point: { radius: 0, hitRadius: 8 }, line: { tension: 0.1 } },
          tooltips: $.extend({}, moneyTooltips, { backgroundColor: 'rgba(31, 59, 179, 1)' })
        }
      });
    }
  });
})(jQuery);
