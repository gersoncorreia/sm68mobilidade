<template>
  <div class="flex h-screen overflow-hidden bg-slate-950 text-slate-100 font-sans">
    <AppSidebar :active-tab="activeTab" @select-tab="changeTab" />

    <main class="flex-1 flex flex-col min-w-0 overflow-y-auto bg-slate-950">
      <AppHeader 
        :title="tabTitle" 
        :loading="loading" 
        :toast-message="toastMessage" 
        @refresh="refreshCurrentTab" 
      />

      <div class="p-8 space-y-8">
        <DashboardOverview 
          v-if="activeTab === 'dashboard'" 
          :stats="stats" 
          :format-status="formatStatus" 
          :get-status-badge="getStatusBadge" 
          @go-to="changeTab" 
        />

        <DriversManager 
          v-else-if="activeTab === 'drivers'" 
          :drivers="driversList" 
          :require-driver-docs-approval="requireDriverDocsApproval"
          :toggling-driver-docs="togglingDriverDocs"
          @approve="approveDriver" 
          @toggle-block="toggleBlockDriver" 
          @filter="fetchDrivers" 
          @toggle-driver-docs="toggleDriverDocs"
        />

        <RidesManager 
          v-else-if="activeTab === 'rides'" 
          :rides="ridesList" 
          :format-status="formatStatus" 
          :get-status-badge="getStatusBadge" 
          @filter="fetchRides" 
          @cancel-ride="cancelRide" 
        />

        <PricingManager 
          v-else-if="activeTab === 'pricing'" 
          :pricing="pricingList" 
          @save="savePricing" 
          @toggle="togglePricing"
          @create="createPricing"
        />

        <CouponsManager 
          v-else-if="activeTab === 'coupons'" 
          :coupons="couponsList" 
          @create="createCoupon" 
          @toggle="toggleCoupon" 
        />

        <FinancialManager 
          v-else-if="activeTab === 'financial'" 
          :financial="financialData" 
        />
      </div>
    </main>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import axios from 'axios';
import { useDashboard } from '../composables/useDashboard';
import AppSidebar from './layout/AppSidebar.vue';
import AppHeader from './layout/AppHeader.vue';
import DashboardOverview from './dashboard/DashboardOverview.vue';
import DriversManager from './drivers/DriversManager.vue';
import RidesManager from './rides/RidesManager.vue';
import PricingManager from './pricing/PricingManager.vue';
import CouponsManager from './coupons/CouponsManager.vue';
import FinancialManager from './financial/FinancialManager.vue';

const { loading, toastMessage, showToast, formatStatus, getStatusBadge } = useDashboard();

const activeTab = ref('dashboard');
const stats = ref(null);
const driversList = ref([]);
const ridesList = ref([]);
const pricingList = ref([]);
const couponsList = ref([]);
const financialData = ref({ total_drivers_balance: 'R$ 0,00', transactions: [] });
const requireDriverDocsApproval = ref(false);
const togglingDriverDocs = ref(false);

const tabTitles = {
  dashboard: 'Dashboard Geral',
  rides: 'Despacho & Viagens',
  drivers: 'Gestão de Motoristas',
  pricing: 'Tabela de Tarifas',
  coupons: 'Cupons & Promoções',
  financial: 'Financeiro & Repasses',
};

const tabTitle = computed(() => tabTitles[activeTab.value] || 'Painel de Controle');

const changeTab = (tabId) => {
  activeTab.value = tabId;
  refreshCurrentTab();
};

const refreshCurrentTab = () => {
  const actions = {
    dashboard: fetchStats,
    drivers: () => { fetchDrivers(); fetchSettings(); },
    rides: () => fetchRides(),
    pricing: fetchPricing,
    coupons: fetchCoupons,
    financial: fetchFinancial,
  };
  actions[activeTab.value]?.();
};

const fetchStats = async () => {
  loading.value = true;
  try {
    const res = await axios.get('/admin/api/stats');
    if (res.data?.success) stats.value = res.data;
  } finally { loading.value = false; }
};

const fetchDrivers = async (filter = {}) => {
  loading.value = true;
  try {
    const res = await axios.get('/admin/api/drivers', { params: filter });
    if (res.data?.success) driversList.value = res.data.drivers;
  } finally { loading.value = false; }
};

