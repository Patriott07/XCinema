import './bootstrap';
import Alpine from 'alpinejs';
import { createIcons, icons } from 'lucide';

window.Alpine = Alpine;

document.addEventListener('DOMContentLoaded', () => {
    createIcons({ icons });
});

Alpine.start();

document.addEventListener('alpine:initialized', () => {
    createIcons({ icons });
});