import { createApp } from 'vue';
import axios from 'axios';
import AdminApp from './admin.vue';

// Настройка axios для работы с базовым URL
axios.defaults.headers.common['Content-Type'] = 'application/json';
axios.defaults.headers.common['Accept'] = 'application/json';

const app = createApp(AdminApp);
app.config.globalProperties.$http = axios;
app.mount('#app');

