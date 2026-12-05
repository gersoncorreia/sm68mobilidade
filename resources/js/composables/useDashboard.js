import { ref } from 'vue';
import axios from 'axios';

export function useDashboard() {
  const loading = ref(false);
  const toastMessage = ref('');

  const showToast = (msg, duration = 3500) => {
    toastMessage.value = msg;
    setTimeout(() => {
      toastMessage.value = '';
    }, duration);
  };

  const formatStatus = (s) => {
    const map = {
      completed: 'Concluída',
      in_progress: 'Em Andamento',
      searching: 'Buscando Motorista',
      accepted: 'Motorista a Caminho',
      requested: 'Solicitada',
      cancelled: 'Cancelada',
    };
    return map[s] || s;
  };

  const getStatusBadge = (s) => {
    if (s === 'completed') return 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/20';
    if (s === 'in_progress') return 'bg-blue-500/10 text-blue-400 border border-blue-500/20';
    if (s === 'cancelled') return 'bg-rose-500/10 text-rose-400 border border-rose-500/20';
    return 'bg-amber-500/10 text-amber-400 border border-amber-500/20';
  };

  return {
    loading,
    toastMessage,
    showToast,
    formatStatus,
    getStatusBadge,
  };
}
