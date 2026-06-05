<template>
	<div class="min-h-screen bg-radial-dark px-4 py-6 text-white pb-24 overflow-y-auto">
		<!-- Header Navigator -->
		<div class="flex items-center gap-3 mb-6">
			<button @click="$router.push({ name: 'settings_navigator' })" class="size-10 rounded-full bg-white/5 border border-white/10 flex items-center justify-center active:scale-95 transition-transform duration-200">
				<SvgIcon name="arrow-left" class="size-5"></SvgIcon>
			</button>
			<div>
				<h2 class="text-title-3 font-bold">Demure AI Credits</h2>
				<p class="text-cap-s text-white/40">Convert coins, view credit usage, and adjust settings</p>
			</div>
		</div>

		<!-- Main Loading Spinner -->
		<div v-if="loading" class="flex flex-col items-center justify-center py-20">
			<div class="size-10 border-2 border-brand-900 border-t-transparent rounded-full animate-spin"></div>
			<p class="text-cap-s text-white/50 mt-4">Syncing credit wallet...</p>
		</div>

		<div v-else class="flex flex-col gap-6 animate-slide-in">
			<!-- Section 1: AI Credits Wallet Balance Card -->
			<div class="relative overflow-hidden rounded-2xl border border-white/10 bg-white/5 backdrop-blur-xl p-5 shadow-xl">
				<!-- Emerald & Gold Glow background -->
				<div class="absolute -right-16 -top-16 size-40 bg-brand-900/20 rounded-full blur-3xl pointer-events-none"></div>
				<div class="absolute -left-16 -bottom-16 size-40 bg-yellow-500/10 rounded-full blur-3xl pointer-events-none"></div>

				<div class="flex items-start justify-between mb-4">
					<div>
						<span class="text-[10px] uppercase font-bold tracking-wider text-brand-900 bg-brand-950 px-2 py-0.5 rounded-full">AI Creator Wallet</span>
						<h3 class="text-title-1 font-extrabold text-white mt-2 flex items-center gap-2">
							<SvgIcon name="coins-01" class="size-8 text-brand-900 animate-pulse"></SvgIcon>
							{{ wallet.ai_credit_balance }}
							<span class="text-par-m font-medium text-white/40">credits</span>
						</h3>
					</div>
					<div class="text-right">
						<p class="text-[10px] text-white/40">Monthly Reset</p>
						<p class="text-cap-s text-brand-900 font-bold font-mono">100 Credits</p>
					</div>
				</div>

				<!-- Stats Progress Row -->
				<div class="grid grid-cols-2 gap-3 mt-4 pt-4 border-t border-white/5">
					<div class="bg-black/20 rounded-xl p-3 border border-white/5">
						<p class="text-[10px] text-white/40 uppercase">Used This Month</p>
						<p class="text-par-l font-bold text-white mt-1">{{ wallet.credits_used_this_month || 0 }} <span class="text-cap-s font-normal text-white/40">cr</span></p>
					</div>
					<div class="bg-black/20 rounded-xl p-3 border border-white/5">
						<p class="text-[10px] text-white/40 uppercase">Total Purchased</p>
						<p class="text-par-l font-bold text-yellow-500 mt-1">{{ wallet.credits_purchased || 0 }} <span class="text-cap-s font-normal text-white/40">cr</span></p>
					</div>
				</div>

				<!-- Reset Warning Alert Info -->
				<div class="mt-4 p-3 bg-white/5 border border-white/10 rounded-xl flex items-start gap-2.5">
					<span class="text-base text-yellow-500">ℹ️</span>
					<p class="text-cap-s text-white/60 leading-normal">
						Your monthly free allowance automatically resets in the first week of next month. Unused free credits do not roll over.
					</p>
				</div>
			</div>

			<!-- Section 2: Coin-to-Credit Conversion packages -->
			<div class="rounded-2xl border border-white/10 bg-white/5 backdrop-blur-xl p-5 shadow-xl relative overflow-hidden">
				<div class="flex items-center justify-between mb-1">
					<h3 class="text-par-l font-bold text-white">Convert Coins to AI Credits</h3>
					<span class="text-cap-s text-yellow-500 font-semibold flex items-center gap-1 bg-yellow-500/10 px-2.5 py-0.5 rounded-full">
						🪙 {{ coinBalance }} coins
					</span>
				</div>
				<p class="text-cap-s text-white/50 mb-5">Convert your Demure coins directly into premium AI credits with high value boosters.</p>

				<!-- Packages grid -->
				<div class="flex flex-col gap-3 mb-6">
					<div 
						v-for="pkg in packages" 
						:key="pkg.coins" 
						@click="selectPackage(pkg)"
						:class="[
							'relative p-4 rounded-xl border transition-all duration-300 cursor-pointer flex justify-between items-center',
							selectedCoins === pkg.coins 
								? 'bg-gradient-to-r from-brand-950/40 to-yellow-950/20 border-brand-900 shadow-lg shadow-brand-900/10 scale-[1.01]' 
								: 'bg-black/20 border-white/10 hover:border-white/20'
						]"
					>
						<!-- Active Indicator Glow -->
						<div v-if="selectedCoins === pkg.coins" class="absolute left-0 top-0 h-full w-1.5 bg-brand-900 rounded-l-xl"></div>
						
						<div class="flex items-center gap-3">
							<div :class="[
								'size-10 rounded-lg flex items-center justify-center border transition-all duration-300',
								selectedCoins === pkg.coins ? 'bg-brand-900/20 border-brand-900 text-brand-900' : 'bg-white/5 border-white/10 text-white/50'
							]">
								<span class="text-lg">💎</span>
							</div>
							<div>
								<p class="text-par-m font-bold text-white">{{ pkg.credits }} Credits</p>
								<p class="text-[10px] text-white/40 font-mono uppercase tracking-wide">{{ pkg.label }}</p>
							</div>
						</div>

						<div class="text-right">
							<span class="px-3 py-1.5 rounded-lg bg-yellow-500/10 border border-yellow-500/20 text-yellow-500 font-bold font-mono text-cap-m">
								🪙 {{ pkg.coins }}
							</span>
						</div>
					</div>
				</div>

				<!-- Live Interactive Scale Calculator / Converter Panel -->
				<div class="bg-black/20 rounded-xl border border-white/5 p-4 mb-4">
					<div class="flex items-center justify-between mb-2">
						<span class="text-cap-s text-white/40">Custom Coin Slide conversion</span>
						<span class="text-[10px] text-white/30">(1:1 ratio fallback)</span>
					</div>
					
					<!-- Range Slider -->
					<input 
						type="range" 
						min="1" 
						:max="Math.max(500, Math.min(coinBalance, 2000))" 
						v-model="customCoins" 
						@input="onSliderInput"
						class="w-full accent-brand-900 cursor-pointer h-1.5 bg-white/10 rounded-lg appearance-none mb-4"
					/>

					<div class="flex items-center justify-between">
						<div class="text-center bg-black/40 rounded-xl p-2.5 flex-1 border border-white/5 mr-2">
							<p class="text-[10px] text-white/40">Coins to Spend</p>
							<p class="text-par-l font-bold text-yellow-500 mt-1">🪙 {{ customCoins }}</p>
						</div>
						<div class="size-6 text-white/40 flex items-center justify-center">➡️</div>
						<div class="text-center bg-black/40 rounded-xl p-2.5 flex-1 border border-white/5 ml-2">
							<p class="text-[10px] text-white/40">Credits Received</p>
							<p class="text-par-l font-bold text-brand-900 mt-1">✨ {{ calculatedCredits }}</p>
						</div>
					</div>
				</div>

				<!-- Convert CTA button -->
				<button 
					@click="triggerConversion" 
					:disabled="submitting || coinBalance < customCoins" 
					class="relative overflow-hidden w-full py-4 rounded-xl font-bold bg-brand-900 hover:bg-brand-900/90 active:scale-[0.98] disabled:opacity-40 disabled:scale-100 text-white transition-all text-par-m shadow-lg shadow-brand-900/20"
				>
					<span v-if="submitting" class="flex items-center justify-center gap-2">
						<span class="size-5 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
						Processing Vault conversion...
					</span>
					<span v-else>
						Convert 🪙 {{ customCoins }} Coins for {{ calculatedCredits }} Credits
					</span>

					<!-- Glowing Success Confetti overlay on completion -->
					<div v-if="showSuccessOverlay" class="absolute inset-0 bg-brand-950/95 flex items-center justify-center gap-2 text-white animate-fade-in">
						<span class="text-lg">🟢</span>
						<span class="font-bold text-brand-900 animate-bounce">Confetti! +{{ addedCredits }} Credits Added!</span>
					</div>
				</button>
			</div>

			<!-- Section 3: Low-Credit Warning Threshold Info -->
			<div class="rounded-2xl border border-white/10 bg-white/5 backdrop-blur-xl p-5 shadow-xl">
				<div class="flex items-center gap-2.5 mb-2">
					<span class="text-lg">⚠️</span>
					<h3 class="text-par-l font-bold text-white mb-0">Credit Protection & Threshold Alerts</h3>
				</div>
				<p class="text-cap-s text-white/50 mb-4">Demure protects your creations by triggering native system notification warnings at crucial balance levels.</p>

				<div class="flex flex-col gap-3">
					<div 
						v-for="alert in alertThresholds" 
						:key="alert.level"
						class="flex items-center justify-between p-3 rounded-xl bg-black/20 border border-white/5"
					>
						<div class="flex items-center gap-3">
							<div :class="[
								'size-8 rounded-lg flex items-center justify-center border',
								wallet.ai_credit_balance <= alert.level ? 'bg-red-500/10 border-red-500/20 text-red-400' : 'bg-white/5 border-white/10 text-white/40'
							]">
								<span class="text-sm">🔔</span>
							</div>
							<div>
								<p class="text-cap-m font-bold text-white">{{ alert.label }}</p>
								<p class="text-[10px] text-white/40">Fires when wallet balance drops below {{ alert.level }} credits</p>
							</div>
						</div>
						<div>
							<span :class="[
								'px-2 py-0.5 rounded-md text-[10px] font-semibold uppercase',
								wallet.ai_credit_balance <= alert.level ? 'bg-red-500/20 text-red-400' : 'bg-white/5 text-white/40'
							]">
								{{ wallet.ai_credit_balance <= alert.level ? 'active' : 'monitoring' }}
							</span>
						</div>
					</div>
				</div>
			</div>

			<!-- Section 4: Pricing & Feature List Sheet -->
			<div class="rounded-2xl border border-white/10 bg-white/5 backdrop-blur-xl p-5 shadow-xl">
				<h3 class="text-par-l font-bold text-white mb-1">AI Credit Pricing & Rate Limits</h3>
				<p class="text-cap-s text-white/50 mb-4">Transparent breakdown of AI content creation credit costs and protective rate limitations.</p>

				<div class="flex flex-col gap-2">
					<!-- Table headers -->
					<div class="flex text-[10px] text-white/40 font-bold uppercase py-1 px-2">
						<span class="flex-1">Task Type</span>
						<span class="w-20 text-right">Cost</span>
						<span class="w-24 text-right">Rate Limit</span>
					</div>

					<!-- Pricing items -->
					<div v-for="item in pricingItems" :key="item.type" class="flex items-center py-2.5 border-b border-white/5 px-2 text-cap-m">
						<div class="flex-1 flex items-center gap-2">
							<span class="text-base">{{ item.icon }}</span>
							<div>
								<p class="font-bold text-white/90">{{ item.name }}</p>
								<p class="text-[10px] text-white/40">{{ item.description }}</p>
							</div>
						</div>
						<div class="w-20 text-right font-mono font-bold text-brand-900">
							{{ item.cost }} cr
						</div>
						<div class="w-24 text-right text-[10px] text-white/50 font-medium">
							{{ item.limit }}
						</div>
					</div>
				</div>
			</div>

			<!-- Section 5: Recent AI Transactions Ledger -->
			<div class="rounded-2xl border border-white/10 bg-white/5 backdrop-blur-xl p-5 shadow-xl">
				<h3 class="text-par-l font-bold text-white mb-1">Transaction History Ledger</h3>
				<p class="text-cap-s text-white/50 mb-4">Detailed cryptographic ledger of your credit conversions and content consumptions.</p>

				<!-- Ledger table -->
				<div v-if="transactions.length === 0" class="text-center py-10">
					<span class="text-xl text-white/20">📋</span>
					<p class="text-cap-s text-white/40 mt-2">No credit transactions recorded yet.</p>
				</div>

				<div v-else class="flex flex-col gap-3">
					<div 
						v-for="tx in transactions" 
						:key="tx.id" 
						class="p-3 bg-black/20 rounded-xl border border-white/5 flex justify-between items-center text-cap-m"
					>
						<div class="flex items-center gap-3">
							<div :class="[
								'size-8 rounded-lg flex items-center justify-center border',
								getTxTypeClass(tx.type)
							]">
								<span>{{ getTxIcon(tx.type) }}</span>
							</div>
							<div>
								<p class="font-bold text-white/90">{{ tx.description }}</p>
								<p class="text-[10px] text-white/40 font-mono">{{ formatDate(tx.created_at) }}</p>
							</div>
						</div>
						<div class="text-right">
							<span :class="[
								'font-mono font-bold text-par-m',
								tx.amount > 0 ? 'text-brand-900' : 'text-red-400'
							]">
								{{ tx.amount > 0 ? '+' : '' }}{{ tx.amount }}
							</span>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
