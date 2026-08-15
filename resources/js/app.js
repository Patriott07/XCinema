import './bootstrap';
import Alpine from 'alpinejs';
import { createIcons, icons } from 'lucide';
import AOS from 'aos';
import 'aos/dist/aos.css';

window.Alpine = Alpine;
window.AOS = AOS;

document.addEventListener('DOMContentLoaded', () => {
    AOS.init({ once: true, duration: 600, offset: 60 });
    createIcons({ icons });
});

Alpine.start();

document.addEventListener('alpine:initialized', () => {
    AOS.refresh();
    createIcons({ icons });
});
