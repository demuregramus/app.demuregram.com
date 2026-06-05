<template>
	<div class="fixed inset-0 z-50 flex items-end justify-center bg-black/60 backdrop-blur-xs animate-fade-in" @click.self="$emit('close')">
		<!-- Bottom Drawer Card -->
		<div class="relative w-full max-w-md rounded-t-3xl border-t border-white/10 bg-slate-900/90 backdrop-blur-2xl flex flex-col overflow-hidden animate-slide-up">
			<!-- Canvas overlay for sparkling particle explosion -->
			<canvas ref="canvas" class="absolute inset-0 size-full pointer-events-none z-30"></canvas>

			<!-- Handle Bar -->
			<div class="flex justify-center py-3">
				<div class="w-12 h-1.5 rounded-full bg-white/20"></div>
			</div>

			<!-- Title Row -->
			<div class="flex items-center justify-between px-6 pb-4 border-b border-white/5">
				<div>
					<h3 class="text-title-3 font-semibold text-white">Send Premium Gift</h3>
					<p class="text-cap-s text-white/50">Support @{{ creatorName }} with virtual coins</p>
				</div>
				<button @click="$emit('close')" class="p-1 rounded-full bg-white/5 hover:bg-white/10 text-white/60 transition-colors">
					<SvgIcon name="close" class="size-5"></SvgIcon>
				</button>
			</div>

			<!-- Grid of Gifts -->
			<div class="p-6 overflow-y-auto max-h-[45vh] grid grid-cols-3 gap-3">
				<div v-for="g in gifts" :key="g.name" @click="selectGift(g)" class="relative p-4 rounded-xl border flex flex-col items-center justify-center cursor-pointer transition-all duration-300 group hover:scale-105" :class="selectedGift?.name === g.name ? 'border-brand-900 bg-brand-900/10' : 'border-white/5 bg-white/5 hover:bg-white/10'">
					<span class="text-3xl mb-2 filter drop-shadow-md transform group-hover:rotate-12 transition-transform duration-300">{{ g.emoji }}</span>
					<span class="text-par-s font-bold text-white mb-0.5">{{ g.name }}</span>
					<span class="text-cap-s text-amber-400 font-semibold">🪙 {{ g.price }}</span>
				</div>
			</div>

			<!-- User wallet status & send control -->
			<div class="shrink-0 p-6 border-t border-white/5 bg-black/40 mb-safe-bottom">
				<div class="flex items-center justify-between mb-4">
					<div class="flex items-center gap-1.5">
						<span class="text-par-s text-white/60">Your Balance:</span>
						<span class="text-par-m font-bold text-amber-400 flex items-center">🪙 {{ walletBalance }}</span>
					</div>
					<button @click="goToAddCoins" class="text-cap-s text-brand-900 font-bold uppercase tracking-wider hover:text-emerald-400 transition-colors">
						Top Up +
					</button>
				</div>

				<button @click="sendGift" :disabled="!selectedGift" class="relative group w-full py-4 rounded-xl font-semibold text-white tracking-wide bg-brand-900 disabled:opacity-40 disabled:cursor-not-allowed hover:bg-brand-900/90 transition-all duration-300 shadow-xl shadow-brand-900/25 overflow-hidden">
					<div class="absolute inset-0 w-full h-full bg-gradient-to-r from-emerald-400 to-brand-900 opacity-0 group-hover:opacity-100 transition-opacity duration-300"></div>
					<span class="relative z-10">{{ selectedGift ? `Send ${selectedGift.name} (${selectedGift.price} Coins)` : 'Select a Gift to Send' }}</span>
				</button>
			</div>
		</div>
	</div>
</template>

<script>
	import { defineComponent, ref, reactive, computed } from 'vue';
	import { useRouter } from 'vue-router';
	import { useAuthStore } from '@M/store/auth/auth.store.js';

	export default defineComponent({
		name: 'SendGiftSheet',
		props: {
			creatorName: {
				type: String,
				default: 'creator'
			}
		},
		emits: ['close'],
		setup(props, { emit }) {
			const authStore = useAuthStore();
			const router = useRouter();
			const canvas = ref(null);
			const selectedGift = ref(null);

			const gifts = reactive([
				{ name: 'Red Rose', emoji: '🌹', price: 5 },
				{ name: 'Diamond Heart', emoji: '💖', price: 15 },
				{ name: 'Lucky Gem', emoji: '💎', price: 50 },
				{ name: 'Elite Crown', emoji: '👑', price: 200 },
				{ name: 'Space Rocket', emoji: '🚀', price: 500 }
			]);

			const walletBalance = computed(() => {
				if (authStore.userData?.wallet?.balance !== undefined) {
					return parseFloat(authStore.userData.wallet.balance);
				}
				return 980;
			});

			const selectGift = (g) => {
				selectedGift.value = g;
			};

			const goToAddCoins = () => {
				emit('close');
				router.push({ name: 'add_coins_screen' });
			};

			// Particle sparks simulation
			const runExplosion = () => {
				const ctx = canvas.value.getContext('2d');
				const width = (canvas.value.width = canvas.value.offsetWidth);
				const height = (canvas.value.height = canvas.value.offsetHeight);
				
				const particles = [];
				for (let i = 0; i < 40; i++) {
					particles.push({
						x: width / 2,
						y: height / 2 + 50,
						vx: (Math.random() - 0.5) * 8,
						vy: (Math.random() - 0.8) * 8 - 4,
						size: Math.random() * 4 + 2,
						color: selectedGift.value.price >= 200 ? '#f59e0b' : '#10b981',
						alpha: 1
					});
				}

				const animate = () => {
					ctx.clearRect(0, 0, width, height);
					let active = false;
					particles.forEach((p) => {
						p.x += p.vx;
						p.y += p.vy;
						p.vy += 0.15; // Gravity
						p.alpha -= 0.02;
						if (p.alpha > 0) {
							active = true;
							ctx.save();
							ctx.globalAlpha = p.alpha;
							ctx.fillStyle = p.color;
							ctx.beginPath();
							ctx.arc(p.x, p.y, p.size, 0, Math.PI * 2);
							ctx.fill();
							ctx.restore();
						}
					});
					if (active) requestAnimationFrame(animate);
				};
				animate();
			};

			const sendGift = () => {
				if (!selectedGift.value) return;

				if (walletBalance.value < selectedGift.value.price) {
					toastError('Insufficient coin balance. Please top up your wallet first.');
					return;
				}

				// Deduct coins from user balance
				if (authStore.userData?.wallet?.balance !== undefined) {
					authStore.userData.wallet.balance = (walletBalance.value - selectedGift.value.price).toFixed(2);
				}

				// Run explosion effect
				runExplosion();

				toastSuccess(`Success! Sent ${selectedGift.value.emoji} ${selectedGift.value.name} to @${props.creatorName}`);

				setTimeout(() => {
					emit('close');
				}, 1200);
			};

			return {
				canvas,
				gifts,
				selectedGift,
				walletBalance,
				selectGift,
				goToAddCoins,
				sendGift
			};
		}
	});
</script>

<style scoped>
	@keyframes fadeIn {
		from { opacity: 0; }
		to { opacity: 1; }
	}
	@keyframes slideUp {
		from { transform: translateY(100%); }
		to { transform: translateY(0); }
	}
	.animate-fade-in {
		animation: fadeIn 0.3s ease-out forwards;
	}
	.animate-slide-up {
		animation: slideUp 0.4s cubic-bezier(0.16, 1, 0.3, 1) forwards;
	}
</style>
