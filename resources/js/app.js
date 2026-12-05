import './bootstrap';
import { createApp } from 'vue';
import AdminDashboard from './components/AdminDashboard.vue';
import LandingPage from './components/landing/LandingPage.vue';

// Se houver #app-admin monta o Dashboard Administrativo
const adminEl = document.getElementById('app-admin');
if (adminEl) {
    const adminApp = createApp(AdminDashboard);
    adminApp.mount('#app-admin');
}

// Se houver #app-landing monta a Landing Page Oficial
const landingEl = document.getElementById('app-landing');
if (landingEl) {
    const landingApp = createApp(LandingPage);
    landingApp.mount('#app-landing');
}
