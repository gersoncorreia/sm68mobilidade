<template>
  <header class="h-20 px-8 border-b border-slate-800/60 flex items-center justify-between sticky top-0 bg-slate-950/80 backdrop-blur-xl z-10">
    <div>
      <h2 class="text-2xl font-bold tracking-tight text-white flex items-center gap-3">
        <span>{{ title }}</span>
        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
          PostgreSQL 18 Conectado
        </span>
      </h2>
      <p class="text-xs text-slate-400 mt-0.5">Rio Branco - AC • Plataforma White-Label de Mobilidade</p>
    </div>

    <div class="flex items-center gap-4">
      <div v-if="toastMessage" class="px-4 py-2 rounded-xl bg-cyan-500/10 text-cyan-400 border border-cyan-500/30 text-xs font-bold animate-pulse">
        {{ toastMessage }}
      </div>

      <button 
        @click="$emit('refresh')"
        :disabled="loading"
        class="flex items-center gap-2 px-4 py-2 rounded-xl bg-slate-800/80 hover:bg-slate-700/80 text-slate-200 text-sm font-medium border border-slate-700 transition"
      >
        <RefreshCw :class="['w-4 h-4 text-cyan-400', loading ? 'animate-spin' : '']" />
        <span>Atualizar</span>
      </button>

      <form method="POST" action="/admin/logout">
        <input type="hidden" name="_token" :value="csrfToken" />
        <button
          type="submit"
          title="Sair do painel administrativo"
          class="flex items-center gap-2 px-3.5 py-2 rounded-xl bg-slate-900/80 hover:bg-red-500/15 text-slate-400 hover:text-red-300 text-sm font-medium border border-slate-800 hover:border-red-500/30 transition cursor-pointer"
        >
          <LogOut class="w-4 h-4" />
          <span>Sair</span>
        </button>
      </form>
    </div>
  </header>
</template>

<script setup>
import { RefreshCw, LogOut } from 'lucide-vue-next';

const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

defineProps({
  title: { type: String, required: true },
  loading: { type: Boolean, default: false },
  toastMessage: { type: String, default: '' },
});

defineEmits(['refresh']);
</script>
