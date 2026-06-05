<template>
	<div class="fixed inset-0 z-50 flex items-center justify-center p-6 bg-black/75 backdrop-blur-sm animate-fade-in" @click.self="$emit('cancel')">
		<!-- Central Modal Card -->
		<div class="w-full max-w-sm rounded-2xl border border-white/10 bg-slate-900/90 backdrop-blur-xl p-6 shadow-2xl animate-scale-in text-center">
			<!-- Icon Header -->
			<div class="mx-auto size-14 mb-4 rounded-full bg-brand-900/10 border border-brand-900/25 flex items-center justify-center text-brand-900 shadow-inner">
				<SvgIcon :name="actionType === 'subscribe' ? 'users-01' : 'lock-01'" class="size-6"></SvgIcon>
			</div>

			<h3 class="text-title-3 font-bold text-white mb-2">
				{{ actionType === 'subscribe' ? 'Confirm Subscription' : 'Confirm Unlock' }}
			</h3>
			
			<p class="text-par-s text-white/60 font-light mb-6 px-2">
				<span v-if="actionType === 'subscribe'">
					Subscribe to <span class="font-semibold text-white/90">@{{ creatorName }}</span>'s Fan Club for <span class="font-bold text-brand-900">{{ price }} coins</span> / month?
				</span>
				<span v-else>
					Unlock this premium exclusive post by <span class="font-semibold text-white/90">@{{ creatorName }}</span> for a one-time fee of <span class="font-bold text-brand-900">{{ price }} coins</span>?
				</span>
			</p>

			<!-- Coin Balance Status Area -->
			<div class="mb-6 p-4 rounded-xl border border-white/5 bg-black/30 flex items-center justify-between text-left">
				<div>
					<span class="block text-cap-s text-white/40 uppercase font-semibold">Your Wallet Balance</span>
					<span class="text-par-m font-bold text-white flex items-center gap-1">
						🪙 {{ walletBalance }} Coins
					</span>
				</div>
				<div v-if="hasInsufficientFunds" class="text-right">
					<span class="block text-cap-s text-red-500 font-semibold uppercase">Shortfall</span>
					<span class="text-par-s font-bold text-red-400">-{{ price - walletBalance }} Coins</span>
				</div>
			</div>

			<!-- Form Actions -->
			<div class="flex flex-col gap-3">
				<template v-if="hasInsufficientFunds">
					<p class="text-cap-s text-red-400 font-medium mb-1">Insufficient coins. Please purchase coins to continue.</p>
					<button @click="goToBuyCoins" class="w-full py-3.5 rounded-xl font-semibold text-white bg-amber-500 hover:bg-amber-600 shadow-lg shadow-amber-500/20 transition-all">
						Buy Coins Pack
					</button>
				</template>
				<template v-else>
					<button @click="confirmPurchase" class="relative group w-full py-3.5 rounded-xl font-semibold text-white bg-brand-900 hover:bg-brand-900/90 transition-all shadow-lg shadow-brand-900/20 overflow-hidden">
						<span class="relative z-10">Confirm & Continue</span>
					</button>
				</template>
				<button @click="$emit('cancel')" class="w-full py-3.5 rounded-xl font-semibold border border-white/10 text-white/70 bg-white/5 hover:bg-white/10 hover:text-white transition-all">
					Cancel
				</button>
			</div>
		</div>
	</div>
</template>

<script>
	import { defineComponent, computed } from 'vue';
	import { useRouter } from 'vue-router';
	import { useAuthStore } from '@M/store/auth/auth.store.js';

	export default defineComponent({
		name: 'ConfirmationDialog',
		props: {
			actionType: {
				type: String,
				default: 'unlock' // 'unlock' or 'subscribe'
			},
			creatorName: {
				type: String,
				default: 'creator'
			},
			price: {
				type: Number,
				default: 0
			}
		},
		emits: ['confirm', 'cancel'],
		setup(props, { emit }) {
			const authStore = useAuthStore();
			const router = useRouter();

			// Access dynamic user wallet balance from store (or mock)
			const walletBalance = computed(() => {
				if (authStore.userData?.wallet?.balance !== undefined) {
					return parseFloat(authStore.userData.wallet.balance);
				}
				return 980; // Standard fallback mock balance
			});

			const hasInsufficientFunds = computed(() => {
				return walletBalance.value < props.price;
			});

			const confirmPurchase = () => {
				// Deduct the coins from the user's wallet
				if (authStore.userData?.wallet?.balance !== undefined) {
					authStore.userData.wallet.balance = (walletBalance.value - props.price).toFixed(2);
				}
				emit('confirm');
			};

			const goToBuyCoins = () => {
				emit('cancel');
				router.push({ name: 'add_coins_screen' });
			};

			return {
				walletBalance,
				hasInsufficientFunds,
				confirmPurchase,
				goToBuyCoins
			};
		}
	});
</script>

<style scoped>
	@keyframes fadeIn {
		from { opacity: 0; }
		to { opacity: 1; }
	}
	@keyframes scaleIn {
		from { opacity: 0; transform: scale(0.92); }
		to { opacity: 1; transform: scale(1); }
	}
	.animate-fade-in {
		animation: fadeIn 0.2s ease-out forwards;
	}
	.animate-scale-in {
		animation: scaleIn 0.3s cubic-bezier(0.16, 1, 0.3, 1) forwards;
	}
</style>
