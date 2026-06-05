<template>
	<div class="min-h-screen bg-radial-dark text-white p-6 flex flex-col justify-between">
		<!-- Top Navigation Header -->
		<div class="flex items-center gap-4 mb-6 shrink-0">
			<button @click="goBack" class="size-10 rounded-full border border-white/10 bg-white/5 backdrop-blur-md flex items-center justify-center text-white/80 hover:text-white transition-all">
				<SvgIcon name="chevron-left" class="size-5"></SvgIcon>
			</button>
			<h2 class="text-title-2 font-bold tracking-tight">Buy Coins</h2>
		</div>

		<div class="flex-1 overflow-y-auto pr-1">
			<!-- Wallet Status Section -->
			<div class="mb-8 p-5 rounded-2xl border border-white/10 bg-white/5 backdrop-blur-xl flex items-center justify-between shadow-lg">
				<div>
					<span class="block text-cap-s text-white/50 uppercase font-semibold">Your Wallet Balance</span>
					<span class="text-title-2 font-black text-amber-400 flex items-center mt-1">
						🪙 {{ walletBalance }} Coins
					</span>
				</div>
				<div class="size-14 rounded-full bg-amber-500/10 border border-amber-500/30 flex items-center justify-center text-3xl">
					🪙
				</div>
			</div>

			<p class="text-par-s text-white/60 font-light mb-6 px-1">
				Select a coin package to top up your balance. Coins can be used to unlock premium creator posts, watch pay-per-view clips, and send high-end virtual gifts in Fliks.
			</p>

			<!-- Packages Grid list -->
			<div class="grid grid-cols-2 gap-4 mb-8">
				<div v-for="pkg in packages" :key="g" @click="selectPackage(pkg)" class="relative p-5 rounded-2xl border flex flex-col items-center justify-between cursor-pointer transition-all duration-300 group hover:scale-[1.03]" :class="selectedPackage?.coins === pkg.coins ? 'border-amber-400 bg-amber-400/10' : 'border-white/5 bg-white/5 hover:bg-white/10'">
					<!-- Popular Badge -->
					<span v-if="pkg.isPopular" class="absolute -top-3 left-1/2 -translate-x-1/2 px-2.5 py-0.5 rounded-full bg-amber-400 text-black text-[9px] font-bold uppercase tracking-wider shadow-sm">Popular</span>

					<div class="text-center py-2">
						<span class="text-3xl block mb-2 filter drop-shadow-md group-hover:scale-110 transition-transform duration-300">{{ pkg.emoji }}</span>
						<span class="text-title-3 font-black text-white leading-none block">{{ pkg.coins }}</span>
						<span class="text-cap-s text-white/40 font-semibold uppercase mt-0.5 block">Coins</span>
					</div>
					<div class="w-full text-center py-2 px-3 mt-4 rounded-xl bg-black/40 border border-white/5 text-par-s font-bold text-amber-400">
						${{ pkg.price }}
					</div>
				</div>
			</div>
		</div>

		<!-- Confirm Bottom Actions -->
		<div class="shrink-0 pt-4 mb-safe-bottom">
			<button @click="goToPayment" :disabled="!selectedPackage" class="relative group w-full py-4 rounded-xl font-semibold text-white tracking-wide bg-brand-900 disabled:opacity-40 disabled:cursor-not-allowed hover:bg-brand-900/90 transition-all duration-300 shadow-xl shadow-brand-900/25 overflow-hidden">
				<div class="absolute inset-0 w-full h-full bg-gradient-to-r from-emerald-400 to-brand-900 opacity-0 group-hover:opacity-100 transition-opacity duration-300"></div>
				<span class="relative z-10">{{ selectedPackage ? `Checkout ($${selectedPackage.price})` : 'Select a Coins Pack' }}</span>
			</button>
		</div>

		<!-- Payment Screen Overlay Modal -->
		<Teleport to="body">
			<PaymentScreen v-if="paymentOpen" :packageData="selectedPackage" @success="onPaymentSuccess" @cancel="paymentOpen = false"></PaymentScreen>
		</Teleport>
	</div>
</template>

<script>
	import { defineComponent, ref, computed } from 'vue';
	import { useRouter } from 'vue-router';
	import { useAuthStore } from '@M/store/auth/auth.store.js';

	import PaymentScreen from './parts/PaymentScreen.vue';

	export default defineComponent({
		name: 'AddCoinScreen',
		setup() {
			const authStore = useAuthStore();
			const router = useRouter();
			const selectedPackage = ref(null);
			const paymentOpen = ref(false);

			const packages = [
				{ coins: 100, price: '1.99', emoji: '🪙', isPopular: false },
				{ coins: 500, price: '8.99', emoji: '💰', isPopular: true },
				{ coins: 1200, price: '19.99', emoji: '💳', isPopular: false },
				{ coins: 3000, price: '45.00', emoji: '🏆', isPopular: false }
			];

			const walletBalance = computed(() => {
				if (authStore.userData?.wallet?.balance !== undefined) {
					return parseFloat(authStore.userData.wallet.balance);
				}
				return 980;
			});

			const selectPackage = (pkg) => {
				selectedPackage.value = pkg;
			};

			const goToPayment = () => {
				if (!selectedPackage.value) return;
				paymentOpen.value = true;
			};

			const onPaymentSuccess = (addedCoins) => {
				paymentOpen.value = false;
				selectedPackage.value = null;
			};

			const goBack = () => {
				router.push({ name: 'wallet_index' });
			};

			return {
				packages,
				selectedPackage,
				walletBalance,
				paymentOpen,
				selectPackage,
				goToPayment,
				onPaymentSuccess,
				goBack
			};
		},
		components: {
			PaymentScreen
		}
	});
</script>

<style scoped>
	.bg-radial-dark {
		background: radial-gradient(circle at center, #111827 0%, #05070f 100%);
	}
</style>
