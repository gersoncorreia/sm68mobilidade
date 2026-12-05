<script setup>
import { ref, computed, onMounted } from 'vue';
import axios from 'axios';
import { 
    Navigation, ShieldCheck, Zap, Heart, Car, Smartphone, 
    ArrowRight, CheckCircle2, ChevronRight, Star, Clock, 
    TrendingUp, MapPin, DollarSign, Users, Award, PlayCircle,
    Check, Sparkles, AlertCircle
} from 'lucide-vue-next';

// Formulário de pré-cadastro de motorista na Landing Page
const driverLeadForm = ref({
    name: '',
    phone: '',
    gender: 'male',
    vehicle_model: '',
    propulsion_type: 'electric',
});
const isSubmittingLead = ref(false);
const leadFeedback = ref({ type: '', message: '' });

const submitDriverLead = async () => {
    isSubmittingLead.value = true;
    leadFeedback.value = { type: '', message: '' };
    try {
        const response = await axios.post('/api/landing/driver-register', driverLeadForm.value);
        leadFeedback.value = {
            type: 'success',
            message: response.data?.message || 'Pré-cadastro recebido com sucesso! Nossa equipe entrará em contato.',
        };
        driverLeadForm.value = {
            name: '',
            phone: '',
            gender: 'male',
            vehicle_model: '',
            propulsion_type: 'electric',
        };
    } catch (error) {
        leadFeedback.value = {
            type: 'error',
            message: error.response?.data?.message || 'Não foi possível enviar agora. Verifique os campos e tente novamente.',
        };
    } finally {
        isSubmittingLead.value = false;
    }
};

// Modo da aba ativa no Hero (Passageiro vs Motorista)
const activeTab = ref('rider'); // 'rider' | 'driver'

// Dados da calculadora de corrida
const origin = ref('Av. Ceará, 1500 - Centro, Rio Branco - AC');
const destination = ref('Via Verde Shopping - Rio Branco - AC');
const selectedCategory = ref('eco_eletrico');
const isCalculating = ref(false);

const categories = ref([
    {
        id: 'eco_eletrico',
        name: 'Eco Elétrico',
        badge: '100% BEV',
        desc: 'Carro 100% elétrico, zero emissão de carbono, ar gelado e silêncio absoluto.',
        price: '14,80',
        eta: '3 min',
        accentColor: 'border-emerald-500/50 hover:border-emerald-400 bg-emerald-500/10 text-emerald-400 shadow-emerald-500/10',
        iconColor: 'text-emerald-400'
    },
    {
        id: '68_elas',
        name: '68 Elas',
        badge: 'De Mulher para Mulher',
        desc: 'Corrida solicitada por passageiras e atendida exclusivamente por motoristas mulheres.',
        price: '14,10',
        eta: '4 min',
        accentColor: 'border-pink-500/50 hover:border-pink-400 bg-pink-500/10 text-pink-400 shadow-pink-500/10',
        iconColor: 'text-pink-400'
    },
    {
        id: 'eco_hibrido',
        name: 'Eco Híbrido',
        badge: 'Híbrido Inteligente',
        desc: 'Viagens acessíveis com baixíssima emissão de CO2 em veículos híbridos modernos.',
        price: '12,90',
        eta: '5 min',
        accentColor: 'border-amber-500/50 hover:border-amber-400 bg-amber-500/10 text-amber-400 shadow-amber-500/10',
        iconColor: 'text-amber-400'
    },
    {
        id: 'eco_black',
        name: 'Eco Black',
        badge: 'Executivo VIP',
        desc: 'Sedans e SUVs elétricos premium com os motoristas mais bem avaliados do Acre.',
        price: '21,50',
        eta: '6 min',
        accentColor: 'border-slate-400/50 hover:border-slate-300 bg-slate-800/40 text-slate-200 shadow-slate-400/10',
        iconColor: 'text-slate-200'
    }
]);

// Calculadora do motorista
const driverHoursPerDay = ref(8);
const driverDaysPerWeek = ref(5);
const estimatedWeeklyEarnings = computed(() => {
    return (driverHoursPerDay.value * driverDaysPerWeek.value * 38).toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
});
const estimatedMonthlyEarnings = computed(() => {
    return (driverHoursPerDay.value * driverDaysPerWeek.value * 38 * 4.2).toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
});

const recalculateSimulation = () => {
    if (!origin.value || !destination.value) return;
    isCalculating.value = true;
    setTimeout(() => {
        const factor = (origin.value.length + destination.value.length) % 5;
        categories.value[0].price = (13.50 + factor * 1.2).toFixed(2).replace('.', ',');
        categories.value[1].price = (12.90 + factor * 1.1).toFixed(2).replace('.', ',');
        categories.value[2].price = (11.80 + factor * 1.0).toFixed(2).replace('.', ',');
        categories.value[3].price = (19.90 + factor * 1.6).toFixed(2).replace('.', ',');
        isCalculating.value = false;
    }, 350);
};

// Detecção de scroll e Intersection Observer para animações de entrada
const isScrolled = ref(false);

onMounted(() => {
    window.addEventListener('scroll', () => {
        isScrolled.value = window.scrollY > 40;
    });

    // Intersection Observer para disparar .revealed quando os elementos entram na viewport
    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                entry.target.classList.add('revealed');
            }
        });
    }, {
        threshold: 0.12,
        rootMargin: '0px 0px -40px 0px'
    });

    // Registra todos os elementos que possuem classes de animação reveal
    const revealElements = document.querySelectorAll('.reveal-left, .reveal-right, .reveal-up, .reveal-scale');
    revealElements.forEach((el) => observer.observe(el));
});
</script>

