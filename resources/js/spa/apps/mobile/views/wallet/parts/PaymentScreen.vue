<template>
	<div class="fixed inset-0 z-50 bg-radial-dark text-white p-6 flex flex-col justify-between animate-fade-in">
		<!-- Canvas overlay for successful payment animations -->
		<Teleport to="body">
			<CoinAddedScreen v-if="successOpen" :coins="packageData.coins" @close="closeAllSuccess"></CoinAddedScreen>
		</Teleport>

		<!-- Top Header -->
		<div class="flex items-center gap-4 mb-6 shrink-0">
			<button @click="$emit('cancel')" class="size-10 rounded-full border border-white/10 bg-white/5 backdrop-blur-md flex items-center justify-center text-white/80 hover:text-white transition-all">
				<SvgIcon name="chevron-left" class="size-5"></SvgIcon>
			</button>
			<h2 class="text-title-2 font-bold tracking-tight">Payment Methods</h2>
		</div>

		<!-- Payment Contents -->
		<div class="flex-1 overflow-y-auto pr-1">
			<!-- Order Details Summary box -->
			<div class="mb-6 p-4 rounded-xl border border-white/5 bg-black/40 flex items-center justify-between">
				<div>
					<span class="block text-cap-s text-white/40 uppercase font-semibold">Selected Item</span>
					<span class="text-par-m font-bold text-white mt-1">{{ packageData.coins }} Coins Bundle</span>
				</div>
				<div class="text-right">
					<span class="block text-cap-s text-white/40 uppercase font-semibold">Price</span>
					<span class="text-title-3 font-black text-brand-900 mt-1">${{ packageData.price }}</span>
				</div>
			</div>

			<!-- Select Method List -->
			<div class="flex flex-col gap-3 mb-6">
				<div v-for="method in methods" :key="method.id" @click="selectMethod(method)" class="p-4 rounded-xl border flex items-center justify-between cursor-pointer transition-all duration-200" :class="selectedMethod?.id === method.id ? 'border-brand-900 bg-brand-900/10' : 'border-white/5 bg-white/5 hover:bg-white/10'">
					<div class="flex items-center gap-3">
						<span class="text-2xl">{{ method.logo }}</span>
						<div class="flex flex-col">
							<span class="text-par-s font-semibold text-white">{{ method.name }}</span>
							<span class="text-cap-s text-white/40">{{ method.subtitle }}</span>
						</div>
					</div>
					<!-- Custom Radio Checked Button Indicator -->
					<div class="size-5 rounded-full border flex items-center justify-center transition-all" :class="selectedMethod?.id === method.id ? 'border-brand-900 bg-brand-900' : 'border-white/20 bg-transparent'">
						<div v-if="selectedMethod?.id === method.id" class="size-2 rounded-full bg-white"></div>
					</div>
				</div>
			</div>

			<!-- Mock Card Form Block (if credit card is chosen) -->
			<transition name="fade-slide">
				<div v-if="selectedMethod?.id === 'stripe'" class="p-5 rounded-xl border border-white/10 bg-white/5 backdrop-blur-md flex flex-col gap-3 animate-fade-in">
					<span class="text-cap-s font-bold text-white/70 uppercase tracking-wider">Card Details</span>
					
					<div class="flex flex-col gap-3">
						<!-- Card Number -->
						<div class="bg-black/30 border border-white/10 rounded-xl px-4 py-2.5 focus-within:border-brand-900 transition-all duration-300">
							<label class="block text-[10px] text-white/40 uppercase font-bold mb-0.5">Card Number</label>
							<input type="text" v-model="cardForm.number" @input="formatCardNumber" placeholder="4111 2222 3333 4444" class="w-full bg-transparent border-0 outline-hidden text-par-s text-white font-medium placeholder:text-white/20" />
						</div>

						<!-- Expiry & CVC Row -->
						<div class="grid grid-cols-2 gap-3">
							<div class="bg-black/30 border border-white/10 rounded-xl px-4 py-2.5 focus-within:border-brand-900 transition-all duration-300">
								<label class="block text-[10px] text-white/40 uppercase font-bold mb-0.5">Expiry Date</label>
								<input type="text" v-model="cardForm.expiry" @input="formatExpiry" placeholder="MM/YY" class="w-full bg-transparent border-0 outline-hidden text-par-s text-white font-medium placeholder:text-white/20" />
							</div>
							<div class="bg-black/30 border border-white/10 rounded-xl px-4 py-2.5 focus-within:border-brand-900 transition-all duration-300">
								<label class="block text-[10px] text-white/40 uppercase font-bold mb-0.5">CVC / CVV</label>
								<input type="text" v-model="cardForm.cvc" maxlength="3" placeholder="123" class="w-full bg-transparent border-0 outline-hidden text-par-s text-white font-medium placeholder:text-white/20" />
							</div>
						</div>
					</div>
				</div>
			</transition>
		</div>

		<!-- Confirm Bottom CTA -->
		<div class="shrink-0 pt-4 mb-safe-bottom">
			<button @click="processPayment" :disabled="!selectedMethod || isProcessing" class="relative group w-full py-4 rounded-xl font-semibold text-white tracking-wide bg-brand-900 disabled:opacity-40 disabled:cursor-not-allowed hover:bg-brand-900/90 transition-all duration-300 shadow-xl shadow-brand-900/25 overflow-hidden">
				<div class="absolute inset-0 w-full h-full bg-gradient-to-r from-emerald-400 to-brand-900 opacity-0 group-hover:opacity-100 transition-opacity duration-300"></div>
				<span class="relative z-10 flex items-center justify-center gap-2">
					<PrimarySpinAnimation v-if="isProcessing" class="size-4"></PrimarySpinAnimation>
					<span>{{ isProcessing ? 'Processing Transaction...' : `Pay $${packageData.price} Securely` }}</span>
				</span>
			</button>
		</div>
	</div>
