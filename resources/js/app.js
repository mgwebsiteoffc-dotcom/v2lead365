import './bootstrap';
import './free-tools';
import Alpine from 'alpinejs';
import persist from '@alpinejs/persist';
import { setupPwa } from './pwa';

Alpine.plugin(persist);
setupPwa(Alpine);

window.Alpine = Alpine;

Alpine.start();