const approveDriver = async (id) => {
  const res = await axios.post(`/admin/api/drivers/${id}/approve`);
  showToast(res.data.message);
  fetchDrivers();
};

const toggleBlockDriver = async (id) => {
  const res = await axios.post(`/admin/api/drivers/${id}/toggle-block`);
  showToast(res.data.message);
  fetchDrivers();
};

const fetchSettings = async () => {
  try {
    const res = await axios.get('/admin/api/settings');
    if (res.data?.success) {
      requireDriverDocsApproval.value = Boolean(res.data.require_driver_docs_approval);
    }
  } catch (e) {
    // ignore transient polling error
  }
};

const toggleDriverDocs = async () => {
  if (togglingDriverDocs.value) return;
  togglingDriverDocs.value = true;
  try {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const res = await axios.post('/admin/api/settings/toggle-driver-docs', {}, {
      headers: csrfToken ? { 'X-CSRF-TOKEN': csrfToken } : {},
    });
    if (res.data?.success) {
      requireDriverDocsApproval.value = Boolean(res.data.require_driver_docs_approval);
      showToast(res.data.message);
    }
  } catch (e) {
    showToast('Erro ao alterar política de cadastro de motoristas.');
  } finally {
    togglingDriverDocs.value = false;
  }
};

const fetchRides = async (filter = {}) => {
  loading.value = true;
  try {
    const res = await axios.get('/admin/api/rides', { params: filter });
    if (res.data?.success) ridesList.value = res.data.rides;
  } finally { loading.value = false; }
};

const cancelRide = async (id) => {
  if (!confirm('Deseja realmente cancelar esta corrida?')) return;
  const res = await axios.post(`/admin/api/rides/${id}/cancel`);
  showToast(res.data.message);
  fetchRides();
};

const fetchPricing = async () => {
  loading.value = true;
  try {
    const res = await axios.get('/admin/api/pricing');
    if (res.data?.success) {
      pricingList.value = res.data.pricing.map(p => ({
        ...p,
        base_fare: p.base_fare_cents / 100,
        per_km: p.per_km_cents / 100,
        per_minute: p.per_minute_cents / 100,
        min_fare: p.min_fare_cents / 100,
        min_distance_km: Number(p.min_distance_km || 3.0),
      }));
    }
  } finally { loading.value = false; }
};

const savePricing = async (rule) => {
  const res = await axios.post(`/admin/api/pricing/${rule.id}`, rule);
  showToast(res.data.message);
  fetchPricing();
};

const createPricing = async (data) => {
  try {
    const res = await axios.post('/admin/api/pricing', data);
    showToast(res.data.message);
    fetchPricing();
  } catch (e) {
    alert(e.response?.data?.message || 'Erro ao criar categoria');
  }
};

const togglePricing = async (id) => {
  try {
    const res = await axios.post(`/admin/api/pricing/${id}/toggle`);
    showToast(res.data.message);
    fetchPricing();
  } catch (e) {
    alert('Erro ao alterar status');
  }
};

const fetchCoupons = async () => {
  loading.value = true;
  try {
    const res = await axios.get('/admin/api/coupons');
    if (res.data?.success) couponsList.value = res.data.coupons;
  } finally { loading.value = false; }
};

const createCoupon = async (form) => {
  try {
    const res = await axios.post('/admin/api/coupons', form);
    showToast(res.data.message);
    fetchCoupons();
  } catch (e) { alert(e.response?.data?.message || 'Erro ao criar cupom'); }
};

const toggleCoupon = async (id) => {
  await axios.post(`/admin/api/coupons/${id}/toggle`);
  fetchCoupons();
};

const fetchFinancial = async () => {
  loading.value = true;
  try {
    const res = await axios.get('/admin/api/financial');
    if (res.data?.success) financialData.value = res.data;
  } finally { loading.value = false; }
};

onMounted(() => {
  fetchStats();
  fetchSettings();
  // Polling reativo em tempo real a cada 3 segundos
  setInterval(() => {
    refreshCurrentTab();
  }, 3000);
});
</script>
