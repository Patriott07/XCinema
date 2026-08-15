import './bootstrap';
import Alpine from 'alpinejs';
import { createIcons, icons } from 'lucide';
import { Chart } from 'chart.js/auto';
import AOS from 'aos';
import 'aos/dist/aos.css';

window.Alpine = Alpine;
window.Chart = Chart;
window.AOS = AOS;

document.addEventListener('DOMContentLoaded', () => {
    AOS.init({ once: true, duration: 600, offset: 40 });
    createIcons({ icons });
});

Alpine.start();

document.addEventListener('alpine:initialized', () => {
    AOS.refresh();
    createIcons({ icons });
});