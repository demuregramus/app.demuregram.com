<template>
	<div class="min-h-screen bg-radial-dark text-white p-6 flex flex-col justify-between">
		<!-- Navigation Header -->
		<div class="flex items-center gap-4 mb-6 shrink-0">
			<button @click="goBack" class="size-10 rounded-full border border-white/10 bg-white/5 backdrop-blur-md flex items-center justify-center text-white/80 hover:text-white transition-all">
				<SvgIcon name="chevron-left" class="size-5"></SvgIcon>
			</button>
			<h2 class="text-title-2 font-bold tracking-tight">Select Language</h2>
		</div>

		<!-- Language list grid -->
		<div class="flex-1 overflow-y-auto pr-1 flex flex-col gap-3">
			<div v-for="lang in languages" :key="lang.code" @click="selectLanguage(lang)" class="p-4 rounded-xl border flex items-center justify-between cursor-pointer transition-all duration-200" :class="activeLang === lang.code ? 'border-brand-900 bg-brand-900/10' : 'border-white/5 bg-white/5 hover:bg-white/10'">
				<div class="flex items-center gap-3">
					<span class="text-2xl">{{ lang.flag }}</span>
					<span class="text-par-m font-semibold text-white/95">{{ lang.name }}</span>
				</div>
				<!-- Checked indicator dot -->
				<div class="size-5 rounded-full border flex items-center justify-center transition-all" :class="activeLang === lang.code ? 'border-brand-900 bg-brand-900' : 'border-white/20'">
					<div v-if="activeLang === lang.code" class="size-2 rounded-full bg-white"></div>
				</div>
			</div>
		</div>
	</div>
</template>

<script>
	import { defineComponent, ref } from 'vue';
	import { useRouter } from 'vue-router';

	export default defineComponent({
		name: 'LanguageSettings',
		setup() {
			const router = useRouter();
			const activeLang = ref('en');

			const languages = [
				{ name: 'English (US)', code: 'en', flag: '🇺🇸' },
				{ name: 'Español', code: 'es', flag: '🇪🇸' },
				{ name: 'Français', code: 'fr', flag: '🇫🇷' },
				{ name: 'Deutsch', code: 'de', flag: '🇩🇪' },
				{ name: 'العربية', code: 'ar', flag: '🇦🇪' }
			];

			const selectLanguage = (lang) => {
				activeLang.value = lang.code;
				toastSuccess(`Language successfully changed to ${lang.name}!`);
			};

			const goBack = () => {
				router.go(-1);
			};

			return {
				activeLang,
				languages,
				selectLanguage,
				goBack
			};
		}
	});
</script>

<style scoped>
	.bg-radial-dark {
		background: radial-gradient(circle at center, #111827 0%, #05070f 100%);
	}
</style>