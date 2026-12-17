import './bootstrap';
import Alpine from 'alpinejs';

// flatpickr
import flatpickr from 'flatpickr';
import 'flatpickr/dist/flatpickr.min.css';



window.Alpine = Alpine;
window.flatpickr = flatpickr;

Alpine.start();

// ApexCharts (~500 KB) is only fetched on pages that actually render a chart.
const withApex = (load) => import('apexcharts').then((m) => {
    window.ApexCharts = m.default;
    return load();
});

// Initialize components on DOM ready
document.addEventListener('DOMContentLoaded', () => {
    // Map imports
    if (document.querySelector('#mapOne')) {
        import('./components/map').then(module => module.initMap());
    }

    // Chart imports
    if (document.querySelector('#chartOne')) {
        withApex(() => import('./components/chart/chart-1')).then(module => module.initChartOne());
    }
    if (document.querySelector('#chartTwo')) {
        withApex(() => import('./components/chart/chart-2')).then(module => module.initChartTwo());
    }
    if (document.querySelector('#chartThree')) {
        withApex(() => import('./components/chart/chart-3')).then(module => module.initChartThree());
    }
    if (document.querySelector('#chartSix')) {
        withApex(() => import('./components/chart/chart-6')).then(module => module.initChartSix());
    }
    if (document.querySelector('#chartEight')) {
        withApex(() => import('./components/chart/chart-8')).then(module => module.initChartEight());
    }
    if (document.querySelector('#chartThirteen')) {
        withApex(() => import('./components/chart/chart-13')).then(module => module.initChartThirteen());
    }

    // Calendar init
    if (document.querySelector('#calendar')) {
        import('./components/calendar-init').then(module => module.calendarInit());
    }
});
