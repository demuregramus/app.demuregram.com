<template>
	<div class="fixed inset-0 z-50 flex items-end justify-center bg-black/60 backdrop-blur-xs animate-fade-in" @click.self="$emit('close')">
		<!-- Main Option Sheet Panel -->
		<div class="relative w-full max-w-md rounded-t-3xl border-t border-white/10 bg-slate-900/90 backdrop-blur-2xl flex flex-col overflow-hidden animate-slide-up">
			<!-- Handle Bar -->
			<div class="flex justify-center py-3">
				<div class="w-12 h-1.5 rounded-full bg-white/20"></div>
			</div>

			<!-- Options Grid list -->
			<div class="p-6 flex flex-col gap-2.5 mb-safe-bottom">
				<div v-for="item in menuItems" :key="item.label" @click="handleItemClick(item)" class="w-full p-4 rounded-xl border border-white/5 bg-white/5 backdrop-blur-md flex items-center justify-between cursor-pointer transition-colors duration-200 hover:bg-white/10 group">
					<div class="flex items-center gap-3">
						<span class="text-xl group-hover:scale-110 transition-transform duration-300">{{ item.icon }}</span>
						<span class="text-par-m font-semibold text-white/90">{{ item.label }}</span>
					</div>
					<SvgIcon name="chevron-right" class="size-4 text-white/40 group-hover:text-white transition-colors"></SvgIcon>
				</div>
			</div>
		</div>
	</div>
</template>

<script>
	import { defineComponent } from 'vue';
	import { useRouter } from 'vue-router';
	import { colibriEventBus } from '@/kernel/events/bus/index.js';

	export default defineComponent({
		name: 'OptionsSheet',
		emits: ['close'],
		setup(props, { emit }) {
			const router = useRouter();

			const menuItems = [
				{ label: 'Edit Profile', icon: '👤', routeName: 'profile_edit_screen' },
				{ label: 'Buy Coins', icon: '🪙', routeName: 'add_coins_screen' },
				{ label: 'Settings', icon: '⚙️', routeName: 'settings_navigator' },
				{ label: 'Terms & Conditions', icon: '📄', routeName: 'settings_terms_screen' },
				{ label: 'Help & Support', icon: '❓', routeName: 'settings_help_screen' },
				{ label: 'Change Language', icon: '🌐', routeName: 'settings_language_screen' },
				{ label: 'Logout', icon: '🚪', action: 'logout' }
			];

			const handleItemClick = (item) => {
				emit('close');
				if (item.routeName) {
					router.push({ name: item.routeName });
				} else if (item.action === 'logout') {
					colibriEventBus.emit('auth:logout');
				}
			};

			return {
				menuItems,
				handleItemClick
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
