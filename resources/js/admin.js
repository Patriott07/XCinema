import './bootstrap';
import Alpine from 'alpinejs';
import { createIcons, icons } from 'lucide';
import { Chart } from 'chart.js/auto';

window.Alpine = Alpine;
window.Chart = Chart;

document.addEventListener('DOMContentLoaded', () => {
    createIcons({ icons });
});

Alpine.start();

document.addEventListener('alpine:initialized', () => {
    createIcons({ icons });
});
