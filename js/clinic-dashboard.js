/*
 * Administrator dashboard charts. Same chart types and options as the template's js/dashboard.js
 * (progress circle, events line, sales analytics, stacked bars, e-commerce area, gradient line),
 * fed with real data from window.clinicDashboard and coloured in the logo blue.
 * Axis labels are switched on so the numbers can be read.
 */
(function ($) {
  'use strict';
  $(function () {
    var d = window.clinicDashboard;
    if (!d || !window.Chart) {
      return;
    }
    var BLUE = '#1b4fc8', GREEN = '#17c964', ORANGE = '#ff8300', RED = '#e3342f', GREY = '#bfccda';
    Chart.defaults.global.defaultFontFamily = 'Roboto, sans-serif';
    Chart.defaults.global.defaultFontColor = '#6c7383';

    var tooltips = { backgroundColor: 'rgba(11, 46, 122, 1)', mode: 'index', intersect: false };
    var xLabels = { display: true, gridLines: { drawBorder: false, display: false }, ticks: { display: true, maxTicksLimit: 8, fontSize: 11 } };
    var yLabels = { display: true, gridLines: { drawBorder: false, display: true, color: 'rgba(0,0,0,.05)' }, ticks: { display: true, beginAtZero: true, precision: 0, fontSize: 11 } };

    // "Sessions by Channel" progress circle: share of requests already reviewed
    if ($('#circleProgress6').length && window.ProgressBar) {
      var bar = new ProgressBar.Circle(document.getElementById('circleProgress6'), {
        color: '#001737',
        strokeWidth: 10,
        trailWidth: 10,
        trailColor: '#e8eff9',
        easing: 'easeInOut',
        duration: 1400,
        text: { autoStyleContainer: false },
        from: { color: '#aaa', width: 10 },
        to: { color: BLUE, width: 10 },
        step: function (state, circle) {
          circle.path.setAttribute('stroke', state.color);
          circle.path.setAttribute('stroke-width', state.width);
          circle.setText('<p class="text-center mb-0" style="font-size:.9rem;font-weight:500">Reviewed</p>' + Math.round(circle.value() * 100) + '%');
        }
      });
      bar.text.style.fontSize = '1.875rem';
      bar.text.style.fontWeight = '700';
      bar.text.style.color = '#0b2e7a';
      bar.animate(d.handled || 0);
    }

    // "Events" filled lines: requests received / confirmed / cancelled per day
    if ($('#eventChart').length) {
      new Chart($('#eventChart').get(0).getContext('2d'), {
        type: 'line',
        data: {
          labels: d.events.labels,
          datasets: [
            { label: 'Received', data: d.events.received, borderColor: BLUE, backgroundColor: 'rgba(27, 79, 200, .1)', borderWidth: 2, fill: true },
            { label: 'Confirmed', data: d.events.confirmed, borderColor: GREEN, backgroundColor: 'rgba(23, 201, 100, .1)', borderWidth: 2, fill: true },
            { label: 'Cancelled', data: d.events.cancelled, borderColor: RED, backgroundColor: 'rgba(227, 52, 47, .1)', borderWidth: 2, fill: true }
          ]
        },
        options: {
          responsive: true, maintainAspectRatio: false,
          scales: { yAxes: [yLabels], xAxes: [$.extend(true, {}, xLabels, { ticks: { maxTicksLimit: 5 } })] },
          legend: { display: false },
          elements: { point: { radius: 0, hitRadius: 8 }, line: { tension: .1 } },
          tooltips: tooltips
        }
      });
    }

    // "Sales Analytics" lines: requests / completed / cancelled per month
    if ($('#salesanalyticChart').length) {
      new Chart($('#salesanalyticChart').get(0).getContext('2d'), {
        type: 'line',
        data: {
          labels: d.months.labels,
          datasets: [
            { label: 'Requests', data: d.months.requests, borderColor: BLUE, borderWidth: 3, fill: false },
            { label: 'Completed', data: d.months.completed, borderColor: GREEN, borderWidth: 3, fill: false },
            { label: 'Cancelled / no-show', data: d.months.lost, borderColor: ORANGE, borderWidth: 3, fill: false }
          ]
        },
        options: {
          responsive: true, maintainAspectRatio: false,
          scales: { yAxes: [yLabels], xAxes: [xLabels] },
          legend: { display: true, position: 'bottom', labels: { boxWidth: 12 } },
          elements: { point: { radius: 3, hoverRadius: 5 }, line: { tension: .4 } },
          tooltips: tooltips
        }
      });
    }

    // "Card Title" stacked bars: new patients per month by gender
    if ($('#barChartStacked').length) {
      new Chart($('#barChartStacked').get(0).getContext('2d'), {
        type: 'bar',
        data: {
          labels: d.months.labels.map(function (l) { return l.substr(0, 3); }),
          datasets: [
            { label: 'Female', data: d.months.female, backgroundColor: BLUE, borderColor: BLUE, borderWidth: 1 },
            { label: 'Male', data: d.months.male, backgroundColor: GREY, borderColor: GREY, borderWidth: 1 },
            { label: 'Other / not given', data: d.months.other, backgroundColor: '#dfe6f3', borderColor: '#dfe6f3', borderWidth: 1 }
          ]
        },
        options: {
          responsive: true, maintainAspectRatio: false,
          scales: {
            xAxes: [{ display: true, stacked: true, gridLines: { display: false }, ticks: { fontSize: 10 } }],
            yAxes: [{ stacked: true, display: false, ticks: { beginAtZero: true } }]
          },
          legend: { display: false },
          tooltips: tooltips
        }
      });
    }

    // "E-Commerce Analytics" area: requests and completed visits per day (30 days)
    if ($('#ecommerceAnalytic').length) {
      new Chart($('#ecommerceAnalytic').get(0).getContext('2d'), {
        type: 'line',
        data: {
          labels: d.days30.labels,
          datasets: [
            { label: 'Requests received', data: d.days30.requests, borderColor: BLUE, borderWidth: 3, fill: true, backgroundColor: 'rgba(27, 79, 200, .12)' },
            { label: 'Visits completed', data: d.days30.visits, borderColor: GREEN, borderWidth: 3, fill: true, backgroundColor: 'rgba(23, 201, 100, .15)' }
          ]
        },
        options: {
          responsive: true, maintainAspectRatio: false,
          scales: { yAxes: [yLabels], xAxes: [$.extend(true, {}, xLabels, { ticks: { maxTicksLimit: 10 } })] },
          legend: { display: false },
          elements: { point: { radius: 0, hitRadius: 8 }, line: { tension: .4 } },
          tooltips: tooltips
        }
      });
    }

    // "Sale Analysis Trend" gradient line: new patient sign-ups per day
    if ($('#salesTopChart').length) {
      var ctx = document.getElementById('salesTopChart').getContext('2d');
      var gradient = ctx.createLinearGradient(25, 0, 25, 110);
      gradient.addColorStop(0, 'rgba(27, 79, 200, .9)');
      gradient.addColorStop(1, 'rgba(255, 255, 255, 1)');
      new Chart(ctx, {
        type: 'line',
        data: {
          labels: d.signups.labels,
          datasets: [{ label: 'New patients', data: d.signups.data, backgroundColor: gradient, borderColor: BLUE, borderWidth: 2, fill: true }]
        },
        options: {
          responsive: true, maintainAspectRatio: false,
          scales: {
            yAxes: [{ display: false, ticks: { beginAtZero: true } }],
            xAxes: [{ display: false, gridLines: { display: false } }]
          },
          legend: { display: false },
          elements: { point: { radius: 0, hitRadius: 8 }, line: { tension: .4 } },
          tooltips: tooltips
        }
      });
    }
  });
})(jQuery);
