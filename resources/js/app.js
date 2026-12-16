import './bootstrap';

import Alpine from 'alpinejs';

window.Alpine = Alpine;

import halfDay from './halfDay';
Alpine.data('halfDay', halfDay);
import calendarChange from "./calendar";
Alpine.data("calendarChange", calendarChange);
import passwordInput from "./passwordInput";
Alpine.data("passwordInput", passwordInput);
Alpine.start();
