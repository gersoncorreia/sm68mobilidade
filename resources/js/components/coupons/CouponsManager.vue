<template>
  <div class="space-y-6">
    <div class="p-6 rounded-2xl bg-slate-900/80 border border-slate-800 shadow-xl">
      <h3 class="font-bold text-base text-white mb-4">Cadastrar Novo Cupom de Desconto</h3>
      <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div>
          <label class="text-xs text-slate-400">Código do Cupom</label>
          <input v-model="form.code" placeholder="EX: VERAO20" class="w-full mt-1 px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-sm font-bold text-white uppercase" />
        </div>
        <div>
          <label class="text-xs text-slate-400">Tipo de Desconto</label>
          <select v-model="form.discount_type" class="w-full mt-1 px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-sm font-bold text-white">
            <option value="percentage">Porcentagem (%)</option>
            <option value="fixed_amount">Valor Fixo (R$)</option>
          </select>
        </div>
        <div>
          <label class="text-xs text-slate-400">Valor do Desconto</label>
          <input type="number" v-model.number="form.discount_value" placeholder="10" class="w-full mt-1 px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-sm font-bold text-white" />
        </div>
        <div>
          <label class="text-xs text-slate-400">Limite de Usos</label>
          <input type="number" v-model.number="form.usage_limit" placeholder="100" class="w-full mt-1 px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-sm font-bold text-white" />
        </div>
      </div>
      <button @click="submit" class="mt-4 px-6 py-2.5 rounded-xl bg-gradient-to-r from-cyan-500 to-blue-600 text-white font-bold text-xs shadow-lg shadow-cyan-500/20 hover:opacity-90 transition">
        + Cadastrar Cupom
      </button>
    </div>

    <div class="rounded-2xl bg-slate-900/80 border border-slate-800 overflow-hidden shadow-xl">
      <table class="w-full text-left text-sm">
        <thead class="bg-slate-950/60 text-slate-400 font-semibold text-xs uppercase tracking-wider border-b border-slate-800">
          <tr>
            <th class="px-6 py-4">Código</th>
            <th class="px-6 py-4">Desconto</th>
            <th class="px-6 py-4">Uso / Limite</th>
            <th class="px-6 py-4">Status</th>
            <th class="px-6 py-4 text-right">Ação</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-800/60">
          <tr v-for="c in coupons" :key="c.id" class="hover:bg-slate-800/30 transition">
            <td class="px-6 py-4 font-mono font-bold text-cyan-400">{{ c.code }}</td>
            <td class="px-6 py-4 font-bold text-white">
              {{ c.discount_type === 'percentage' ? `${c.discount_value}% OFF` : `R$ ${(c.discount_value / 100).toFixed(2)} OFF` }}
            </td>
            <td class="px-6 py-4 text-slate-300">{{ c.times_used }} / {{ c.usage_limit }} utilizados</td>
            <td class="px-6 py-4">
              <span :class="['px-2.5 py-0.5 rounded-full text-xs font-bold', c.is_active ? 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/20' : 'bg-slate-800 text-slate-500']">
                {{ c.is_active ? 'Ativo' : 'Desativado' }}
              </span>
            </td>
            <td class="px-6 py-4 text-right">
              <button @click="$emit('toggle', c.id)" class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-xs font-bold text-slate-200">
                {{ c.is_active ? 'Desativar' : 'Ativar' }}
              </button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue';

defineProps({
  coupons: { type: Array, default: () => [] },
});

const emit = defineEmits(['create', 'toggle']);

const form = ref({
  code: '',
  discount_type: 'percentage',
  discount_value: 10,
  usage_limit: 100,
});

const submit = () => {
  if (!form.value.code) return;
  emit('create', { ...form.value });
  form.value = { code: '', discount_type: 'percentage', discount_value: 10, usage_limit: 100 };
};
</script>
