<template>
	<div class="fixed inset-0 z-50 bg-radial-dark text-white p-6 flex flex-col justify-between items-center animate-fade-in">
		<!-- Canvas for confetti shower -->
		<canvas ref="canvas" class="absolute inset-0 size-full pointer-events-none z-10"></canvas>

		<!-- Dummy top spacing to push content down -->
		<div></div>

		<!-- Central Success Content Card -->
		<div class="flex flex-col items-center justify-center max-w-sm w-full p-8 rounded-2xl border border-white/10 bg-white/5 backdrop-blur-xl shadow-2xl z-20 text-center animate-scale-up">
			<!-- Glowing Success Circle Checkmark -->
			<div class="size-20 mb-6 rounded-full bg-brand-900/10 border-2 border-brand-900 flex items-center justify-center text-brand-900 shadow-lg shadow-brand-900/20 animate-pulse-slow">
				<SvgIcon name="check" class="size-10 stroke-3"></SvgIcon>
			</div>

			<h1 class="text-title-1 font-bold text-white tracking-tight mb-2">
				Transaction Approved
			</h1>
			<p class="text-par-m text-white/50 font-light mb-6 px-4">
				Successfully added <span class="font-extrabold text-amber-400">🪙 {{ coins }} Coins</span> to your Demure Wallet balance.
			</p>

			<!-- Coin indicators badge layout -->
			<div class="py-2.5 px-4 bg-black/40 border border-white/5 rounded-full text-par-s font-semibold text-amber-400 flex items-center gap-1.5 shadow-inner">
				🪙 Total Top-Up Confirmed
			</div>
		</div>

		<!-- Bottom Done Button -->
		<div class="w-full max-w-sm z-20 mb-safe-bottom">
			<button @click="$emit('close')" class="relative group w-full py-4 rounded-xl font-semibold text-white tracking-wide bg-brand-900 hover:bg-brand-900/90 transition-all duration-300 shadow-xl shadow-brand-900/25 overflow-hidden">
				<div class="absolute inset-0 w-full h-full bg-gradient-to-r from-emerald-400 to-brand-900 opacity-0 group-hover:opacity-100 transition-opacity duration-300"></div>
				<span class="relative z-10">Done</span>
			</button>
		</div>
	</div>
</template>

<script>
	import { defineComponent, ref, onMounted } from 'vue';

	export default defineComponent({
		name: 'CoinAddedScreen',
		props: {
			coins: {
				type: Number,
				default: 500
			}
		},
		emits: ['close'],
		setup() {
			const canvas = ref(null);

			const startConfetti = () => {
				const ctx = canvas.value.getContext('2d');
				const width = (canvas.value.width = canvas.value.offsetWidth);
				const height = (canvas.value.height = canvas.value.offsetHeight);

				const colors = ['#10b981', '#6ee7b7', '#f59e0b', '#3b82f6', '#ec4899'];
				const confetti = [];

				for (let i = 0; i < 60; i++) {
					confetti.push({
						x: Math.random() * width,
						y: Math.random() * -height - 20,
						vx: (Math.random() - 0.5) * 4,
						vy: Math.random() * 5 + 3,
						size: Math.random() * 5 + 4,
						color: colors[Math.floor(Math.random() * colors.length)],
						rotation: Math.random() * Math.PI,
						rotationSpeed: (Math.random() - 0.5) * 0.1
					});
				}

				const animate = () => {
					ctx.clearRect(0, 0, width, height);
					let active = false;

					confetti.forEach((c) => {
						c.x += c.vx;
						c.y += c.vy;
						c.rotation += c.rotationSpeed;

						if (c.y < height) {
							active = true;
							ctx.save();
							ctx.translate(c.x, c.y);
							ctx.rotate(c.rotation);
							ctx.fillStyle = c.color;
							ctx.fillRect(-c.size / 2, -c.size / 2, c.size, c.size);
							ctx.restore();
						}
					});

					if (active) requestAnimationFrame(animate);
				};

				animate();
			};

			onMounted(() => {
				startConfetti();
			});

			return {
				canvas
			};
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
	@keyframes scaleUp {
		from { opacity: 0; transform: scale(0.9); }
		to { opacity: 1; transform: scale(1); }
	}
	.animate-fade-in {
		animation: fadeIn 0.3s ease-out forwards;
	}
	.animate-scale-up {
		animation: scaleUp 0.4s cubic-bezier(0.16, 1, 0.3, 1) forwards;
	}
	.animate-pulse-slow {
		animation: pulse 2.5s infinite;
	}
	@keyframes pulse {
		0%, 100% { transform: scale(1); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.4); }
		50% { transform: scale(1.05); box-shadow: 0 0 15px 5px rgba(16, 185, 129, 0.2); }
	}
</style>
