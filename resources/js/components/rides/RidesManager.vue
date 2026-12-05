<template>
  <div class="space-y-6">
    <div class="flex items-center justify-between bg-slate-900/60 p-4 rounded-2xl border border-slate-800">
      <div class="flex items-center gap-3">
        <select 
          v-model="status" 
          @change="$emit('filter', { status, category })"
          class="px-4 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-sm text-slate-200 focus:outline-none focus:border-cyan-500"
        >
          <option value="all">Todos os Status</option>
          <option value="in_progress">Em Andamento</option>
          <option value="searching">Buscando Motorista</option>
          <option value="accepted">Aceitas</option>
          <option value="completed">Concluídas</option>
          <option value="cancelled">Canceladas</option>
        </select>
        <select 
          v-model="category" 
          @change="$emit('filter', { status, category })"
          class="px-4 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-sm text-slate-200 focus:outline-none focus:border-cyan-500"
        >
          <option value="all">Todas Categorias</option>
          <option value="pop">POP</option>
          <option value="comfort">COMFORT</option>
          <option value="moto">MOTO</option>
        </select>
      </div>
      <div class="text-xs text-slate-400">
        Total de Viagens: <strong class="text-white">{{ rides.length }}</strong>
      </div>
    </div>

    <div class="rounded-2xl bg-slate-900/80 border border-slate-800 overflow-hidden shadow-xl">
      <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
          <thead class="bg-slate-950/60 text-slate-400 font-semibold text-xs uppercase tracking-wider border-b border-slate-800">
            <tr>
              <th class="px-6 py-4">ID</th>
              <th class="px-6 py-4">Passageiro</th>
              <th class="px-6 py-4">Motorista</th>
              <th class="px-6 py-4">Origem / Destino</th>
              <th class="px-6 py-4">Tarifa / Divisão</th>
              <th class="px-6 py-4">Status</th>
              <th class="px-6 py-4 text-right">Central</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-800/60">
            <tr v-for="r in rides" :key="r.id" class="hover:bg-slate-800/30 transition">
              <td class="px-6 py-4 font-mono text-xs text-slate-400">#{{ r.id }}</td>
              <td class="px-6 py-4">
                <div class="font-bold text-white">{{ r.passenger }}</div>
                <div class="text-xs text-slate-400">{{ r.passenger_phone }}</div>
              </td>
              <td class="px-6 py-4">
                <div class="font-bold text-slate-200">{{ r.driver }}</div>
                <div class="text-xs text-slate-400">{{ r.vehicle }}</div>
              </td>
              <td class="px-6 py-4 max-w-sm">
                <div class="text-xs text-slate-300 truncate font-medium">🛫 {{ r.origin }}</div>
                <div class="text-xs text-slate-400 truncate mt-1">🏁 {{ r.destination }}</div>
                <div class="text-[11px] text-cyan-400 mt-1 font-semibold">{{ r.distance_km }} • {{ r.category }}</div>
              </td>
              <td class="px-6 py-4">
                <div class="font-bold text-white">{{ r.fare_formatted }}</div>
                <div class="text-xs text-emerald-400">Líq: {{ r.driver_earnings }}</div>
                <div class="text-[11px] text-slate-500">Taxa: {{ r.platform_fee }}</div>
              </td>
              <td class="px-6 py-4">
                <span :class="['px-2.5 py-1 rounded-full text-xs font-medium', getStatusBadge(r.status)]">
                  {{ formatStatus(r.status) }}
                </span>
              </td>
              <td class="px-6 py-4 text-right">
                <button 
                  v-if="['requested', 'searching', 'accepted', 'in_progress'].includes(r.status)"
                  @click="$emit('cancel-ride', r.id)"
                  class="px-3 py-1.5 rounded-lg bg-rose-500/20 text-rose-400 border border-rose-500/30 text-xs font-bold hover:bg-rose-500/30 transition"
                >
                  Cancelar
                </button>
                <span v-else class="text-xs text-slate-600 font-mono">-</span>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue';

defineProps({
  rides: { type: Array, default: () => [] },
  formatStatus: { type: Function, required: true },
  getStatusBadge: { type: Function, required: true },
});

defineEmits(['filter', 'cancel-ride']);

const status = ref('all');
const category = ref('all');
</script>
