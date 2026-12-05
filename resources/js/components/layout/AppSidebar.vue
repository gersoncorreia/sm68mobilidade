<template>
  <aside class="w-80 bg-slate-900/90 border-r border-slate-800/80 flex flex-col justify-between backdrop-blur-xl z-20 shrink-0">
    <div>
      <div class="p-6 border-b border-slate-800/60 flex items-center gap-3">
        <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-cyan-500 to-blue-600 flex items-center justify-center shadow-lg shadow-cyan-500/20 shrink-0">
          <Car class="w-5 h-5 text-white" />
        </div>
        <div class="min-w-0">
          <h1 class="font-extrabold text-lg tracking-tight bg-gradient-to-r from-white via-slate-100 to-slate-400 bg-clip-text text-transparent truncate">
            SM68 MOBILIDADE
          </h1>
          <p class="text-xs text-cyan-400 font-semibold tracking-wider uppercase truncate">Central Operacional</p>
        </div>
      </div>

      <nav class="p-4 space-y-1.5">
        <button 
          v-for="item in menuItems" 
          :key="item.id"
          @click="$emit('select-tab', item.id)"
          :class="[
            'w-full flex items-center gap-3 px-4 py-3 rounded-xl font-medium text-sm transition-all duration-200 text-left',
            activeTab === item.id 
              ? 'bg-gradient-to-r from-cyan-500/20 to-blue-500/10 text-cyan-400 border border-cyan-500/30 shadow-md shadow-cyan-950/50' 
              : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/50 border border-transparent'
          ]"
        >
          <component :is="item.icon" class="w-5 h-5 shrink-0" />
          <span class="whitespace-nowrap flex-1">{{ item.label }}</span>
          <span 
            v-if="item.badge" 
            class="shrink-0 whitespace-nowrap text-[11px] font-bold px-2 py-0.5 rounded-full bg-cyan-500/20 text-cyan-400 border border-cyan-500/30"
          >
            {{ item.badge }}
          </span>
        </button>
      </nav>
    </div>

    <div class="p-4 border-t border-slate-800/60 bg-slate-900/40">
      <div class="flex items-center gap-3 p-2.5 rounded-xl bg-slate-800/40 border border-slate-700/50">
        <div class="w-9 h-9 rounded-full bg-cyan-600/30 border border-cyan-500/40 flex items-center justify-center text-cyan-400 font-bold text-sm shrink-0">
          AD
        </div>
        <div class="flex-1 min-w-0">
          <p class="text-sm font-semibold truncate text-slate-200">Administrador</p>
          <p class="text-xs text-slate-400 truncate">admin@sm68mobilidade.com</p>
        </div>
        <span class="w-2.5 h-2.5 rounded-full bg-emerald-400 animate-pulse shrink-0"></span>
      </div>
    </div>
  </aside>
</template>

<script setup>
import { Car, Users, DollarSign, Activity, Settings, Tag, CreditCard } from 'lucide-vue-next';

defineProps({
  activeTab: { type: String, required: true },
});

defineEmits(['select-tab']);

const menuItems = [
  { id: 'dashboard', label: 'Dashboard Geral', icon: Activity },
  { id: 'rides', label: 'Despacho & Viagens', icon: Car, badge: 'Ao vivo' },
  { id: 'drivers', label: 'Gestão de Motoristas', icon: Users },
  { id: 'pricing', label: 'Tabela de Tarifas', icon: Settings },
  { id: 'coupons', label: 'Cupons & Promoções', icon: Tag },
  { id: 'financial', label: 'Financeiro & Repasses', icon: CreditCard },
];
</script>