<template>
    <div class="min-h-screen bg-slate-950 text-slate-100 flex flex-col font-sans selection:bg-emerald-500 selection:text-slate-950 overflow-x-hidden">
        
        <!-- HEADER FLUTUANTE -->
        <header 
            :class="isScrolled ? 'bg-slate-950/90 backdrop-blur-2xl shadow-xl shadow-black/50 border-b border-slate-800/80 py-3' : 'bg-slate-950/40 backdrop-blur-md border-b border-transparent py-5'"
            class="fixed top-0 left-0 right-0 z-50 transition-all duration-300">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex items-center justify-between">
                
                <!-- LOGO E IDENTIDADE -->
                <a href="#inicio" class="flex items-center gap-3 group">
                    <div class="relative">
                        <div class="absolute -inset-1 bg-emerald-500/20 rounded-full blur-md opacity-0 group-hover:opacity-100 transition-opacity duration-300"></div>
                        <img 
                            src="/images/landing/logo-cliente.png" 
                            alt="SM68 Mobilidade" 
                            class="w-12 h-12 object-contain drop-shadow-[0_0_15px_rgba(16,185,129,0.3)] transition-transform duration-300 group-hover:scale-105" 
                        />
                    </div>
                    <div>
                        <span class="text-xl font-bold tracking-tight text-white flex items-center gap-1.5 font-heading">
                            SM68 <span class="text-emerald-400 font-extrabold transition-colors group-hover:text-emerald-300">MOBILIDADE</span>
                        </span>
                        <span class="text-[10px] tracking-widest uppercase font-semibold text-amber-400/90 block -mt-1">
                            Acre • Frota Sustentável
                        </span>
                    </div>
                </a>

                <!-- LINKS DE NAVEGAÇÃO DESKTOP -->
                <nav class="hidden md:flex items-center gap-8 text-sm font-medium text-slate-300">
                    <a href="#como-funciona" class="hover:text-emerald-400 transition-colors relative py-1 after:content-[''] after:absolute after:bottom-0 after:left-0 after:w-0 after:h-0.5 after:bg-emerald-400 hover:after:w-full after:transition-all">Como Funciona</a>
                    <a href="#frota-eletrica" class="hover:text-emerald-400 transition-colors flex items-center gap-1 relative py-1 after:content-[''] after:absolute after:bottom-0 after:left-0 after:w-0 after:h-0.5 after:bg-emerald-400 hover:after:w-full after:transition-all">
                        Frota Sustentável <span class="bg-emerald-500/20 text-emerald-300 text-[10px] px-2 py-0.5 rounded-full font-bold">EV/HEV</span>
                    </a>
                    <a href="#68-elas" class="hover:text-pink-400 transition-colors flex items-center gap-1 relative py-1 after:content-[''] after:absolute after:bottom-0 after:left-0 after:w-0 after:h-0.5 after:bg-pink-400 hover:after:w-full after:transition-all">
                        68 Elas 👩‍🦰
                    </a>
                    <a href="#motorista-parceiro" class="hover:text-amber-400 transition-colors relative py-1 after:content-[''] after:absolute after:bottom-0 after:left-0 after:w-0 after:h-0.5 after:bg-amber-400 hover:after:w-full after:transition-all">Dirija Conosco</a>
                    <a href="/admin" target="_blank" class="text-slate-400 hover:text-white transition-colors text-xs flex items-center gap-1 bg-slate-900/60 px-3 py-1.5 rounded-lg border border-slate-800">
                        Painel Admin
                    </a>
                </nav>

                <!-- BOTÕES DE AÇÃO -->
                <div class="flex items-center gap-3">
                    <a href="#motorista-parceiro" class="hidden sm:inline-flex items-center justify-center px-4 py-2 text-xs font-semibold rounded-xl text-slate-200 bg-slate-900 border border-slate-700/80 hover:bg-slate-800 hover:border-amber-400/50 hover:text-amber-300 transition-all duration-300">
                        Seja Motorista
                    </a>
                    <a href="#baixar-app" class="shimmer-btn inline-flex items-center gap-2 px-5 py-2.5 text-xs font-bold rounded-xl text-slate-950 bg-gradient-to-r from-emerald-400 to-amber-300 hover:from-emerald-300 hover:to-amber-200 transition-all shadow-lg shadow-emerald-500/25 active:scale-95 hover:shadow-emerald-500/40">
                        <Smartphone class="w-4 h-4 text-slate-950" />
                        Baixar App
                    </a>
                </div>
            </div>
        </header>

        <!-- MAIN CONTENT -->
        <main class="flex-grow pt-24 sm:pt-28">
            
            <!-- HERO SECTION: TEXTOS VINDO DA ESQUERDA PARA A DIREITA & WIDGET DA DIREITA -->
            <section id="inicio" class="relative min-h-[90vh] flex items-center justify-center overflow-hidden py-12 lg:py-20">
                
                <!-- ORBS LUMINOSOS -->
                <div class="absolute -top-24 left-1/2 -translate-x-1/2 w-[700px] h-[350px] bg-emerald-500/20 rounded-full blur-[120px] animate-pulse-glow pointer-events-none"></div>
                <div class="absolute top-1/3 -left-32 w-80 h-80 bg-emerald-600/15 rounded-full blur-3xl animate-float-slow pointer-events-none"></div>
                <div class="absolute bottom-10 -right-32 w-96 h-96 bg-amber-500/15 rounded-full blur-3xl animate-float-reverse pointer-events-none"></div>
                <div class="absolute inset-0 opacity-[0.035] bg-[linear-gradient(to_right,#ffffff_1px,transparent_1px),linear-gradient(to_bottom,#ffffff_1px,transparent_1px)] bg-[size:48px_48px] pointer-events-none"></div>

                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10 w-full">
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 lg:gap-8 items-center">
                        
                        <!-- LADO ESQUERDO: ANIMAÇÃO VINDO DA ESQUERDA P/ DIREITA (REVEAL-LEFT) -->
                        <div class="lg:col-span-7 space-y-6 text-center lg:text-left">
                            
                            <!-- BADGE EM DESTAQUE -->
                            <div class="reveal-left inline-flex items-center gap-2.5 px-4 py-2 rounded-full bg-slate-900/90 border border-emerald-500/30 text-emerald-400 text-xs font-semibold backdrop-blur-md shadow-lg shadow-emerald-500/5 hover:border-emerald-400/60 transition-all cursor-default">
                                <span class="relative flex h-2 w-2">
                                  <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                                  <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                                </span>
                                Mobilidade 100% Sustentável no Acre
                                <span class="text-slate-500">•</span>
                                <span class="text-amber-400 font-bold">Rio Branco</span>
                            </div>

                            <!-- HEADLINE PRINCIPAL (VINDO DA ESQUERDA COM DELAY-100) -->
                            <h1 class="reveal-left delay-100 text-4xl sm:text-5xl lg:text-6xl font-extrabold tracking-tight text-white leading-[1.12] font-heading">
                                Sua viagem com <br class="hidden sm:inline" />
                                <span class="bg-gradient-to-r from-emerald-400 via-amber-300 to-emerald-200 bg-clip-text text-transparent">
                                    mais conforto, economia
                                </span> <br />
                                e total segurança.
                            </h1>

                            <!-- SUB-HEADLINE (VINDO DA ESQUERDA COM DELAY-200) -->
                            <p class="reveal-left delay-200 text-base sm:text-lg text-slate-300 max-w-2xl mx-auto lg:mx-0 font-normal leading-relaxed">
                                A segurança e a comodidade que a nossa gente merece. Viaje na primeira frota exclusiva de carros elétricos e híbridos da região ou conte com o pioneiro <strong class="text-pink-400 font-bold">68 Elas</strong> para mulheres.
                            </p>

                            <!-- SELETOR DE PÚBLICO (VINDO DA ESQUERDA COM DELAY-300) -->
                            <div class="reveal-left delay-300 flex items-center justify-center lg:justify-start gap-3 pt-2">
                                <button 
                                    @click="activeTab = 'rider'" 
                                    :class="activeTab === 'rider' ? 'bg-emerald-500 text-slate-950 shadow-xl shadow-emerald-500/30 font-bold scale-105' : 'bg-slate-900/80 text-slate-400 hover:text-white border border-slate-800 hover:border-slate-700'"
                                    class="px-6 py-3 rounded-xl text-xs sm:text-sm transition-all duration-300 flex items-center gap-2 cursor-pointer active:scale-95">
                                    <Car class="w-4 h-4" />
                                    Quero Viajar
                                </button>
                                <button 
                                    @click="activeTab = 'driver'" 
                                    :class="activeTab === 'driver' ? 'bg-amber-400 text-slate-950 shadow-xl shadow-amber-400/30 font-bold scale-105' : 'bg-slate-900/80 text-slate-400 hover:text-white border border-slate-800 hover:border-slate-700'"
                                    class="px-6 py-3 rounded-xl text-xs sm:text-sm transition-all duration-300 flex items-center gap-2 cursor-pointer active:scale-95">
                                    <TrendingUp class="w-4 h-4" />
                                    Quero Dirigir
                                </button>
                            </div>

                            <!-- BENEFÍCIOS RÁPIDOS EM DESTAQUE (VINDO DA ESQUERDA COM DELAY-400) -->
                            <div class="reveal-left delay-400 pt-4 grid grid-cols-3 gap-3 max-w-lg mx-auto lg:mx-0 border-t border-slate-800/80">
                                <div class="text-left group cursor-default">
                                    <div class="text-xl sm:text-2xl font-black text-emerald-400 font-heading group-hover:translate-x-1 transition-transform">0%</div>
                                    <div class="text-[11px] text-slate-400 font-medium">Emissão de Carbono (Frota EV)</div>
                                </div>
                                <div class="text-left border-l border-slate-800/80 pl-3 group cursor-default">
                                    <div class="text-xl sm:text-2xl font-black text-amber-400 font-heading group-hover:translate-x-1 transition-transform">24/7</div>
                                    <div class="text-[11px] text-slate-400 font-medium">Suporte e Despacho Local</div>
                                </div>
                                <div class="text-left border-l border-slate-800/80 pl-3 group cursor-default">
                                    <div class="text-xl sm:text-2xl font-black text-pink-400 font-heading group-hover:translate-x-1 transition-transform">100%</div>
                                    <div class="text-[11px] text-slate-400 font-medium">Mulher para Mulher (68 Elas)</div>
                                </div>
                            </div>
                        </div>

                        <!-- LADO DIREITO: ANIMAÇÃO VINDO DA DIREITA P/ ESQUERDA (REVEAL-RIGHT) -->
                        <div class="lg:col-span-5 relative reveal-right delay-200">
                            
                            <!-- LOGO FLUTUANTE 3D -->
                            <div class="absolute -top-14 -right-4 hidden sm:block z-20 pointer-events-none">
                                <img 
                                    :src="activeTab === 'rider' ? '/images/landing/logo-cliente.png' : '/images/landing/logo-motorista.png'" 
                                    alt="Logo SM68" 
                                    class="w-24 h-24 object-contain filter drop-shadow-[0_15px_30px_rgba(0,0,0,0.9)] animate-float-slow transition-all duration-500" 
                                />
                            </div>

                            <!-- TRANSIÇÃO DINÂMICA ENTRE O CARD PASSAGEIRO E CARD MOTORISTA -->
                            <Transition name="slide-fade" mode="out-in">
                                
                                <!-- CARD PASSAGEIRO: SIMULADOR DE CORRIDA -->
                                <div v-if="activeTab === 'rider'" key="rider-card" class="bg-slate-900/90 border border-slate-800/90 backdrop-blur-2xl p-6 sm:p-7 rounded-3xl shadow-2xl shadow-black/80 space-y-5 relative overflow-hidden transition-all duration-300 hover:border-emerald-500/40 hover:shadow-emerald-500/10">
                                    
                                    <div class="flex items-center justify-between border-b border-slate-800/80 pb-4">
                                        <div>
                                            <h3 class="font-bold text-white text-base sm:text-lg flex items-center gap-2 font-heading">
                                                <Navigation class="w-5 h-5 text-emerald-400 animate-pulse" />
                                                Simule sua Viagem Agora
                                            </h3>
                                            <p class="text-xs text-slate-400">Tarifas transparentes sem sustos no desembarque</p>
                                        </div>
                                        <span class="text-[11px] font-bold text-emerald-400 bg-emerald-500/10 px-2.5 py-1 rounded-full border border-emerald-500/20">
                                            Rio Branco
                                        </span>
                                    </div>

                                    <!-- CAMPOS DE ORIGEM E DESTINO -->
                                    <div class="space-y-3 relative">
                                        <div class="absolute left-4 top-7 bottom-7 w-0.5 bg-slate-700/60 dashed pointer-events-none"></div>

                                        <div>
                                            <label class="text-[11px] font-semibold text-slate-400 mb-1 block">Ponto de Embarque</label>
                                            <div class="relative">
                                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                                    <div class="w-2.5 h-2.5 rounded-full bg-emerald-400 ring-4 ring-emerald-500/20"></div>
                                                </div>
                                                <input 
                                                    v-model="origin" 
                                                    @input="recalculateSimulation"
                                                    type="text" 
                                                    placeholder="De onde você está saindo?" 
                                                    class="w-full pl-9 pr-4 py-2.5 bg-slate-950/80 border border-slate-800 rounded-xl text-xs sm:text-sm text-slate-100 placeholder-slate-500 focus:outline-none focus:border-emerald-500 transition-all focus:ring-2 focus:ring-emerald-500/20" 
                                                />
                                            </div>
                                        </div>

                                        <div>
                                            <label class="text-[11px] font-semibold text-slate-400 mb-1 block">Destino Final</label>
                                            <div class="relative">
                                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                                    <div class="w-2.5 h-2.5 rounded-full bg-amber-400 ring-4 ring-amber-500/20"></div>
                                                </div>
                                                <input 
                                                    v-model="destination" 
                                                    @input="recalculateSimulation"
                                                    type="text" 
                                                    placeholder="Para onde você vai?" 
                                                    class="w-full pl-9 pr-4 py-2.5 bg-slate-950/80 border border-slate-800 rounded-xl text-xs sm:text-sm text-slate-100 placeholder-slate-500 focus:outline-none focus:border-amber-400 transition-all focus:ring-2 focus:ring-amber-500/20" 
                                                />
                                            </div>
                                        </div>
                                    </div>

                                    <!-- SELEÇÃO DE CATEGORIAS -->
                                    <div class="space-y-2 pt-1">
                                        <div class="text-[11px] font-semibold text-slate-400 flex items-center justify-between">
                                            <span>Escolha sua Categoria</span>
                                            <span v-if="isCalculating" class="text-emerald-400 animate-pulse text-[10px] flex items-center gap-1">
                                                <Sparkles class="w-3 h-3" /> Calculando rota...
                                            </span>
                                        </div>

                                        <div class="grid grid-cols-2 gap-2">
                                            <div 
                                                v-for="cat in categories" 
                                                :key="cat.id"
                                                @click="selectedCategory = cat.id"
                                                :class="[
                                                    selectedCategory === cat.id ? 'border-2 scale-[1.02] ' + cat.accentColor : 'border border-slate-800/80 bg-slate-950/40 text-slate-300 hover:border-slate-700 hover:scale-[1.01]',
                                                    'p-3 rounded-2xl cursor-pointer transition-all duration-200 flex flex-col justify-between group'
                                                ]">
                                                <div class="flex items-center justify-between mb-1">
                                                    <span class="text-xs font-bold">{{ cat.name }}</span>
                                                    <span class="text-[9px] font-semibold px-1.5 py-0.5 rounded-md bg-slate-800/80 text-slate-300">{{ cat.eta }}</span>
                                                </div>
                                                <div class="text-[10px] text-slate-400 line-clamp-1 mb-2">{{ cat.badge }}</div>
                                                <div class="text-sm font-extrabold text-white transition-transform group-hover:scale-105">R$ {{ cat.price }}</div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- CTA SHIMMER -->
                                    <a href="#baixar-app" class="shimmer-btn w-full py-3.5 px-4 bg-gradient-to-r from-emerald-500 via-emerald-400 to-amber-400 hover:from-emerald-400 hover:to-amber-300 text-slate-950 font-extrabold rounded-2xl text-center text-sm shadow-xl shadow-emerald-500/25 transition-all flex items-center justify-center gap-2 group active:scale-95">
                                        <span>Solicitar no Aplicativo</span>
                                        <ArrowRight class="w-4 h-4 transition-transform group-hover:translate-x-1.5" />
                                    </a>
                                </div>

                                <!-- CARD MOTORISTA: CALCULADORA DE GANHOS -->
                                <div v-else key="driver-card" class="bg-slate-900/90 border border-slate-800/90 backdrop-blur-2xl p-6 sm:p-7 rounded-3xl shadow-2xl shadow-black/80 space-y-6 relative overflow-hidden transition-all duration-300 hover:border-amber-400/40 hover:shadow-amber-400/10">
                                    <div class="flex items-center justify-between border-b border-slate-800/80 pb-4">
                                        <div>
                                            <h3 class="font-bold text-white text-base sm:text-lg flex items-center gap-2 font-heading">
                                                <TrendingUp class="w-5 h-5 text-amber-400 animate-pulse" />
                                                Simulador de Rendimento
                                            </h3>
                                            <p class="text-xs text-slate-400">Dirija quando quiser, com a menor taxa do mercado</p>
                                        </div>
                                        <span class="text-[11px] font-bold text-amber-400 bg-amber-400/10 px-2.5 py-1 rounded-full border border-amber-400/20">
                                            Parceiro 68
                                        </span>
                                    </div>

                                    <div class="space-y-4">
                                        <div>
                                            <div class="flex justify-between text-xs font-semibold mb-2">
                                                <span class="text-slate-300">Horas ao volante por dia:</span>
                                                <span class="text-amber-400 font-bold text-sm">{{ driverHoursPerDay }} horas</span>
                                            </div>
                                            <input 
                                                v-model.number="driverHoursPerDay" 
                                                type="range" min="2" max="14" step="1" 
                                                class="w-full accent-amber-400 bg-slate-950 h-2 rounded-lg cursor-pointer transition-all"
                                            />
                                        </div>

                                        <div>
                                            <div class="flex justify-between text-xs font-semibold mb-2">
                                                <span class="text-slate-300">Dias trabalhados por semana:</span>
                                                <span class="text-amber-400 font-bold text-sm">{{ driverDaysPerWeek }} dias</span>
                                            </div>
                                            <input 
                                                v-model.number="driverDaysPerWeek" 
                                                type="range" min="1" max="7" step="1" 
                                                class="w-full accent-amber-400 bg-slate-950 h-2 rounded-lg cursor-pointer transition-all"
                                            />
                                        </div>
                                    </div>

                                    <!-- RESULTADO ESTIMADO COM TRANSIÇÃO -->
                                    <div class="bg-slate-950/80 border border-slate-800 p-4 rounded-2xl flex items-center justify-between shadow-inner">
                                        <div>
                                            <span class="text-[11px] uppercase tracking-wider text-slate-400 block font-semibold">Ganhos Mensais Estimados</span>
                                            <span class="text-2xl font-black text-amber-400 font-heading tracking-tight">{{ estimatedMonthlyEarnings }}</span>
                                        </div>
                                        <div class="text-right">
                                            <span class="text-[10px] text-slate-400 block">Média Semanal</span>
                                            <span class="text-sm font-bold text-slate-200">{{ estimatedWeeklyEarnings }}</span>
                                        </div>
                                    </div>

                                    <a href="#motorista-parceiro" class="shimmer-btn w-full py-3.5 px-4 bg-gradient-to-r from-amber-400 to-amber-300 hover:from-amber-300 hover:to-amber-200 text-slate-950 font-extrabold rounded-2xl text-center text-sm shadow-xl shadow-amber-400/25 transition-all flex items-center justify-center gap-2 group active:scale-95">
                                        <span>Cadastrar Meu Veículo</span>
                                        <ChevronRight class="w-4 h-4 transition-transform group-hover:translate-x-1.5" />
                                    </a>
                                </div>

                            </Transition>

                        </div>

                    </div>
                </div>
            </section>

            <!-- PILARES DE CONFIANÇA / BENTO GRID: ENTRADA VINDO DE BAIXO EM CASCATA -->
            <section id="como-funciona" class="py-24 bg-slate-950/60 border-y border-slate-900 relative">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    
                    <!-- CABEÇALHO DA SEÇÃO (VINDO DE BAIXO) -->
                    <div class="reveal-up text-center max-w-3xl mx-auto mb-16 space-y-3">
                        <span class="text-xs uppercase tracking-widest text-emerald-400 font-bold flex items-center justify-center gap-2">
                            <Sparkles class="w-3.5 h-3.5" /> Por que a SM68 é Diferente
                        </span>
                        <h2 class="text-3xl sm:text-4xl font-extrabold text-white tracking-tight font-heading">
                            Criado no Acre, feito para as necessidades da nossa gente.
                        </h2>
                        <p class="text-slate-400 text-sm sm:text-base">
                            Unimos sustentabilidade ambiental, respeito à comunidade e tecnologia móvel de ponta para oferecer uma experiência superior.
                        </p>
                    </div>

                    <!-- GRID COM 3 CARDS: ENTRADA EM CASCATA (DELAY-100, DELAY-200, DELAY-300) -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        
                        <!-- CARD 1: CARROS ELÉTRICOS (VINDO DA ESQUERDA) -->
                        <div class="reveal-left delay-100 bg-gradient-to-b from-slate-900/90 to-slate-950 border border-slate-800 hover:border-emerald-500/50 p-8 rounded-3xl transition-all duration-300 hover:shadow-2xl hover:shadow-emerald-500/20 hover:-translate-y-2 group flex flex-col justify-between">
                            <div>
                                <div class="w-14 h-14 rounded-2xl bg-emerald-500/10 border border-emerald-500/20 flex items-center justify-center text-emerald-400 mb-6 group-hover:scale-110 group-hover:bg-emerald-500/20 transition-all duration-300">
                                    <Zap class="w-7 h-7" />
                                </div>
                                <span class="text-xs font-bold text-emerald-400 uppercase tracking-wider mb-2 block">Sustentabilidade Real</span>
                                <h3 class="text-xl font-bold text-white mb-3 font-heading group-hover:text-emerald-300 transition-colors">Frota Elétrica & Híbrida</h3>
                                <p class="text-slate-400 text-xs sm:text-sm leading-relaxed mb-6">
                                    Viaje a bordo de veículos elétricos de última geração (como BYD Dolphin Mini) e híbridos silenciosos. Sem fumaça, com ar-condicionado sempre ligado e tarifa justa.
                                </p>
                            </div>
                            <div class="overflow-hidden rounded-xl border border-slate-800">
                                <img src="/images/landing/banner-carros-eletricos.jpeg" alt="Carros Elétricos SM68" class="w-full h-44 object-cover transition-transform duration-500 group-hover:scale-105" />
                            </div>
                        </div>

                        <!-- CARD 2: 68 ELAS (VINDO DE BAIXO NO MEIO) -->
                        <div class="reveal-up delay-200 bg-gradient-to-b from-slate-900/90 to-slate-950 border border-slate-800 hover:border-pink-500/50 p-8 rounded-3xl transition-all duration-300 hover:shadow-2xl hover:shadow-pink-500/20 hover:-translate-y-2 group flex flex-col justify-between">
                            <div>
                                <div class="w-14 h-14 rounded-2xl bg-pink-500/10 border border-pink-500/20 flex items-center justify-center text-pink-400 mb-6 group-hover:scale-110 group-hover:bg-pink-500/20 transition-all duration-300">
                                    <Heart class="w-7 h-7" />
                                </div>
                                <span class="text-xs font-bold text-pink-400 uppercase tracking-wider mb-2 block">Diferencial Pioneiro</span>
                                <h3 class="text-xl font-bold text-white mb-3 font-heading group-hover:text-pink-300 transition-colors">Viagens "68 Elas"</h3>
                                <p class="text-slate-400 text-xs sm:text-sm leading-relaxed mb-6">
                                    Segurança e tranquilidade de mulher para mulher. Um recurso nativo no app onde passageiras podem optar por serem atendidas apenas por motoristas do sexo feminino.
                                </p>
                            </div>
                            <div class="overflow-hidden rounded-xl border border-slate-800">
                                <img src="/images/landing/banner-68-elas.jpeg" alt="68 Elas SM68" class="w-full h-44 object-cover transition-transform duration-500 group-hover:scale-105" />
                            </div>
                        </div>

                        <!-- CARD 3: SEGURANÇA E SUPORTE (VINDO DA DIREITA) -->
                        <div class="reveal-right delay-300 bg-gradient-to-b from-slate-900/90 to-slate-950 border border-slate-800 hover:border-amber-500/50 p-8 rounded-3xl transition-all duration-300 hover:shadow-2xl hover:shadow-amber-500/20 hover:-translate-y-2 group flex flex-col justify-between">
                            <div>
                                <div class="w-14 h-14 rounded-2xl bg-amber-400/10 border border-amber-400/20 flex items-center justify-center text-amber-400 mb-6 group-hover:scale-110 group-hover:bg-amber-400/20 transition-all duration-300">
                                    <ShieldCheck class="w-7 h-7" />
                                </div>
                                <span class="text-xs font-bold text-amber-400 uppercase tracking-wider mb-2 block">Proteção em Tempo Real</span>
                                <h3 class="text-xl font-bold text-white mb-3 font-heading group-hover:text-amber-300 transition-colors">Segurança que Você Merece</h3>
                                <p class="text-slate-400 text-xs sm:text-sm leading-relaxed mb-6">
                                    Motoristas com checagem rigorosa de antecedentes criminais e vistorias veiculares. Compartilhamento de rota ao vivo com a família e botão de emergência no app.
                                </p>
                            </div>
                            <div class="overflow-hidden rounded-xl border border-slate-800">
                                <img src="/images/landing/banner-seguranca.jpeg" alt="Segurança SM68" class="w-full h-44 object-cover transition-transform duration-500 group-hover:scale-105" />
                            </div>
                        </div>

                    </div>

                </div>
            </section>

            <!-- SEÇÃO DESTAQUE 68 ELAS: TEXTO DA ESQUERDA P/ DIREITA & IMAGEM DA DIREITA P/ ESQUERDA -->
            <section id="68-elas" class="py-24 relative overflow-hidden bg-gradient-to-r from-slate-950 via-pink-950/20 to-slate-950 border-b border-slate-900">
                <div class="absolute -top-32 right-1/4 w-96 h-96 bg-pink-500/10 rounded-full blur-3xl animate-pulse-glow pointer-events-none"></div>

                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 items-center">
                        
                        <!-- LADO ESQUERDO: TEXTO VINDO DA ESQUERDA (REVEAL-LEFT) -->
                        <div class="lg:col-span-6 space-y-6 reveal-left">
                            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-pink-500/10 border border-pink-500/30 text-pink-400 text-xs font-semibold">
                                <Sparkles class="w-3.5 h-3.5" />
                                Programa Exclusivo para Passageiras e Motoristas
                            </div>
                            <h2 class="text-3xl sm:text-5xl font-black text-white tracking-tight leading-tight font-heading">
                                Mais liberdade, respeito e tranquilidade a qualquer hora.
                            </h2>
                            <p class="text-slate-300 text-sm sm:text-base leading-relaxed">
                                Sabemos da importância de se sentir 100% segura ao voltar da faculdade, do trabalho ou de um compromisso à noite. O modo <strong>68 Elas</strong> foi desenvolvido com todo carinho para criar uma rede acolhedora onde mulheres cuidam de mulheres no trânsito.
                            </p>

                            <div class="space-y-3 pt-2">
                                <div class="flex items-center gap-3">
                                    <div class="w-6 h-6 rounded-full bg-pink-500/20 text-pink-400 flex items-center justify-center shrink-0">
                                        <Check class="w-4 h-4" />
                                    </div>
                                    <span class="text-sm text-slate-300">Motoristas femininas rigorosamente verificadas e acolhedoras.</span>
                                </div>
                                <div class="flex items-center gap-3">
                                    <div class="w-6 h-6 rounded-full bg-pink-500/20 text-pink-400 flex items-center justify-center shrink-0">
                                        <Check class="w-4 h-4" />
                                    </div>
                                    <span class="text-sm text-slate-300">Opção de selecionar motorista mulher diretamente na chamada.</span>
                                </div>
                                <div class="flex items-center gap-3">
                                    <div class="w-6 h-6 rounded-full bg-pink-500/20 text-pink-400 flex items-center justify-center shrink-0">
                                        <Check class="w-4 h-4" />
                                    </div>
                                    <span class="text-sm text-slate-300">Compartilhamento de trajeto em tempo real via WhatsApp ou app.</span>
                                </div>
                            </div>

                            <div class="pt-4 flex flex-wrap gap-4">
                                <a href="#baixar-app" class="shimmer-btn px-6 py-3.5 rounded-2xl bg-pink-600 hover:bg-pink-500 text-white font-bold text-sm shadow-xl shadow-pink-600/30 transition-all flex items-center gap-2 active:scale-95">
                                    <span>Experimentar o 68 Elas</span>
                                    <ArrowRight class="w-4 h-4" />
                                </a>
                                <a href="#motorista-parceiro" class="px-6 py-3.5 rounded-2xl bg-slate-900 border border-pink-500/40 text-pink-300 hover:bg-pink-950/40 font-semibold text-sm transition-all hover:border-pink-400">
                                    Sou Mulher e Quero Dirigir
                                </a>
                            </div>
                        </div>

                        <!-- LADO DIREITO: IMAGEM VINDO DA DIREITA (REVEAL-RIGHT) -->
                        <div class="lg:col-span-6 flex justify-center reveal-right delay-200">
                            <div class="relative group">
                                <div class="absolute -inset-4 bg-gradient-to-r from-pink-500/30 to-purple-600/30 rounded-3xl blur-2xl opacity-50 group-hover:opacity-75 transition-opacity duration-500"></div>
                                <div class="relative rounded-3xl overflow-hidden border border-pink-500/40 shadow-2xl max-w-md">
                                    <img src="/images/landing/banner-68-elas.jpeg" alt="68 Elas Mobilidade Urbana" class="w-full h-auto object-cover transition-transform duration-700 group-hover:scale-105" />
                                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950 via-transparent to-transparent"></div>
                                    <div class="absolute bottom-6 left-6 right-6">
                                        <span class="bg-pink-500 text-slate-950 font-black text-xs px-3 py-1 rounded-md mb-2 inline-block">68 ELAS ACRE</span>
                                        <p class="text-white text-sm font-bold">Segurança e tranquilidade de mulher para mulher.</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
            </section>

            <!-- SEÇÃO SEJA MOTORISTA PARCEIRO: ESQUERDA VINDO P/ DIREITA & FORMULÁRIO VINDO DA DIREITA -->
            <section id="motorista-parceiro" class="py-24 bg-slate-900/40 border-b border-slate-900 relative">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 items-center">
                        
                        <!-- LADO ESQUERDO (REVEAL-LEFT) -->
                        <div class="lg:col-span-6 flex flex-col items-center lg:items-start text-center lg:text-left space-y-6 reveal-left">
                            <div class="flex items-center gap-4">
                                <img src="/images/landing/logo-motorista.png" alt="SM68 Motorista Parceiro" class="w-20 h-20 sm:w-24 sm:h-24 object-contain filter drop-shadow-[0_0_25px_rgba(234,179,8,0.3)] animate-float-slow" />
                                <div>
                                    <span class="text-xs font-bold uppercase tracking-wider text-amber-400 block">Parceiro Oficial</span>
                                    <h3 class="text-2xl font-bold text-white font-heading">SM68 Motorista</h3>
                                    <span class="text-xs text-slate-400">A melhor comissão da Região Norte</span>
                                </div>
                            </div>

                            <h2 class="text-3xl sm:text-4xl font-extrabold text-white tracking-tight leading-tight font-heading">
                                Valorize seu trabalho ao volante. Receba na hora via PIX.
                            </h2>

                            <p class="text-slate-300 text-sm leading-relaxed">
                                Cansado de taxas abusivas cobradas por aplicativos multinacionais? Na SM68, você trabalha com suporte humanizado em Rio Branco, repasse diário via PIX e bônus de incentivo para veículos 100% elétricos e híbridos.
                            </p>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 w-full pt-2">
                                <div class="bg-slate-950/80 border border-slate-800 p-4 rounded-2xl hover:border-amber-400/40 hover:-translate-y-1 transition-all">
                                    <div class="flex items-center gap-2 text-amber-400 font-bold text-sm mb-1">
                                        <DollarSign class="w-4 h-4" />
                                        Comissão Justa
                                    </div>
                                    <p class="text-xs text-slate-400">Fique com a maior fatia de cada viagem realizada.</p>
                                </div>

                                <div class="bg-slate-950/80 border border-slate-800 p-4 rounded-2xl hover:border-emerald-500/40 hover:-translate-y-1 transition-all">
                                    <div class="flex items-center gap-2 text-emerald-400 font-bold text-sm mb-1">
                                        <Zap class="w-4 h-4" />
                                        Bônus Carros Elétricos
                                    </div>
                                    <p class="text-xs text-slate-400">Incentivos financeiros adicionais para frotas EV/HEV.</p>
                                </div>

                                <div class="bg-slate-950/80 border border-slate-800 p-4 rounded-2xl hover:border-blue-400/40 hover:-translate-y-1 transition-all">
                                    <div class="flex items-center gap-2 text-blue-400 font-bold text-sm mb-1">
                                        <Clock class="w-4 h-4" />
                                        Liberdade de Horários
                                    </div>
                                    <p class="text-xs text-slate-400">Você é seu próprio patrão. Dirija no seu ritmo.</p>
                                </div>

                                <div class="bg-slate-950/80 border border-slate-800 p-4 rounded-2xl hover:border-pink-400/40 hover:-translate-y-1 transition-all">
                                    <div class="flex items-center gap-2 text-pink-400 font-bold text-sm mb-1">
                                        <Heart class="w-4 h-4" />
                                        Rede de Mulheres
                                    </div>
                                    <p class="text-xs text-slate-400">Demanda contínua para condutoras no 68 Elas.</p>
                                </div>
                            </div>
                        </div>

                        <!-- LADO DIREITO: FORMULÁRIO (REVEAL-RIGHT) -->
                        <div class="lg:col-span-6 reveal-right delay-200">
                            <div class="bg-slate-950 border border-slate-800 p-8 rounded-3xl shadow-2xl relative hover:border-amber-400/30 transition-all duration-300">
                                <h3 class="text-xl font-bold text-white mb-2 font-heading">Pré-Cadastro de Motorista</h3>
                                <p class="text-xs text-slate-400 mb-6">Preencha seus dados para receber nosso contato da equipe de homologação.</p>

                                <form @submit.prevent="submitDriverLead" class="space-y-4">
                                    <div v-if="leadFeedback.message" :class="leadFeedback.type === 'success' ? 'bg-emerald-500/15 border-emerald-500/40 text-emerald-300' : 'bg-red-500/15 border-red-500/40 text-red-300'" class="p-3.5 rounded-xl border text-xs font-medium flex items-center gap-2">
                                        <CheckCircle2 v-if="leadFeedback.type === 'success'" class="w-4 h-4 shrink-0" />
                                        <AlertCircle v-else class="w-4 h-4 shrink-0" />
                                        <span>{{ leadFeedback.message }}</span>
                                    </div>

                                    <div>
                                        <label class="text-xs font-semibold text-slate-300 block mb-1">Nome Completo</label>
                                        <input v-model="driverLeadForm.name" type="text" required placeholder="Ex: Carlos Oliveira" class="w-full px-4 py-3 bg-slate-900 border border-slate-800 rounded-xl text-xs sm:text-sm text-slate-100 placeholder-slate-500 focus:outline-none focus:border-amber-400 transition-all focus:ring-2 focus:ring-amber-500/20" />
                                    </div>

                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                        <div>
                                            <label class="text-xs font-semibold text-slate-300 block mb-1">WhatsApp / Telefone</label>
                                            <input v-model="driverLeadForm.phone" type="tel" required placeholder="(68) 99999-0000" class="w-full px-4 py-3 bg-slate-900 border border-slate-800 rounded-xl text-xs sm:text-sm text-slate-100 placeholder-slate-500 focus:outline-none focus:border-amber-400 transition-all focus:ring-2 focus:ring-amber-500/20" />
                                        </div>
                                        <div>
                                            <label class="text-xs font-semibold text-slate-300 block mb-1">Gênero</label>
                                            <select v-model="driverLeadForm.gender" class="w-full px-4 py-3 bg-slate-900 border border-slate-800 rounded-xl text-xs sm:text-sm text-slate-100 focus:outline-none focus:border-amber-400 transition-all">
                                                <option value="male">Masculino</option>
                                                <option value="female">Feminino (Habilitar 68 Elas)</option>
                                            </select>
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                        <div>
                                            <label class="text-xs font-semibold text-slate-300 block mb-1">Modelo do Veículo</label>
                                            <input v-model="driverLeadForm.vehicle_model" type="text" required placeholder="Ex: BYD Dolphin ou Corolla" class="w-full px-4 py-3 bg-slate-900 border border-slate-800 rounded-xl text-xs sm:text-sm text-slate-100 placeholder-slate-500 focus:outline-none focus:border-amber-400 transition-all focus:ring-2 focus:ring-amber-500/20" />
                                        </div>
                                        <div>
                                            <label class="text-xs font-semibold text-slate-300 block mb-1">Tipo de Propulsão</label>
                                            <select v-model="driverLeadForm.propulsion_type" class="w-full px-4 py-3 bg-slate-900 border border-slate-800 rounded-xl text-xs sm:text-sm text-slate-100 focus:outline-none focus:border-amber-400 transition-all">
                                                <option value="electric">100% Elétrico (BEV)</option>
                                                <option value="hybrid">Híbrido (HEV / PHEV)</option>
                                                <option value="combustion">Convencional / Flex</option>
                                            </select>
                                        </div>
                                    </div>

                                    <button type="submit" :disabled="isSubmittingLead" class="shimmer-btn w-full py-4 bg-gradient-to-r from-amber-400 to-amber-300 hover:from-amber-300 hover:to-amber-200 disabled:opacity-60 text-slate-950 font-bold rounded-2xl text-sm shadow-xl shadow-amber-400/20 transition-all flex items-center justify-center gap-2 cursor-pointer active:scale-95">
                                        <span>{{ isSubmittingLead ? 'Enviando...' : 'Enviar Meu Cadastro' }}</span>
                                        <CheckCircle2 class="w-4 h-4" />
                                    </button>
                                </form>
                            </div>
                        </div>

                    </div>
                </div>
            </section>

            <!-- SEÇÃO BAIXAR O APP (DOWNLOAD & QR CODE): REVEAL SCALE & REVEAL UP -->
            <section id="baixar-app" class="py-24 relative overflow-hidden bg-gradient-to-b from-slate-950 to-slate-900">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    <div class="reveal-scale bg-gradient-to-r from-slate-900 via-slate-900 to-emerald-950/40 border border-slate-800 rounded-3xl p-8 sm:p-14 relative overflow-hidden shadow-2xl hover:border-emerald-500/40 transition-all duration-500">
                        
                        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                            
                            <div class="lg:col-span-7 space-y-6">
                                <span class="text-xs uppercase font-bold tracking-widest text-emerald-400 flex items-center gap-2">
                                    <Sparkles class="w-3.5 h-3.5" /> Disponível para Android e iOS
                                </span>
                                <h2 class="text-3xl sm:text-5xl font-black text-white tracking-tight leading-tight font-heading">
                                    Baixe o app e tenha o controle da sua viagem na palma da mão.
                                </h2>
                                <p class="text-slate-300 text-sm sm:text-base leading-relaxed">
                                    Abra a câmera do celular e aponte para o QR Code para fazer o download imediato, ou escolha sua loja de aplicativos favorita.
                                </p>

                                <div class="flex flex-wrap items-center gap-4 pt-4">
                                    <!-- BOTÃO GOOGLE PLAY -->
                                    <a href="#" class="inline-flex items-center gap-3 px-5 py-3 rounded-2xl bg-slate-950 border border-slate-800 hover:border-emerald-500/50 hover:bg-slate-900 transition-all shadow-md hover:-translate-y-1">
                                        <svg class="w-6 h-6 fill-current text-emerald-400" viewBox="0 0 24 24">
                                            <path d="M3.609 1.814L13.792 12 3.61 22.186a1.99 1.99 0 0 1-.61-.914V2.728c.178-.344.385-.658.609-.914zm11.235 11.238l2.257 2.257-11.838 6.83 9.581-9.087zm0-2.104L5.263 1.861l11.838 6.83-2.257 2.257zm1.487 1.052l4.437 2.562c.98.566.98 1.488 0 2.054l-4.437 2.562-2.12-2.12 2.12-2.12z"/>
                                        </svg>
                                        <div class="text-left">
                                            <div class="text-[9px] uppercase font-bold text-slate-400">Disponível no</div>
                                            <div class="text-xs font-extrabold text-white">Google Play</div>
                                        </div>
                                    </a>

                                    <!-- BOTÃO APP STORE -->
                                    <a href="#" class="inline-flex items-center gap-3 px-5 py-3 rounded-2xl bg-slate-950 border border-slate-800 hover:border-emerald-500/50 hover:bg-slate-900 transition-all shadow-md hover:-translate-y-1">
                                        <svg class="w-6 h-6 fill-current text-white" viewBox="0 0 24 24">
                                            <path d="M18.71 19.5c-.83 1.24-1.71 2.45-3.05 2.47-1.34.03-1.77-.79-3.29-.79-1.53 0-2 .77-3.27.82-1.31.05-2.3-1.32-3.14-2.53C4.25 17 2.94 12.45 4.7 9.39c.87-1.52 2.43-2.48 4.12-2.51 1.28-.02 2.5.87 3.29.87.78 0 2.26-1.07 3.81-.91.65.03 2.47.26 3.64 1.98-.09.06-2.17 1.28-2.15 3.81.03 3.02 2.65 4.03 2.68 4.04-.03.07-.42 1.44-1.38 2.83M15.97 6.37c.61-.75 1.04-1.8 0.92-2.87-.9.04-2 .61-2.65 1.37-.56.65-1.06 1.71-.93 2.74 1.01.08 2.05-.49 2.66-1.24z"/>
                                        </svg>
                                        <div class="text-left">
                                            <div class="text-[9px] uppercase font-bold text-slate-400">Baixar na</div>
                                            <div class="text-xs font-extrabold text-white">App Store</div>
                                        </div>
                                    </a>
                                </div>
                            </div>

                            <!-- QR CODE COM EFEITO ELEVADO -->
                            <div class="lg:col-span-5 flex justify-center lg:justify-end">
                                <div class="bg-slate-950 p-6 rounded-3xl border border-slate-800 shadow-2xl text-center space-y-3 hover:border-emerald-500/40 transition-all duration-300 group">
                                    <div class="bg-white p-3 rounded-2xl inline-block shadow-inner group-hover:scale-105 transition-transform duration-300">
                                        <svg class="w-36 h-36" viewBox="0 0 100 100" fill="none">
                                            <rect width="100" height="100" fill="white" />
                                            <rect x="10" y="10" width="24" height="24" fill="#020617" />
                                            <rect x="14" y="14" width="16" height="16" fill="white" />
                                            <rect x="18" y="18" width="8" height="8" fill="#020617" />

                                            <rect x="66" y="10" width="24" height="24" fill="#020617" />
                                            <rect x="70" y="14" width="16" height="16" fill="white" />
                                            <rect x="74" y="18" width="8" height="8" fill="#020617" />

                                            <rect x="10" y="66" width="24" height="24" fill="#020617" />
                                            <rect x="14" y="70" width="16" height="16" fill="white" />
                                            <rect x="18" y="74" width="8" height="8" fill="#020617" />

                                            <rect x="42" y="14" width="6" height="6" fill="#10B981" />
                                            <rect x="52" y="24" width="6" height="6" fill="#020617" />
                                            <rect x="42" y="34" width="16" height="6" fill="#020617" />
                                            <rect x="14" y="44" width="10" height="6" fill="#020617" />
                                            <rect x="34" y="54" width="6" height="16" fill="#10B981" />
                                            <rect x="54" y="54" width="16" height="6" fill="#020617" />
                                            <rect x="46" y="74" width="6" height="16" fill="#020617" />
                                            <rect x="74" y="64" width="16" height="6" fill="#10B981" />
                                            <rect x="64" y="74" width="6" height="16" fill="#020617" />
                                        </svg>
                                    </div>
                                    <div class="text-xs font-bold text-slate-200">Aponte a Câmera</div>
                                    <div class="text-[10px] text-slate-400">Download imediato para passageiro e motorista</div>
                                </div>
                            </div>

                        </div>

                    </div>
                </div>
            </section>
        </main>

        <!-- FOOTER CORPORATIVO -->
        <footer class="bg-slate-950 border-t border-slate-900 py-12 text-slate-400 text-xs">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 md:grid-cols-4 gap-8 mb-12">
                    
                    <div class="space-y-3">
                        <div class="flex items-center gap-2 group">
                            <img src="/images/landing/logo-cliente.png" alt="SM68 Mobilidade" class="w-8 h-8 object-contain transition-transform group-hover:scale-110" />
                            <span class="text-base font-bold text-white font-heading">SM68 MOBILIDADE</span>
                        </div>
                        <p class="text-slate-400 leading-relaxed text-xs">
                            Tecnologia em transporte inteligente, com foco em emissão zero, conforto e inovação social para o Acre e região.
                        </p>
                    </div>

                    <div>
                        <h4 class="text-white font-bold mb-3 text-xs uppercase tracking-wider">Passageiros</h4>
                        <ul class="space-y-2">
                            <li><a href="#como-funciona" class="hover:text-emerald-400 transition-colors">Como Solicitar</a></li>
                            <li><a href="#frota-eletrica" class="hover:text-emerald-400 transition-colors">Frota Elétrica & Híbrida</a></li>
                            <li><a href="#68-elas" class="hover:text-pink-400 transition-colors">Programa 68 Elas</a></li>
                            <li><a href="#baixar-app" class="hover:text-emerald-400 transition-colors">Baixar Aplicativo</a></li>
                        </ul>
                    </div>

                    <div>
                        <h4 class="text-white font-bold mb-3 text-xs uppercase tracking-wider">Motoristas Parceiros</h4>
                        <ul class="space-y-2">
                            <li><a href="#motorista-parceiro" class="hover:text-amber-400 transition-colors">Seja Nosso Parceiro</a></li>
                            <li><a href="#motorista-parceiro" class="hover:text-amber-400 transition-colors">Simulador de Ganhos</a></li>
                            <li><a href="#motorista-parceiro" class="hover:text-amber-400 transition-colors">Homologação de Frotas EV</a></li>
                            <li><a href="/admin" target="_blank" class="hover:text-white transition-colors">Portal Administrativo</a></li>
                        </ul>
                    </div>

                    <div>
                        <h4 class="text-white font-bold mb-3 text-xs uppercase tracking-wider">Atendimento & Cidade</h4>
                        <p class="text-slate-400 mb-2">Central de Operações em Rio Branco - AC</p>
                        <p class="text-slate-400 mb-2">Suporte 24 horas via chat no aplicativo</p>
                        <span class="inline-block mt-2 px-3 py-1 rounded-full bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 font-bold text-[10px]">
                            Operação Ativa • Acre
                        </span>
                    </div>

                </div>

                <div class="border-t border-slate-900 pt-8 flex flex-col sm:flex-row items-center justify-between gap-4 text-[11px] text-slate-500">
                    <div>
                        © 2026 SM68 Mobilidade Urbana. Todos os direitos reservados.
                    </div>
                    <div class="flex gap-6">
                        <a href="#" class="hover:text-slate-400 transition-colors">Termos de Uso</a>
                        <a href="#" class="hover:text-slate-400 transition-colors">Política de Privacidade</a>
                        <a href="#" class="hover:text-slate-400 transition-colors">Segurança</a>
                    </div>
                </div>
            </div>
        </footer>
    </div>
</template>
