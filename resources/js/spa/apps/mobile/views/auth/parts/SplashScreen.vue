<template>
	<div class="relative flex flex-col items-center justify-between min-h-screen px-6 py-12 bg-radial-dark overflow-hidden">
		<!-- Pulsing Emerald BG Glows -->
		<div class="absolute top-1/4 left-1/2 -translate-x-1/2 -translate-y-1/2 w-72 h-72 bg-brand-900/20 rounded-full filter blur-3xl animate-pulse"></div>
		<div class="absolute bottom-1/4 left-1/3 w-60 h-60 bg-emerald-500/10 rounded-full filter blur-3xl animate-pulse duration-4000"></div>

		<!-- Header -->
		<div class="w-full text-center mt-8 z-10">
			<span class="text-cap-s font-semibold tracking-widest text-brand-900 uppercase">Premium Creator Social</span>
		</div>

		<!-- Central Branding Card -->
		<div class="flex flex-col items-center justify-center max-w-sm w-full p-8 rounded-2xl border border-white/10 bg-white/5 backdrop-blur-xl shadow-2xl z-10 text-center animate-fade-in">
			<!-- Logo Icon -->
			<div class="size-20 mb-6 bg-gradient-to-tr from-brand-900 to-emerald-400 p-0.5 rounded-2xl shadow-lg shadow-brand-900/30">
				<div class="size-full bg-black/90 rounded-2xl flex items-center justify-center font-bold text-title-1 text-white">D</div>
			</div>
			
			<h1 class="text-title-1 font-bold text-white tracking-tight mb-2">
				DEMURE
			</h1>
			<p class="text-par-m text-white/60 font-light mb-6 px-4">
				Step into a premium universe of elite creators, exclusive stories, and monetized connections.
			</p>
			
			<!-- Animated Glass Indicators -->
			<div class="flex gap-1.5 mb-2 justify-center">
				<div class="w-6 h-1.5 rounded-full bg-brand-900"></div>
				<div class="w-1.5 h-1.5 rounded-full bg-white/20"></div>
				<div class="w-1.5 h-1.5 rounded-full bg-white/20"></div>
				<div class="w-1.5 h-1.5 rounded-full bg-white/20"></div>
			</div>
		</div>

		<!-- Bottom CTA -->
		<div class="w-full max-w-sm z-10 flex flex-col gap-4">
			<button @click="$emit('next')" class="relative group w-full py-4 rounded-xl font-semibold text-white tracking-wide bg-brand-900 hover:bg-brand-900/90 transition-all duration-300 shadow-xl shadow-brand-900/25 overflow-hidden">
				<div class="absolute inset-0 w-full h-full bg-gradient-to-r from-emerald-400 to-brand-900 opacity-0 group-hover:opacity-100 transition-opacity duration-300"></div>
				<span class="relative z-10">Enter Demure</span>
			</button>
			<p class="text-cap-s text-center text-white/40">
				By continuing, you agree to our Terms of Service & Privacy Policy.
			</p>
		</div>
	</div>
</template>

<script>
	import { defineComponent } from 'vue';

	export default defineComponent({
		name: 'SplashScreen',
		emits: ['next']
	});
</script>

<style scoped>
	.bg-radial-dark {
		background: radial-gradient(circle at center, #111827 0%, #05070f 100%);
	}
	@keyframes fadeIn {
		from { opacity: 0; transform: translateY(10px); }
		to { opacity: 1; transform: translateY(0); }
	}
	.animate-fade-in {
		animation: fadeIn 0.8s ease-out forwards;
	}
</style>