</template>

<script>
	import { defineComponent, ref, reactive } from 'vue';
	import { useAuthStore } from '@M/store/auth/auth.store.js';

	import CoinAddedScreen from './CoinAddedScreen.vue';

	export default defineComponent({
		name: 'PaymentScreen',
		props: {
			packageData: {
				type: Object,
				required: true
			}
		},
		emits: ['success', 'cancel'],
		setup(props, { emit }) {
			const authStore = useAuthStore();
			const selectedMethod = ref(null);
			const isProcessing = ref(false);
			const successOpen = ref(false);

			const cardForm = reactive({
				number: '',
				expiry: '',
				cvc: ''
			});

			const methods = [
				{ id: 'stripe', name: 'Credit Card / Stripe', subtitle: 'Stripe Secure Core Checkout', logo: '💳' },
				{ id: 'paypal', name: 'PayPal Gateway', subtitle: 'Pay with PayPal balance/bank', logo: '🅿️' },
				{ id: 'apple', name: 'Apple Pay', subtitle: 'Instant iOS biometrics auth', logo: '🍎' }
			];

			const selectMethod = (m) => {
				selectedMethod.value = m;
			};

			const formatCardNumber = () => {
				cardForm.number = cardForm.number.replace(/\s?/g, '').replace(/(\d{4})/g, '$1 ').trim();
			};

			const formatExpiry = () => {
				cardForm.expiry = cardForm.expiry.replace(/\D/g, '').replace(/(\d{2})(\d{0,2})/, '$1/$2').substring(0, 5);
			};

			const processPayment = () => {
				isProcessing.value = true;

				setTimeout(() => {
					// Simulate successful wallet crediting in SQLite or local auth store
					if (authStore.userData?.wallet?.balance !== undefined) {
						const current = parseFloat(authStore.userData.wallet.balance);
						authStore.userData.wallet.balance = (current + props.packageData.coins).toFixed(2);
					}

					isProcessing.value = false;
					successOpen.value = true;
				}, 1500);
			};

			const closeAllSuccess = () => {
				successOpen.value = false;
				emit('success', props.packageData.coins);
			};

			return {
				methods,
				selectedMethod,
				isProcessing,
				successOpen,
				cardForm,
				selectMethod,
				formatCardNumber,
				formatExpiry,
				processPayment,
				closeAllSuccess
			};
		},
		components: {
			CoinAddedScreen
		}
	});
</script>

<style scoped>
	.bg-radial-dark {
		background: radial-gradient(circle at center, #111827 0%, #05070f 100%);
	}
	@keyframes fadeIn {
		from { opacity: 0; }
		to { opacity: 1; }
	}
	.animate-fade-in {
		animation: fadeIn 0.3s ease-out forwards;
	}
	.fade-slide-enter-active, .fade-slide-leave-active {
		transition: all 0.3s ease;
	}
	.fade-slide-enter-from { opacity: 0; transform: translateY(-5px); }
	.fade-slide-leave-to { opacity: 0; transform: translateY(-5px); }
</style>
