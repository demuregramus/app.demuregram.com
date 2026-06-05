<template>
    <div class="my-top-offset block">
        <!-- Dashboard Header -->
        <div class="flex justify-between items-center mb-8 px-2">
            <div>
                <h1 class="text-3xl font-extrabold text-[#10b981] tracking-tight flex items-center gap-2">
                    <svg class="w-8 h-8 text-[#10b981] animate-pulse" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path>
                    </svg>
                    Demure Creator Hub
                </h1>
                <p class="text-gray-400 text-sm mt-1">Manage monetization, track performance, and view revenue analytics.</p>
            </div>
            
            <!-- Quick Wallet Indicator -->
            <div class="glass-card px-4 py-2 flex items-center gap-3">
                <div class="p-2 rounded-full bg-[#10b981]/15 text-[#10b981]">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path>
                    </svg>
                </div>
                <div>
                    <div class="text-xs text-gray-400 uppercase tracking-wider font-semibold">Wallet Balance</div>
                    <div class="text-lg font-bold text-white" v-if="analytics">
                        ${{ formatMoney(analytics.metrics.earnings.total) }} <span class="text-xs text-[#10b981]">{{ analytics.metrics.earnings.currency }}</span>
                    </div>
                    <div class="h-5 w-20 bg-white/5 animate-pulse rounded" v-else></div>
                </div>
            </div>
        </div>

        <!-- Success Toast Alert -->
        <Transition name="fade-slide">
            <div v-if="toast.show" class="fixed bottom-6 right-6 z-100 glass-card border-[#10b981] bg-[#10b981]/10 px-5 py-4 flex items-center gap-3 max-w-md shadow-2xl">
                <div class="p-2 rounded-full bg-[#10b981] text-white">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                    </svg>
                </div>
                <div>
                    <h4 class="font-bold text-white text-sm">Action Verified!</h4>
                    <p class="text-xs text-gray-300 mt-0.5">{{ toast.message }}</p>
                </div>
                <button @click="toast.show = false" class="ml-4 text-gray-400 hover:text-white">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>
        </Transition>

        <!-- Loading State Skeletons -->
        <div v-if="loading" class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8 px-2">
            <div v-for="i in 4" :key="i" class="glass-card p-6 h-32 animate-pulse flex flex-col justify-between">
                <div class="h-4 bg-white/5 w-1/3 rounded"></div>
                <div class="h-8 bg-white/5 w-2/3 rounded"></div>
            </div>
        </div>

        <!-- Metric Widgets Grid -->
        <div v-else-if="analytics" class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8 px-2">
            <!-- Card 1: Total Revenue -->
            <div class="glass-card p-6 hover:border-[#10b981]/30 transition-all duration-300 relative overflow-hidden group">
                <div class="absolute -top-10 -right-10 w-24 h-24 bg-[#10b981]/5 rounded-full blur-2xl group-hover:bg-[#10b981]/15 transition-all duration-500"></div>
                <div class="flex justify-between items-start mb-4">
                    <span class="text-gray-400 text-sm font-semibold uppercase tracking-wider">Gross Revenue</span>
                    <span class="text-[#10b981] p-1.5 rounded-lg bg-[#10b981]/10 text-xs font-bold">Live</span>
                </div>
                <div class="text-3xl font-extrabold text-white tracking-tight">
                    ${{ formatMoney(analytics.metrics.earnings.total) }}
                </div>
                <div class="text-xs text-gray-400 mt-2 flex items-center gap-1.5">
                    <span class="text-[#10b981] font-bold">100%</span> credited directly to wallet
                </div>
            </div>

            <!-- Card 2: Fan Memberships -->
            <div class="glass-card p-6 hover:border-purple-500/30 transition-all duration-300 relative overflow-hidden group">
                <div class="absolute -top-10 -right-10 w-24 h-24 bg-purple-500/5 rounded-full blur-2xl group-hover:bg-purple-500/15 transition-all duration-500"></div>
                <div class="flex justify-between items-start mb-4">
                    <span class="text-gray-400 text-sm font-semibold uppercase tracking-wider">Active Memberships</span>
                    <span class="text-purple-400 p-1.5 rounded-lg bg-purple-500/10 text-xs font-bold">Premium</span>
                </div>
                <div class="text-3xl font-extrabold text-white tracking-tight">
                    {{ analytics.metrics.subscribers_count }}
                </div>
                <div class="text-xs text-gray-400 mt-2 flex items-center gap-1.5">
                    <span class="text-purple-400 font-semibold">${{ formatMoney(analytics.metrics.earnings.subscriptions) }}</span> monthly subscription run rate
                </div>
            </div>

            <!-- Card 3: Monetized Ad Views -->
            <div class="glass-card p-6 hover:border-amber-500/30 transition-all duration-300 relative overflow-hidden group">
                <div class="absolute -top-10 -right-10 w-24 h-24 bg-amber-500/5 rounded-full blur-2xl group-hover:bg-amber-500/15 transition-all duration-500"></div>
                <div class="flex justify-between items-start mb-4">
                    <span class="text-gray-400 text-sm font-semibold uppercase tracking-wider">Monetized Views</span>
                    <span class="text-amber-400 p-1.5 rounded-lg bg-amber-500/10 text-xs font-bold">CPM Video</span>
                </div>
                <div class="text-3xl font-extrabold text-white tracking-tight">
                    {{ analytics.metrics.views_count.toLocaleString() }}
                </div>
                <div class="text-xs text-gray-400 mt-2 flex items-center gap-1.5">
                    <span class="text-amber-400 font-semibold">{{ analytics.metrics.watch_time_hours }}</span> watch hours generated
                </div>
            </div>

            <!-- Card 4: Post Unlocks -->
            <div class="glass-card p-6 hover:border-blue-500/30 transition-all duration-300 relative overflow-hidden group">
                <div class="absolute -top-10 -right-10 w-24 h-24 bg-blue-500/5 rounded-full blur-2xl group-hover:bg-blue-500/15 transition-all duration-500"></div>
                <div class="flex justify-between items-start mb-4">
                    <span class="text-gray-400 text-sm font-semibold uppercase tracking-wider">Post Unlocks & Tips</span>
                    <span class="text-blue-400 p-1.5 rounded-lg bg-blue-500/10 text-xs font-bold">Paywall</span>
                </div>
                <div class="text-3xl font-extrabold text-white tracking-tight">
                    ${{ formatMoney(analytics.metrics.earnings.unlocks + analytics.metrics.earnings.tips) }}
                </div>
                <div class="text-xs text-gray-400 mt-2 flex items-center gap-1.5">
                    <span class="text-blue-400 font-semibold">{{ analytics.metrics.posts_count }}</span> active publications & tips
                </div>
            </div>
        </div>

        <!-- Analytics and Actions Section -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 px-2 mb-8">
            
            <!-- Revenue Stream Chart (2/3 width) -->
            <div class="lg:col-span-2 flex flex-col gap-6">
                <!-- Main Chart Card -->
                <div class="glass-card p-6 relative">
                    <div class="flex justify-between items-center mb-6">
                        <div>
                            <h2 class="text-lg font-bold text-white">Monetization Trends</h2>
                            <p class="text-xs text-gray-400">Aggregated revenue splits across the last 30 days.</p>
                        </div>
                        <button @click="fetchAnalytics" class="p-2 rounded-lg bg-white/5 hover:bg-white/10 text-gray-300 hover:text-white transition-all">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 1121.21 3v5h-5"></path>
                            </svg>
                        </button>
                    </div>

                    <!-- ApexCharts Element -->
                    <div class="w-full relative h-[350px] flex items-center justify-center">
                        <div ref="chartEl" class="w-full h-full"></div>
                        <div v-if="loadingChart" class="absolute inset-0 bg-black/20 backdrop-blur-sm flex items-center justify-center rounded-xl">
                            <span class="text-sm font-semibold text-gray-300">Rendering chart stream...</span>
                        </div>
                    </div>
                </div>

                <!-- Earnings Breakdown Table/Cards -->
                <div class="glass-card p-6">
                    <h3 class="text-md font-bold text-white mb-4">Detailed Revenue Splits</h3>
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4" v-if="analytics">
                        <!-- Ads Row -->
                        <div class="bg-white/5 p-4 rounded-xl border border-white/5 flex flex-col justify-between">
                            <span class="text-xs text-gray-400 uppercase tracking-wider font-semibold">CPM Ads</span>
                            <span class="text-lg font-bold text-white mt-1">${{ formatMoney(analytics.metrics.earnings.ads) }}</span>
                            <span class="text-[10px] text-amber-400 font-bold mt-1">Platform Rate: $15.00 CPM</span>
                        </div>
                        <!-- Subscriptions Row -->
                        <div class="bg-white/5 p-4 rounded-xl border border-white/5 flex flex-col justify-between">
                            <span class="text-xs text-gray-400 uppercase tracking-wider font-semibold">Memberships</span>
                            <span class="text-lg font-bold text-white mt-1">${{ formatMoney(analytics.metrics.earnings.subscriptions) }}</span>
                            <span class="text-[10px] text-purple-400 font-bold mt-1">Fan Club Billing</span>
                        </div>
                        <!-- Unlocks Row -->
                        <div class="bg-white/5 p-4 rounded-xl border border-white/5 flex flex-col justify-between">
                            <span class="text-xs text-gray-400 uppercase tracking-wider font-semibold">Post Unlocks</span>
                            <span class="text-lg font-bold text-white mt-1">${{ formatMoney(analytics.metrics.earnings.unlocks) }}</span>
                            <span class="text-[10px] text-blue-400 font-bold mt-1">Paywall Conversions</span>
                        </div>
                        <!-- Tips Row -->
                        <div class="bg-white/5 p-4 rounded-xl border border-white/5 flex flex-col justify-between">
                            <span class="text-xs text-gray-400 uppercase tracking-wider font-semibold">Direct Tips</span>
                            <span class="text-lg font-bold text-white mt-1">${{ formatMoney(analytics.metrics.earnings.tips) }}</span>
                            <span class="text-[10px] text-emerald-400 font-bold mt-1">Gratuity & Support</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Sidebar Panels (1/3 width): Simulator & Transactions -->
            <div class="flex flex-col gap-6">
                <!-- Sandbox Simulator Panel -->
                <div class="glass-card p-6 border-[#10b981]/20">
                    <div class="flex items-center gap-2 mb-3">
                        <span class="p-1 rounded bg-[#10b981]/20 text-[#10b981]">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"></path>
                            </svg>
                        </span>
                        <h2 class="text-md font-bold text-white">Monetization Sandbox</h2>
                    </div>
                    <p class="text-xs text-gray-400 mb-5">Simulate actual fan actions and ad revenue triggers on the platform in real-time to verify wallet accounting.</p>

                    <!-- Simulation Buttons Stack -->
                    <div class="flex flex-col gap-3">
                        <!-- Simulate Ad Play -->
                        <button 
                            @click="triggerSimulation('ad', 0.015)" 
                            :disabled="simulating"
                            class="w-full text-left px-4 py-3 bg-white/5 hover:bg-[#10b981]/10 border border-white/5 hover:border-[#10b981]/30 rounded-xl transition-all flex justify-between items-center group disabled:opacity-50"
                        >
                            <div>
                                <h4 class="text-xs font-bold text-white group-hover:text-[#10b981] transition-all">Simulate Video Ad View</h4>
                                <p class="text-[10px] text-gray-400 mt-0.5">Increases ad revenue at $15.00 CPM</p>
                            </div>
                            <span class="text-xs font-extrabold text-[#10b981] bg-[#10b981]/10 px-2 py-1 rounded-md">+$0.015</span>
                        </button>

                        <!-- Simulate Subscriber -->
                        <button 
                            @click="triggerSimulation('subscription', 9.99)" 
                            :disabled="simulating"
                            class="w-full text-left px-4 py-3 bg-white/5 hover:bg-purple-500/10 border border-white/5 hover:border-purple-500/30 rounded-xl transition-all flex justify-between items-center group disabled:opacity-50"
                        >
                            <div>
                                <h4 class="text-xs font-bold text-white group-hover:text-purple-400 transition-all">Simulate Member Sign-Up</h4>
                                <p class="text-[10px] text-gray-400 mt-0.5">Simulate a fan joining your VIP club</p>
                            </div>
                            <span class="text-xs font-extrabold text-purple-400 bg-purple-500/10 px-2 py-1 rounded-md">+$9.99</span>
                        </button>

                        <!-- Simulate Unlock -->
                        <button 
                            @click="triggerSimulation('unlock', 4.99)" 
                            :disabled="simulating"
                            class="w-full text-left px-4 py-3 bg-white/5 hover:bg-blue-500/10 border border-white/5 hover:border-blue-500/30 rounded-xl transition-all flex justify-between items-center group disabled:opacity-50"
                        >
                            <div>
                                <h4 class="text-xs font-bold text-white group-hover:text-blue-400 transition-all">Simulate Post Unlock</h4>
                                <p class="text-[10px] text-gray-400 mt-0.5">A fan unlocks a premium paywall post</p>
                            </div>
                            <span class="text-xs font-extrabold text-blue-400 bg-blue-500/10 px-2 py-1 rounded-md">+$4.99</span>
                        </button>

                        <!-- Simulate Tip -->
                        <button 
                            @click="triggerSimulation('tip', 20.00)" 
                            :disabled="simulating"
                            class="w-full text-left px-4 py-3 bg-white/5 hover:bg-emerald-500/10 border border-white/5 hover:border-emerald-500/30 rounded-xl transition-all flex justify-between items-center group disabled:opacity-50"
                        >
                            <div>
                                <h4 class="text-xs font-bold text-white group-hover:text-emerald-400 transition-all">Simulate Direct Fan Tip</h4>
                                <p class="text-[10px] text-gray-400 mt-0.5">Simulate a glowing custom gratuity support</p>
                            </div>
                            <span class="text-xs font-extrabold text-emerald-400 bg-emerald-500/10 px-2 py-1 rounded-md">+$20.00</span>
                        </button>
                    </div>
                </div>

                <!-- Recent Transactions Feed -->
                <div class="glass-card p-6">
                    <h3 class="text-md font-bold text-white mb-4">Payout History</h3>
                    
                    <div v-if="analytics && analytics.transactions.length" class="flex flex-col gap-3">
                        <div v-for="tx in analytics.transactions" :key="tx.id" class="p-3 rounded-xl bg-white/5 border border-white/5 hover:border-white/10 transition-all flex justify-between items-center">
                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 rounded-full bg-[#10b981]/15 text-[#10b981] flex items-center justify-center text-xs font-extrabold uppercase">
                                    {{ getInitials(tx.description) }}
                                </div>
                                <div class="overflow-hidden">
                                    <h4 class="text-xs font-bold text-white truncate max-w-[120px]" :title="tx.description">{{ tx.description }}</h4>
                                    <p class="text-[9px] text-gray-400 mt-0.5">{{ tx.date }}</p>
                                </div>
                            </div>
                            <div class="text-right">
                                <span class="text-xs font-bold text-[#10b981]">
                                    +${{ formatMoney(tx.amount) }}
                                </span>
                                <div class="text-[9px] text-gray-400 uppercase tracking-wider font-semibold">{{ tx.status }}</div>
                            </div>
                        </div>
                    </div>
                    <div v-else class="text-center py-6 text-xs text-gray-500">
                        No transactions recorded yet.
                    </div>
                </div>
            </div>

        </div>
    </div>
</template>

<script>
import { defineComponent, ref, reactive, onMounted, onBeforeUnmount } from 'vue';
import { AxiosAuth } from '@/kernel/services/axios/index.js';
import ApexCharts from 'apexcharts';

export default defineComponent({
    name: 'CreatorDashboard',
    setup() {
        const loading = ref(true);
        const loadingChart = ref(false);
        const simulating = ref(false);
        const analytics = ref(null);
        const chartEl = ref(null);
        let chartInstance = null;

        const toast = reactive({
            show: false,
            message: ''
        });

        // Format money balances nicely
        const formatMoney = (val) => {
            if (val === undefined || val === null) return '0.00';
            return parseFloat(val).toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
        };

        // Fetch analytics
        const fetchAnalytics = async (silent = false) => {
            if (!silent) {
                loading.value = true;
            }
            try {
                const response = await AxiosAuth.get('monetization/creator/analytics');
                analytics.value = response.data.data;
                
                // Re-draw or update the ApexChart
                updateChart(response.data.data.chart);
            } catch (error) {
                console.error("Error fetching creator analytics:", error);
            } finally {
                loading.value = false;
            }
        };

        // Initialize ApexCharts area spline
        const updateChart = (chartData) => {
            if (!chartEl.value) return;

            loadingChart.value = true;

            const options = {
                chart: {
                    type: 'area',
                    height: 320,
                    fontFamily: 'Outfit, sans-serif',
                    toolbar: { show: false },
                    background: 'transparent',
                    foreColor: '#9ca3af'
                },
                colors: ['#3b82f6', '#8b5cf6', '#10b981', '#f59e0b'], // Blue (Ad), Violet (Sub), Emerald (Unlock), Amber (Tip)
                dataLabels: { enabled: false },
                stroke: { curve: 'smooth', width: 2.5 },
                fill: {
                    type: 'gradient',
                    gradient: {
                        shadeIntensity: 0.8,
                        opacityFrom: 0.35,
                        opacityTo: 0.02,
                        stops: [0, 95]
                    }
                },
                series: chartData.series,
                xaxis: {
                    categories: chartData.categories,
                    axisBorder: { show: false },
                    axisTicks: { show: false },
                    tooltip: { enabled: false }
                },
                yaxis: {
                    labels: {
                        formatter: (val) => `$${parseFloat(val).toFixed(2)}`
                    }
                },
                grid: {
                    borderColor: 'rgba(255, 255, 255, 0.05)',
                    strokeDashArray: 3
                },
                tooltip: {
                    theme: 'dark',
                    y: {
                        formatter: (val) => `$${parseFloat(val).toFixed(2)}`
                    }
                },
                legend: {
                    position: 'top',
                    horizontalAlign: 'right',
                    labels: { colors: '#d1d5db' },
                    markers: { radius: 12 }
                }
            };

            // If chart already initialized, simply update the series/categories
            if (chartInstance) {
                chartInstance.updateOptions(options);
            } else {
                chartInstance = new ApexCharts(chartEl.value, options);
                chartInstance.render();
            }

            loadingChart.value = false;
        };

        // Simulate incoming transactions
        const triggerSimulation = async (type, amount) => {
            if (simulating.value) return;
            simulating.value = true;
            try {
                const response = await AxiosAuth.post('monetization/creator/simulate', {
                    type: type,
                    amount: amount
                });

                // Display custom success toast
                toast.message = response.data.message || `Simulated a credit of $${amount.toFixed(2)} for ${type}!`;
                toast.show = true;

                // Automatically update analytical data silently to show dynamic updates
                await fetchAnalytics(true);

                // Clear toast after 4 seconds
                setTimeout(() => {
                    toast.show = false;
                }, 4000);
            } catch (error) {
                console.error("Simulation error:", error);
            } finally {
                simulating.value = false;
            }
        };

        // Generate custom badge initials
        const getInitials = (text) => {
            if (!text) return 'TX';
            if (text.toLowerCase().includes('ad')) return 'AD';
            if (text.toLowerCase().includes('subscription') || text.toLowerCase().includes('subscribe')) return 'SUB';
            if (text.toLowerCase().includes('unlock')) return 'UN';
            if (text.toLowerCase().includes('tip')) return 'TIP';
            return 'IN';
        };

        onMounted(() => {
            fetchAnalytics();
        });

        onBeforeUnmount(() => {
            if (chartInstance) {
                chartInstance.destroy();
            }
        });

        return {
            loading,
            loadingChart,
            simulating,
            analytics,
            chartEl,
            toast,
            formatMoney,
            fetchAnalytics,
            triggerSimulation,
            getInitials
        };
    }
});
</script>

<style scoped>
/* Translucent slide effects for toaster notification */
.fade-slide-enter-active,
.fade-slide-leave-active {
    transition: all 0.4s cubic-bezier(0.16, 1, 0.3, 1);
}

.fade-slide-enter-from {
    opacity: 0;
    transform: translateY(20px) scale(0.95);
}

.fade-slide-leave-to {
    opacity: 0;
    transform: translateY(10px) scale(0.95);
}
</style>
