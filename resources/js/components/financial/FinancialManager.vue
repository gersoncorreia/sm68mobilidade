<template>
  <div class="space-y-6">
    <div class="p-6 rounded-2xl bg-gradient-to-r from-slate-900 via-slate-900/80 to-slate-800/60 border border-slate-800 flex items-center justify-between">
      <div>
        <span class="text-xs uppercase font-semibold text-slate-400">Total Acumulado em Carteiras de Motoristas</span>
        <div class="text-3xl font-black text-emerald-400 mt-1">{{ financial.total_drivers_balance || 'R$ 0,00' }}</div>
      </div>
      <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
        Pronto para Repasse PIX
      </span>
    </div>

    <div class="rounded-2xl bg-slate-900/80 border border-slate-800 overflow-hidden shadow-xl">
      <div class="p-6 border-b border-slate-800">
        <h3 class="font-bold text-base text-white">Extrato de Transações e Comissões</h3>
        <p class="text-xs text-slate-400">Histórico de créditos de corridas e deduções de taxas</p>
      </div>
      <table class="w-full text-left text-sm">
        <thead class="bg-slate-950/60 text-slate-400 font-semibold text-xs uppercase tracking-wider border-b border-slate-800">
          <tr>
            <th class="px-6 py-4">Data</th>
            <th class="px-6 py-4">Motorista</th>
            <th class="px-6 py-4">Descrição</th>
            <th class="px-6 py-4">Tipo</th>
            <th class="px-6 py-4 text-right">Valor Líquido</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-800/60">
          <tr v-for="t in financial.transactions" :key="t.id" class="hover:bg-slate-800/30 transition">
            <td class="px-6 py-4 text-xs font-mono text-slate-400">{{ t.created_at ? new Date(t.created_at).toLocaleDateString() : t.date }}</td>
            <td class="px-6 py-4 font-bold text-slate-200">
              <div>{{ t.driver?.user?.name || t.driver }}</div>
              <div class="text-xs text-slate-500 font-normal">{{ t.driver?.vehicle_model || t.vehicle }}</div>
            </td>
            <td class="px-6 py-4 text-slate-300 text-xs">{{ t.description }}</td>
            <td class="px-6 py-4">
              <span class="px-2 py-0.5 rounded text-xs font-bold bg-slate-800 text-cyan-400 font-mono">
                {{ t.type }}
              </span>
            </td>
            <td class="px-6 py-4 text-right font-black text-emerald-400">
              {{ t.amount || `R$ ${((t.amount_cents || 0)/100).toFixed(2)}` }}
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>

<script setup>
defineProps({
  financial: { type: Object, default: () => ({ total_drivers_balance: 'R$ 0,00', transactions: [] }) },
});
</script>