</template>

<script>
	import { defineComponent, ref, reactive, onMounted, computed } from 'vue';
	import axios from 'axios';

	export default defineComponent({
		name: 'AiCreditsDashboard',
		setup() {
			const loading = ref(true);
			const submitting = ref(false);
			const showSuccessOverlay = ref(false);
			const addedCredits = ref(0);

			// User Credit Balances & History
			const wallet = ref({
				ai_credit_balance: 0,
				credits_used_this_month: 0,
				credits_purchased: 0
			});
			const coinBalance = ref(0);
			const transactions = ref([]);
			const packages = ref([]);
			const systemSettings = ref({});

			// Interactive slide converter variables
			const selectedCoins = ref(100);
			const customCoins = ref(100);

			// Define alert thresholds
			const alertThresholds = [
				{ level: 50, label: 'Standard Alert Threshold' },
				{ level: 25, label: 'Mid-Level Warning Threshold' },
				{ level: 10, label: 'Low Credit Alarm Threshold' },
				{ level: 5, label: 'Critical Burn Threshold' }
			];

			// Hardcoded fallbacks in case endpoint features are still loading
			const pricingItems = [
				{ type: 'text', name: 'Standard Text Post', description: 'Brief updates & text thoughts', cost: 1, limit: '50 / hr', icon: '📝' },
				{ type: 'long_text', name: 'Long Form Essay', description: 'Deep essays & detailed posts', cost: 2, limit: '50 / hr', icon: '📚' },
				{ type: 'caption', name: 'AI Caption Generator', description: 'Curates standard post descriptions', cost: 1, limit: '50 / hr', icon: '✨' },
				{ type: 'hashtag', name: 'AI Hashtag Creator', description: 'Appends optimal viral tag groups', cost: 1, limit: '50 / hr', icon: '#️⃣' },
				{ type: 'image', name: 'Standard AI Image', description: 'Beautiful creative images from prompt', cost: 10, limit: '20 / hr', icon: '🎨' },
				{ type: 'hq_image', name: 'High-Definition Image', description: 'Photorealistic, 4K rendering', cost: 20, limit: '20 / hr', icon: '📸' },
				{ type: 'avatar_image', name: 'Personalized Portrait', description: 'Generates image of your AI Avatar', cost: 25, limit: '20 / hr', icon: '👤' },
				{ type: 'video', name: 'Sora Video Generation', description: 'Synthesizes video clips dynamically', cost: 50, limit: '5 / hr', icon: '🎬' },
				{ type: 'personalized_video', name: 'Clone-Avatar Video', description: 'Generates animated video of your avatar', cost: 75, limit: '5 / hr', icon: '🎭' }
			];

			const fetchDashboardData = async () => {
				loading.value = true;
				try {
					const res = await axios.get('/api/ai/credits/dashboard');
					const data = res.data.data;

					wallet.value = data.wallet || { ai_credit_balance: 0 };
					coinBalance.value = data.coin_balance || 0;
					transactions.value = data.transactions || [];
					packages.value = data.packages || [];
					systemSettings.value = data.settings || {};

					// Sync initial conversion customCoins with package default
					if (packages.value.length > 0) {
						selectedCoins.value = packages.value[0].coins;
						customCoins.value = packages.value[0].coins;
					}
				} catch (err) {
					console.error('Error fetching credits dashboard:', err);
					if (window.toastError) {
						window.toastError('Failed to fetch AI wallet balance.');
					}
				} finally {
					loading.value = false;
				}
			};

			const selectPackage = (pkg) => {
				selectedCoins.value = pkg.coins;
				customCoins.value = pkg.coins;
			};

			const onSliderInput = () => {
				// De-select pre-packaged items if slider value does not match exactly
				const match = packages.value.find(pkg => pkg.coins === parseInt(customCoins.value));
				if (match) {
					selectedCoins.value = match.coins;
				} else {
					selectedCoins.value = null;
				}
			};

			// Calculate credits dynamically based on package multipliers or 1:1 fallback
			const calculatedCredits = computed(() => {
				const coins = parseInt(customCoins.value);
				// Check packages first
				const match = packages.value.find(pkg => pkg.coins === coins);
				if (match) return match.credits;

				// Linear package interpolation or fallback 1:1
				// If coins are in-between packages, offer linear reward or default to 1:1
				if (coins >= 1000) {
					// Power Pack is 1000 => 1300 credits (1.3 multiplier)
					return Math.round(coins * 1.3);
				} else if (coins >= 500) {
					// Value Booster is 500 => 600 credits (1.2 multiplier)
					return Math.round(coins * 1.2);
				} else if (coins >= 100) {
					// Standard is 100 => 100 credits (1.0 multiplier)
					return coins;
				}

				return coins; // 1:1 below 100 coins
			});

			const triggerConversion = async () => {
				const coinsToSpend = parseInt(customCoins.value);
				if (coinBalance.value < coinsToSpend) {
					if (window.toastError) {
						window.toastError('Insufficient Demure Coins balance. Add coins to wallet first.');
					}
					return;
				}

				submitting.value = true;
				try {
					const res = await axios.post('/api/ai/credits/convert', {
						coins: coinsToSpend
					});

					const result = res.data.data;
					addedCredits.value = result.credits_added;
					
					// Animate green confetti added credits overlay
					showSuccessOverlay.value = true;
					
					setTimeout(() => {
						showSuccessOverlay.value = false;
						// Update stats on dashboard
						wallet.value.ai_credit_balance = result.new_credit_balance;
						coinBalance.value = result.new_coin_balance;
						fetchDashboardData(); // Refresh history log and wallet
					}, 2000);

					if (window.toastSuccess) {
						window.toastSuccess(res.data.message);
					}
				} catch (err) {
					console.error(err);
					if (window.toastError) {
						window.toastError(err.response?.data?.message || 'Coin conversion failed.');
					}
				} finally {
					submitting.value = false;
				}
			};

			const getTxTypeClass = (type) => {
				switch (type) {
					case 'reset':
						return 'bg-blue-500/10 border-blue-500/20 text-blue-400';
					case 'conversion':
						return 'bg-brand-900/10 border-brand-900/20 text-brand-900';
					case 'admin_grant':
						return 'bg-purple-500/10 border-purple-500/20 text-purple-400';
					case 'consumption':
						return 'bg-red-500/10 border-red-500/20 text-red-400';
					default:
						return 'bg-white/5 border-white/10 text-white/50';
				}
			};

			const getTxIcon = (type) => {
				switch (type) {
					case 'reset': return '🔄';
					case 'conversion': return '💎';
					case 'admin_grant': return '🎁';
					case 'consumption': return '⚡';
					default: return '📄';
				}
			};

			const formatDate = (dateString) => {
				if (!dateString) return '';
				const date = new Date(dateString);
				return date.toLocaleDateString() + ' ' + date.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
			};

			onMounted(() => {
				fetchDashboardData();
			});

			return {
				loading,
				submitting,
				wallet,
				coinBalance,
				transactions,
				packages,
				systemSettings,
				selectedCoins,
				customCoins,
				alertThresholds,
				pricingItems,
				calculatedCredits,
				showSuccessOverlay,
				addedCredits,
				selectPackage,
				onSliderInput,
				triggerConversion,
				getTxTypeClass,
				getTxIcon,
				formatDate
			};
		}
	});
</script>
