import { initRouter } from './core/router.js';
import { initLanguage } from './core/i18n.js';
import { initModal } from './components/modal.js';
import './modules/customers.js';
import './modules/measurements.js';
import './modules/order.js';
import './modules/receipt.js';
import './modules/orders-list.js';
import './modules/license.js';
import './modules/home.js';
import './modules/settings.js';
import './modules/team.js';

initRouter();
initLanguage();
initModal();
