<template>
  <div class="space-y-6">
    <!-- Configuração de Documentação e Aprovação de Motoristas -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 p-5 rounded-2xl bg-slate-900/80 border border-slate-800 shadow-lg">
      <div class="space-y-1.5">
        <div class="flex flex-wrap items-center gap-2.5">
          <h3 class="text-sm font-bold text-white tracking-tight">Política de Cadastro de Motoristas</h3>
          <span
            :class="[
              'inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold border',
              requireDriverDocsApproval
                ? 'bg-amber-500/10 text-amber-400 border-amber-500/30'
                : 'bg-emerald-500/10 text-emerald-400 border-emerald-500/30'
            ]"
          >
            <span :class="['w-1.5 h-1.5 rounded-full', requireDriverDocsApproval ? 'bg-amber-400' : 'bg-emerald-400']"></span>
            {{ requireDriverDocsApproval ? 'Exige Documentos e Aprovação Manual' : 'Aprovação Automática (Modo Testes)' }}
          </span>
        </div>
        <p class="text-xs text-slate-400 leading-relaxed">
          {{
            requireDriverDocsApproval
              ? 'Novos motoristas cadastrados pelo app precisam informar CNH/documentos e aguardar aprovação manual neste painel.'
              : 'Novos motoristas cadastrados pelo app são aprovados automaticamente e já entram online para receber corridas sem envio de CNH.'
          }}
        </p>
      </div>
      <div class="flex items-center gap-3 shrink-0">
        <button
          type="button"
          :disabled="togglingDriverDocs"
          @click="$emit('toggle-driver-docs')"
          :class="[
            'inline-flex items-center gap-2.5 px-4 py-2.5 rounded-xl text-xs font-bold border transition cursor-pointer disabled:opacity-50',
            requireDriverDocsApproval
              ? 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30 hover:bg-emerald-500/25'
              : 'bg-amber-500/15 text-amber-300 border-amber-500/30 hover:bg-amber-500/25'
          ]"
        >
          <span
            :class="[
              'relative inline-flex h-5 w-9 items-center rounded-full transition-colors',
              requireDriverDocsApproval ? 'bg-amber-500' : 'bg-emerald-500'
            ]"
          >
            <span
              :class="[
                'inline-block h-3.5 w-3.5 transform rounded-full bg-white transition-transform',
                requireDriverDocsApproval ? 'translate-x-4.5' : 'translate-x-1'
              ]"
            ></span>
          </span>
          <span>
            {{
              togglingDriverDocs
                ? 'Atualizando...'
                : (requireDriverDocsApproval ? 'Mudar para Aprovação Automática' : 'Exigir Documentos e Aprovação Manual')
            }}
          </span>
        </button>
      </div>
    </div>

    <div class="flex flex-col sm:flex-row items-center justify-between gap-4 bg-slate-900/60 p-4 rounded-2xl border border-slate-800">
      <div class="flex items-center gap-3 w-full sm:w-auto">
        <input 
          v-model="search" 
          @input="$emit('filter', { search, status })"
          placeholder="Buscar por nome, placa ou CNH..." 
          class="px-4 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-sm text-slate-200 focus:outline-none focus:border-cyan-500 w-72"
        />
        <select 
          v-model="status" 
          @change="$emit('filter', { search, status })"
          class="px-4 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-sm text-slate-200 focus:outline-none focus:border-cyan-500"
        >
          <option value="">Todos os Status</option>
          <option value="pending">Pendentes de Aprovação</option>
          <option value="approved">Aprovados</option>
          <option value="online">Online Agora</option>
        </select>
      </div>
      <div class="text-xs text-slate-400">
        Total: <strong class="text-white">{{ drivers.length }}</strong> motoristas listados
      </div>
    </div>

    <div class="rounded-2xl bg-slate-900/80 border border-slate-800 overflow-hidden shadow-xl">
      <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
          <thead class="bg-slate-950/60 text-slate-400 font-semibold text-xs uppercase tracking-wider border-b border-slate-800">
            <tr>
              <th class="px-6 py-4">Motorista</th>
              <th class="px-6 py-4">Veículo & Placa</th>
              <th class="px-6 py-4">CNH / CRLV</th>
              <th class="px-6 py-4">Categoria</th>
              <th class="px-6 py-4">Saldo Carteira</th>
              <th class="px-6 py-4">Cadastro</th>
              <th class="px-6 py-4">Conexão</th>
              <th class="px-6 py-4 text-right">Ações</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-800/60">
            <tr v-for="d in drivers" :key="d.id" class="hover:bg-slate-800/30 transition">
              <td class="px-6 py-4">
                <div class="font-bold text-white">{{ d.name }}</div>
                <div class="text-xs text-slate-400">{{ d.phone }} • {{ d.email }}</div>
                <div class="text-xs text-amber-400 mt-0.5">★ {{ d.rating }} ({{ d.total_rides }} corridas)</div>
              </td>
              <td class="px-6 py-4 text-slate-300">
                <div>{{ d.vehicle }}</div>
                <div class="text-xs text-cyan-400 font-mono font-bold">{{ d.plate }} • {{ d.color }} ({{ d.year }})</div>
              </td>
              <td class="px-6 py-4 font-mono text-xs text-slate-300">
                <div>CNH: {{ d.cnh }}</div>
                <div class="text-slate-500">CRLV: {{ d.crlv }}</div>
              </td>
              <td class="px-6 py-4">
                <span class="px-2.5 py-0.5 rounded-md text-xs font-bold bg-slate-800 text-cyan-400 border border-slate-700">
                  {{ d.category }}
                </span>
              </td>
              <td class="px-6 py-4 font-semibold text-emerald-400">
                {{ d.balance }}
              </td>
              <td class="px-6 py-4 whitespace-nowrap">
                <span 
                  :class="[
                    'inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold border',
                    !d.is_approved 
                      ? 'bg-amber-500/10 text-amber-400 border-amber-500/20' 
                      : 'bg-emerald-500/10 text-emerald-400 border-emerald-500/20'
                  ]"
                >
                  {{ !d.is_approved ? 'Pendente' : 'Aprovado' }}
                </span>
              </td>
              <td class="px-6 py-4 whitespace-nowrap">
                <span 
                  :class="[
                    'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold border',
                    d.is_online 
                      ? 'bg-emerald-500/10 text-emerald-400 border-emerald-500/20' 
                      : 'bg-slate-800/80 text-slate-400 border-slate-700/60'
                  ]"
                >
                  <span :class="['w-1.5 h-1.5 rounded-full', d.is_online ? 'bg-emerald-400 animate-pulse' : 'bg-slate-500']"></span>
                  {{ d.is_online ? 'Online' : 'Offline' }}
                </span>
              </td>
              <td class="px-6 py-4 text-right space-x-2">
                <button 
                  v-if="!d.is_approved"
                  @click="$emit('approve', d.id)"
                  class="px-3 py-1.5 rounded-lg bg-emerald-500/20 text-emerald-400 border border-emerald-500/30 text-xs font-bold hover:bg-emerald-500/30 transition"
                >
                  Aprovar
                </button>
                <button 
                  @click="$emit('toggle-block', d.id)"
                  :class="[
                    'px-3 py-1.5 rounded-lg text-xs font-bold transition',
                    d.user_status === 'suspended' 
                      ? 'bg-blue-500/20 text-blue-400 border border-blue-500/30 hover:bg-blue-500/30' 
                      : 'bg-rose-500/20 text-rose-400 border border-rose-500/30 hover:bg-rose-500/30'
                  ]"
                >
                  {{ d.user_status === 'suspended' ? 'Desbloquear' : 'Bloquear' }}
                </button>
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
  drivers: { type: Array, default: () => [] },
  requireDriverDocsApproval: { type: Boolean, default: false },
  togglingDriverDocs: { type: Boolean, default: false },
});

defineEmits(['approve', 'toggle-block', 'filter', 'toggle-driver-docs']);

const search = ref('');
const status = ref('');
</script>
