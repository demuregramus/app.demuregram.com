<template>
	<div class="relative flex flex-col items-center justify-between min-h-screen px-6 py-12 bg-radial-dark overflow-hidden">
		<!-- Header / Title -->
		<div class="w-full max-w-sm z-10 text-center mt-4">
			<h2 class="text-title-2 font-bold text-white mb-1">
				Create Your Account
			</h2>
			<p class="text-par-s text-white/50 font-light">
				Set up your profile to start exploring Demure.
			</p>
		</div>

		<!-- Central Profile Setup Card -->
		<div class="flex flex-col max-w-sm w-full p-8 rounded-2xl border border-white/10 bg-white/5 backdrop-blur-xl shadow-2xl z-10 animate-slide-in">
			<!-- Profile Avatar Upload Block -->
			<div class="flex flex-col items-center mb-6">
				<div class="relative group cursor-pointer" @click="triggerAvatarSelect">
					<div class="size-24 rounded-full overflow-hidden border-2 border-brand-900 bg-black/40 flex items-center justify-center shadow-lg transition-transform hover:scale-105 duration-300">
						<img v-if="avatarUrl" :src="avatarUrl" class="size-full object-cover" />
						<div v-else class="flex flex-col items-center text-white/40">
							<SvgIcon name="camera-01" class="size-8 mb-1"></SvgIcon>
							<span class="text-cap-s font-medium">Add Photo</span>
						</div>
					</div>
					<!-- Edit Icon Overlay -->
					<div class="absolute bottom-0 right-0 size-8 rounded-full bg-brand-900 text-white flex items-center justify-center border border-black shadow-md">
						<SvgIcon name="edit-01" class="size-4"></SvgIcon>
					</div>
					<input type="file" ref="fileInput" accept="image/*" @change="onAvatarChange" class="hidden" />
				</div>
			</div>

			<!-- Input Fields Form -->
			<div class="flex flex-col gap-4 mb-6">
				<!-- Display Name -->
				<div>
					<label class="block text-cap-s text-white/40 mb-1.5 uppercase tracking-wider font-semibold">Full Name</label>
					<input type="text" v-model="form.name" placeholder="Lisa Williamson" class="w-full py-3 px-4 rounded-xl border border-white/10 bg-black/20 text-white text-par-m focus:border-brand-900 focus:outline-none transition-all duration-300" />
				</div>

				<!-- Username -->
				<div>
					<label class="block text-cap-s text-white/40 mb-1.5 uppercase tracking-wider font-semibold">Username</label>
					<div class="relative flex items-center bg-black/20 border border-white/10 rounded-xl px-4 py-1 focus-within:border-brand-900 transition-all duration-300">
						<span class="text-par-m text-white/40 mr-1 font-semibold">@</span>
						<input type="text" v-model="form.username" @input="cleanUsername" placeholder="lisawilliamson1" class="flex-1 bg-transparent border-0 outline-hidden py-3 text-white text-par-m" />
					</div>
					<p v-if="error" class="text-cap-s text-red-500 mt-2 font-medium">{{ error }}</p>
				</div>

				<!-- Short Bio -->
				<div>
					<label class="block text-cap-s text-white/40 mb-1.5 uppercase tracking-wider font-semibold">Bio</label>
					<textarea v-model="form.bio" rows="3" placeholder="Adult Star. Model. Dreamer. ✨" class="w-full py-3 px-4 rounded-xl border border-white/10 bg-black/20 text-white text-par-m focus:border-brand-900 focus:outline-none transition-all duration-300 resize-none"></textarea>
				</div>
			</div>

			<!-- Step Indicator -->
			<div class="flex gap-1.5 mb-2 justify-center">
				<div class="w-1.5 h-1.5 rounded-full bg-white/20"></div>
				<div class="w-1.5 h-1.5 rounded-full bg-white/20"></div>
				<div class="w-1.5 h-1.5 rounded-full bg-white/20"></div>
				<div class="w-6 h-1.5 rounded-full bg-brand-900"></div>
			</div>
		</div>

		<!-- Submit Action -->
		<div class="w-full max-w-sm z-10 flex gap-3">
			<button @click="$emit('prev')" class="py-4 px-6 rounded-xl font-semibold border border-white/10 text-white/80 bg-white/5 hover:bg-white/10 hover:text-white transition-all duration-300">
				Back
			</button>
			<button @click="handleComplete" :disabled="!isValid" class="flex-1 relative group py-4 rounded-xl font-semibold text-white tracking-wide bg-brand-900 disabled:opacity-40 disabled:cursor-not-allowed hover:bg-brand-900/90 transition-all duration-300 shadow-xl shadow-brand-900/25 overflow-hidden">
				<div class="absolute inset-0 w-full h-full bg-gradient-to-r from-emerald-400 to-brand-900 opacity-0 group-hover:opacity-100 transition-opacity duration-300"></div>
				<span class="relative z-10">Complete Profile</span>
			</button>
		</div>
	</div>
</template>

<script>
	import { defineComponent, ref, reactive, computed } from 'vue';

	export default defineComponent({
		name: 'CreateAccountScreen',
		emits: ['complete', 'prev'],
		setup(props, { emit }) {
			const fileInput = ref(null);
			const avatarUrl = ref('');
			const error = ref('');

			const form = reactive({
				name: '',
				username: '',
				bio: ''
			});

			const triggerAvatarSelect = () => {
				fileInput.value.click();
			};

			const onAvatarChange = (event) => {
				const file = event.target.files[0];
				if (file) {
					avatarUrl.value = URL.createObjectURL(file);
				}
			};

			const cleanUsername = () => {
				form.username = form.username.toLowerCase().replace(/[^a-z0-9._]/g, '');
				error.value = '';
			};

			const isValid = computed(() => {
				return form.name.trim() !== '' && form.username.trim().length >= 3;
			});

			const handleComplete = () => {
				if (form.username.length < 3) {
					error.value = 'Username must be at least 3 characters';
					return;
				}
				emit('complete', {
					name: form.name,
					username: form.username,
					bio: form.bio,
					avatar: avatarUrl.value
				});
			};

			return {
				fileInput,
				avatarUrl,
				form,
				error,
				triggerAvatarSelect,
				onAvatarChange,
				cleanUsername,
				isValid,
				handleComplete
			};
		}
	});
</script>

<style scoped>
	.bg-radial-dark {
		background: radial-gradient(circle at center, #111827 0%, #05070f 100%);
	}
	@keyframes slideIn {
		from { opacity: 0; transform: translateY(20px); }
		to { opacity: 1; transform: translateY(0); }
	}
	.animate-slide-in {
		animation: slideIn 0.5s cubic-bezier(0.16, 1, 0.3, 1) forwards;
	}
</style>
