<template>
  <div class="space-y-6">
    <!-- Top Action Bar -->
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 bg-slate-900/60 p-5 rounded-2xl border border-slate-800">
      <div>
        <h3 class="text-lg font-black text-white flex items-center gap-2">
          <span>⚡ Gestão de Tipos de Viagem (Elétricos & Híbridos)</span>
        </h3>
        <p class="text-xs text-slate-400 mt-1">
          Crie, configure e precifique as categorias exibidas em tempo real no aplicativo dos passageiros.
        </p>
      </div>
      <button 
        @click="showCreateModal = true"
        class="px-4 py-2.5 rounded-xl bg-gradient-to-r from-emerald-500 to-cyan-500 text-slate-950 font-black text-xs hover:brightness-110 shadow-lg shadow-cyan-500/20 transition flex items-center gap-2"
      >
        <span>+ Nova Categoria de Viagem</span>
      </button>
    </div>

    <!-- Cards Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
      <div 
        v-for="rule in pricing" 
        :key="rule.id" 
        class="p-6 rounded-2xl bg-slate-900/80 border transition-all duration-200 shadow-xl flex flex-col justify-between"
        :class="rule.is_active ? 'border-slate-800 hover:border-cyan-500/50' : 'border-slate-800/40 opacity-60 bg-slate-950'"
      >
        <div class="space-y-4">
          <!-- Header do Card -->
          <div class="flex items-start justify-between border-b border-slate-800 pb-3">
            <div>
              <div class="flex items-center gap-2">
                <span class="text-lg">{{ getCategoryIcon(rule.icon_type) }}</span>
                <span class="font-extrabold text-base text-white">{{ rule.name || rule.category.toUpperCase() }}</span>
              </div>
              <div class="text-[11px] text-slate-400 font-mono mt-0.5">{{ rule.category }}</div>
            </div>
            
            <button
              @click="$emit('toggle', rule.id)"
              :class="rule.is_active ? 'bg-emerald-500/20 text-emerald-400 border-emerald-500/30' : 'bg-rose-500/20 text-rose-400 border-rose-500/30'"
              class="text-[10px] font-bold px-2 py-0.5 rounded-full border transition"
            >
              {{ rule.is_active ? 'Ativa' : 'Pausada' }}
            </button>
          </div>

          <!-- Badges de Propulsão e Mulher -->
          <div class="flex flex-wrap gap-1.5">
            <span 
              v-if="rule.requires_female_driver"
              class="px-2 py-0.5 rounded-md text-[10px] font-black bg-pink-500/20 text-pink-400 border border-pink-500/40 flex items-center gap-1"
            >
              👩‍🦰 Viagem Mulher
            </span>
            <span 
              v-if="rule.propulsion_type === 'electric'"
              class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-cyan-500/20 text-cyan-400 border border-cyan-500/30 flex items-center gap-1"
            >
              ⚡ 100% Elétrico
            </span>
            <span 
              v-else-if="rule.propulsion_type === 'hybrid'"
              class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-emerald-500/20 text-emerald-400 border border-emerald-500/30 flex items-center gap-1"
            >
              🌿 Híbrido
            </span>
            <span 
              v-else
              class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-slate-800 text-slate-300"
            >
              ⚡/🌿 Híbrido & Elétrico
            </span>
          </div>

          <!-- Inputs de Configuração -->
          <div class="space-y-3 pt-1">
            <div>
              <label class="text-[11px] font-semibold text-slate-400">Nome de Exibição:</label>
              <input 
                type="text" 
                v-model="rule.name" 
                class="w-full mt-1 px-3 py-1.5 rounded-xl bg-slate-950 border border-slate-800 text-xs font-bold text-white focus:outline-none focus:border-cyan-500"
              />
            </div>

            <div>
              <label class="text-[11px] font-semibold text-slate-400">Descrição / Subtítulo:</label>
              <input 
                type="text" 
                v-model="rule.description" 
                placeholder="Ex: Silencioso e zero emissão"
                class="w-full mt-1 px-3 py-1.5 rounded-xl bg-slate-950 border border-slate-800 text-xs text-slate-300 focus:outline-none focus:border-cyan-500"
              />
            </div>

            <div class="grid grid-cols-2 gap-2">
              <div>
                <label class="text-[11px] font-semibold text-slate-400">Base (R$):</label>
                <input 
                  type="number" 
                  step="0.5" 
                  v-model.number="rule.base_fare" 
                  class="w-full mt-1 px-3 py-1.5 rounded-xl bg-slate-950 border border-slate-800 text-xs font-bold text-white focus:outline-none focus:border-cyan-500"
                />
              </div>
              <div>
                <label class="text-[11px] font-semibold text-slate-400">Preço/Km (R$):</label>
                <input 
                  type="number" 
                  step="0.1" 
                  v-model.number="rule.per_km" 
                  class="w-full mt-1 px-3 py-1.5 rounded-xl bg-slate-950 border border-slate-800 text-xs font-bold text-white focus:outline-none focus:border-cyan-500"
                />
              </div>
            </div>

            <div class="grid grid-cols-2 gap-2">
              <div>
                <label class="text-[11px] font-semibold text-slate-400">Preço/Min (R$):</label>
                <input 
                  type="number" 
                  step="0.05" 
                  v-model.number="rule.per_minute" 
                  class="w-full mt-1 px-3 py-1.5 rounded-xl bg-slate-950 border border-slate-800 text-xs font-bold text-white focus:outline-none focus:border-cyan-500"
                />
              </div>
              <div>
                <label class="text-[11px] font-semibold text-amber-400">Tarifa Mín (R$):</label>
                <input 
                  type="number" 
                  step="0.5" 
                  v-model.number="rule.min_fare" 
                  class="w-full mt-1 px-3 py-1.5 rounded-xl bg-slate-950 border border-amber-500/40 text-xs font-black text-amber-400 focus:outline-none focus:border-amber-400"
                />
              </div>
            </div>

            <div class="grid grid-cols-2 gap-2">
              <div>
                <label class="text-[11px] font-semibold text-cyan-300">Franquia Km:</label>
                <input 
                  type="number" 
                  step="0.5" 
                  v-model.number="rule.min_distance_km" 
                  class="w-full mt-1 px-3 py-1.5 rounded-xl bg-slate-950 border border-cyan-500/40 text-xs font-black text-cyan-300 focus:outline-none focus:border-cyan-500"
                />
              </div>
              <div>
                <label class="text-[11px] font-semibold text-emerald-400">Comissão (%):</label>
                <input 
                  type="number" 
                  v-model.number="rule.platform_fee_percent" 
                  class="w-full mt-1 px-3 py-1.5 rounded-xl bg-slate-950 border border-emerald-500/40 text-xs font-black text-emerald-400 focus:outline-none focus:border-emerald-400"
                />
              </div>
            </div>

            <!-- Checkbox Preferência Mulher -->
            <div class="pt-1">
              <label class="flex items-center gap-2 cursor-pointer text-xs font-semibold text-slate-300">
                <input 
                  type="checkbox" 
                  v-model="rule.requires_female_driver"
                  class="w-4 h-4 rounded bg-slate-950 border-slate-700 text-pink-500 focus:ring-0 focus:ring-offset-0"
                />
                <span>Atendimento por Motorista Mulher</span>
              </label>
            </div>
          </div>
        </div>

        <button 
          @click="$emit('save', rule)"
          class="w-full mt-5 py-2.5 rounded-xl bg-cyan-500/20 hover:bg-cyan-500/30 text-cyan-400 border border-cyan-500/30 font-bold text-xs transition"
        >
          Salvar Alterações
        </button>
      </div>
    </div>

    <!-- Modal Nova Categoria -->
    <div 
      v-if="showCreateModal" 
      class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm"
    >
      <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 max-w-lg w-full space-y-4 shadow-2xl">
        <div class="flex items-center justify-between border-b border-slate-800 pb-3">
          <h4 class="text-base font-black text-white flex items-center gap-2">
            <span>⚡ Nova Categoria de Viagem</span>
          </h4>
          <button @click="showCreateModal = false" class="text-slate-400 hover:text-white text-lg">✕</button>
        </div>

        <form @submit.prevent="submitCreate" class="space-y-3">
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="text-xs font-semibold text-slate-400">Nome:</label>
              <input 
                v-model="newCategory.name" 
                required 
                placeholder="Ex: Eco Mulher Plus" 
                class="w-full mt-1 px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-xs font-bold text-white focus:outline-none focus:border-cyan-500"
              />
            </div>
            <div>
              <label class="text-xs font-semibold text-slate-400">Identificador (slug):</label>
              <input 
                v-model="newCategory.category" 
                placeholder="eco_mulher_plus" 
                class="w-full mt-1 px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-xs text-slate-300 font-mono focus:outline-none focus:border-cyan-500"
              />
            </div>
          </div>

          <div>
            <label class="text-xs font-semibold text-slate-400">Descrição:</label>
            <input 
              v-model="newCategory.description" 
              placeholder="Ex: Viagem exclusiva conduzida por motoristas mulheres" 
              class="w-full mt-1 px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-xs text-white focus:outline-none focus:border-cyan-500"
            />
          </div>

          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="text-xs font-semibold text-slate-400">Tipo de Propulsão:</label>
              <select 
                v-model="newCategory.propulsion_type"
                class="w-full mt-1 px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-xs text-white focus:outline-none focus:border-cyan-500"
              >
                <option value="electric">100% Elétrico</option>
                <option value="hybrid">Híbrido</option>
                <option value="both">Híbrido & Elétrico</option>
              </select>
            </div>
            <div>
              <label class="text-xs font-semibold text-slate-400">Ícone:</label>
              <select 
                v-model="newCategory.icon_type"
                class="w-full mt-1 px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-xs text-white focus:outline-none focus:border-cyan-500"
              >
                <option value="electric">⚡ Elétrico</option>
                <option value="hybrid">🌿 Híbrido</option>
                <option value="woman">👩‍🦰 Mulher</option>
                <option value="premium">⭐ Premium / Black</option>
              </select>
            </div>
          </div>

          <div class="p-3 rounded-xl bg-pink-500/10 border border-pink-500/30">
            <label class="flex items-center gap-2 cursor-pointer text-xs font-bold text-pink-300">
              <input 
                type="checkbox" 
                v-model="newCategory.requires_female_driver"
                class="w-4 h-4 rounded bg-slate-950 border-pink-500/50 text-pink-500"
              />
              <span>Exclusiva para atendimento por motoristas mulheres</span>
            </label>
          </div>

          <div class="grid grid-cols-3 gap-2">
            <div>
              <label class="text-[11px] font-semibold text-slate-400">Base (R$):</label>
              <input 
                type="number" 
                step="0.5" 
                v-model.number="newCategory.base_fare" 
                class="w-full mt-1 px-3 py-1.5 rounded-xl bg-slate-950 border border-slate-800 text-xs font-bold text-white"
              />
            </div>
            <div>
              <label class="text-[11px] font-semibold text-slate-400">Preço/Km (R$):</label>
              <input 
                type="number" 
                step="0.1" 
                v-model.number="newCategory.per_km" 
                class="w-full mt-1 px-3 py-1.5 rounded-xl bg-slate-950 border border-slate-800 text-xs font-bold text-white"
              />
            </div>
            <div>
              <label class="text-[11px] font-semibold text-slate-400">Preço/Min (R$):</label>
              <input 
                type="number" 
                step="0.05" 
                v-model.number="newCategory.per_minute" 
                class="w-full mt-1 px-3 py-1.5 rounded-xl bg-slate-950 border border-slate-800 text-xs font-bold text-white"
              />
            </div>
          </div>

          <div class="grid grid-cols-3 gap-2">
            <div>
              <label class="text-[11px] font-semibold text-amber-400">Tarifa Mín (R$):</label>
              <input 
                type="number" 
                step="0.5" 
                v-model.number="newCategory.min_fare" 
                class="w-full mt-1 px-3 py-1.5 rounded-xl bg-slate-950 border border-amber-500/40 text-xs font-black text-amber-400"
              />
            </div>
            <div>
              <label class="text-[11px] font-semibold text-cyan-300">Franquia Km:</label>
              <input 
                type="number" 
                step="0.5" 
                v-model.number="newCategory.min_distance_km" 
                class="w-full mt-1 px-3 py-1.5 rounded-xl bg-slate-950 border border-cyan-500/40 text-xs font-black text-cyan-300"
              />
            </div>
            <div>
              <label class="text-[11px] font-semibold text-emerald-400">Comissão (%):</label>
              <input 
                type="number" 
                v-model.number="newCategory.platform_fee_percent" 
                class="w-full mt-1 px-3 py-1.5 rounded-xl bg-slate-950 border border-emerald-500/40 text-xs font-black text-emerald-400"
              />
            </div>
          </div>

          <div class="flex justify-end gap-2 pt-3">
            <button 
              type="button" 
              @click="showCreateModal = false"
              class="px-4 py-2 rounded-xl bg-slate-800 text-slate-300 text-xs font-bold hover:bg-slate-700"
            >
              Cancelar
            </button>
            <button 
              type="submit"
              class="px-5 py-2 rounded-xl bg-cyan-500 hover:bg-cyan-400 text-slate-950 text-xs font-black"
            >
              Criar Categoria
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive } from 'vue';

defineProps({
  pricing: { type: Array, default: () => [] },
});

const emit = defineEmits(['save', 'toggle', 'create']);

const showCreateModal = ref(false);

const newCategory = reactive({
  name: '',
  category: '',
  description: '',
  icon_type: 'electric',
  propulsion_type: 'electric',
  requires_female_driver: false,
  base_fare: 5.0,
  per_km: 2.2,
  per_minute: 0.3,
  min_fare: 10.0,
  min_distance_km: 3.0,
  platform_fee_percent: 15.0,
});

const submitCreate = () => {
  emit('create', { ...newCategory });
  showCreateModal.value = false;
  newCategory.name = '';
  newCategory.category = '';
  newCategory.description = '';
};

const getCategoryIcon = (iconType) => {
  switch (iconType) {
    case 'electric': return '⚡';
    case 'hybrid': return '🌿';
    case 'woman': return '👩‍🦰';
    case 'premium': return '⭐';
    default: return '🚗';
  }
};
</script>
