<template>
  <div class="space-y-8">
    <!-- KPIS -->
    <section class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5">
      <div class="p-5 rounded-2xl bg-gradient-to-b from-slate-900 to-slate-900/60 border border-slate-800 shadow-xl group hover:border-cyan-500/40 transition">
        <div class="flex items-center justify-between">
          <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Faturamento Hoje</span>
          <div class="w-10 h-10 rounded-xl bg-cyan-500/10 border border-cyan-500/20 flex items-center justify-center text-cyan-400">
            <DollarSign class="w-5 h-5" />
          </div>
        </div>
        <div class="mt-4">
          <div class="text-2xl font-black text-white tracking-tight">{{ stats?.kpis?.today_revenue || 'R$ 0,00' }}</div>
          <p class="text-xs text-emerald-400 flex items-center gap-1 mt-1 font-medium">
            <ArrowUpRight class="w-3.5 h-3.5" />
            <span>Volume bruto transacionado</span>
          </p>
        </div>
      </div>

      <div class="p-5 rounded-2xl bg-gradient-to-b from-slate-900 to-slate-900/60 border border-slate-800 shadow-xl group hover:border-blue-500/40 transition">
        <div class="flex items-center justify-between">
          <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Taxa da Plataforma</span>
          <div class="w-10 h-10 rounded-xl bg-blue-500/10 border border-blue-500/20 flex items-center justify-center text-blue-400">
            <TrendingUp class="w-5 h-5" />
          </div>
        </div>
        <div class="mt-4">
          <div class="text-2xl font-black text-white tracking-tight">{{ stats?.kpis?.platform_earnings || 'R$ 0,00' }}</div>
          <p class="text-xs text-slate-400 mt-1 font-medium">15% líquido da empresa</p>
        </div>
      </div>

      <div class="p-5 rounded-2xl bg-gradient-to-b from-slate-900 to-slate-900/60 border border-slate-800 shadow-xl group hover:border-emerald-500/40 transition">
        <div class="flex items-center justify-between">
          <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Motoristas Online</span>
          <div class="w-10 h-10 rounded-xl bg-emerald-500/10 border border-emerald-500/20 flex items-center justify-center text-emerald-400">
            <Car class="w-5 h-5" />
          </div>
        </div>
        <div class="mt-4">
          <div class="text-2xl font-black text-emerald-400 tracking-tight flex items-center gap-2">
            <span>{{ stats?.kpis?.online_drivers || 0 }}</span>
            <span class="text-sm font-normal text-slate-400">/ {{ stats?.kpis?.total_drivers || 0 }} total</span>
          </div>
          <p class="text-xs text-emerald-400 mt-1 font-medium">Conectados e transmitindo GPS</p>
        </div>
      </div>

      <div class="p-5 rounded-2xl bg-gradient-to-b from-slate-900 to-slate-900/60 border border-slate-800 shadow-xl group hover:border-purple-500/40 transition">
        <div class="flex items-center justify-between">
          <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Corridas Ativas</span>
          <div class="w-10 h-10 rounded-xl bg-purple-500/10 border border-purple-500/20 flex items-center justify-center text-purple-400">
            <Activity class="w-5 h-5" />
          </div>
        </div>
        <div class="mt-4">
          <div class="text-2xl font-black text-purple-400 tracking-tight">{{ stats?.kpis?.active_rides || 0 }}</div>
          <p class="text-xs text-slate-400 mt-1 font-medium">No mapa da cidade neste instante</p>
        </div>
      </div>
    </section>

    <!-- TABELA E RADAR -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
      <div class="lg:col-span-2 rounded-2xl bg-slate-900/80 border border-slate-800 overflow-hidden shadow-xl">
        <div class="p-6 border-b border-slate-800 flex items-center justify-between">
          <div>
            <h3 class="font-bold text-base text-white">Últimas Viagens Registradas</h3>
            <p class="text-xs text-slate-400">Passageiro, motorista e valores</p>
          </div>
          <button @click="$emit('go-to', 'rides')" class="text-xs text-cyan-400 hover:underline font-bold">
            Ver Todas →
          </button>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full text-left text-sm">
            <thead class="bg-slate-950/60 text-slate-400 font-semibold text-xs uppercase tracking-wider border-b border-slate-800">
              <tr>
                <th class="px-6 py-4">ID</th>
                <th class="px-6 py-4">Passageiro</th>
                <th class="px-6 py-4">Motorista</th>
                <th class="px-6 py-4">Valor</th>
                <th class="px-6 py-4">Status</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-800/60">
              <tr v-for="ride in stats?.recent_rides" :key="ride.id" class="hover:bg-slate-800/30 transition">
                <td class="px-6 py-4 font-mono text-xs text-slate-400">#{{ ride.id }}</td>
                <td class="px-6 py-4 font-medium text-slate-200">
                  <div>{{ ride.passenger }}</div>
                  <div class="text-xs text-slate-400 truncate max-w-xs">{{ ride.destination }}</div>
                </td>
                <td class="px-6 py-4 text-slate-300">{{ ride.driver }}</td>
                <td class="px-6 py-4 font-semibold text-slate-200">
                  <div>{{ ride.fare_formatted }}</div>
                  <div class="text-[11px] text-slate-500 font-normal">{{ ride.payment_method }}</div>
                </td>
                <td class="px-6 py-4">
                  <span :class="['px-2.5 py-1 rounded-full text-xs font-medium', getStatusBadge(ride.status)]">
                    {{ formatStatus(ride.status) }}
                  </span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Radar Rápido -->
      <div class="rounded-2xl bg-slate-900/80 border border-slate-800 overflow-hidden shadow-xl flex flex-col">
        <div class="p-6 border-b border-slate-800 flex items-center justify-between">
          <div>
            <h3 class="font-bold text-base text-white">Radar de Motoristas</h3>
            <p class="text-xs text-slate-400">Veículos transmitindo telemetria</p>
          </div>
          <button @click="$emit('go-to', 'drivers')" class="text-xs text-cyan-400 hover:underline font-bold">
            Gerenciar →
          </button>
        </div>

        <div class="p-4 space-y-3 flex-1 overflow-y-auto">
          <div v-for="driver in stats?.drivers" :key="driver.id" class="p-4 rounded-xl bg-slate-950/60 border border-slate-800">
            <div class="flex items-center justify-between">
              <div class="font-semibold text-slate-100">{{ driver.name }}</div>
              <span class="px-2 py-0.5 rounded text-xs font-bold bg-amber-500/10 text-amber-400 border border-amber-500/20">
                ★ {{ driver.rating }}
              </span>
            </div>
            <div class="text-xs text-slate-400 mt-1 flex items-center justify-between">
              <span>{{ driver.vehicle }}</span>
              <span class="text-emerald-400 font-medium">Online</span>
            </div>
            <div class="mt-2 pt-2 border-t border-slate-800/80 flex items-center justify-between text-xs text-slate-500">
              <span>Placa: {{ driver.plate }}</span>
              <span class="text-cyan-400 font-semibold">{{ driver.category }}</span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { DollarSign, ArrowUpRight, TrendingUp, Car, Activity } from 'lucide-vue-next';

defineProps({
  stats: { type: Object, default: () => ({}) },
  formatStatus: { type: Function, required: true },
  getStatusBadge: { type: Function, required: true },
});

defineEmits(['go-to']);
</script>
