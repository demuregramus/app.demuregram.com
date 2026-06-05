<template>
	<div class="min-h-screen bg-radial-dark text-white p-6 flex flex-col justify-between">
		<!-- Top Navigation Header -->
		<div class="flex items-center gap-4 mb-6 shrink-0">
			<button @click="goBack" class="size-10 rounded-full border border-white/10 bg-white/5 backdrop-blur-md flex items-center justify-center text-white/80 hover:text-white transition-all">
				<SvgIcon name="chevron-left" class="size-5"></SvgIcon>
			</button>
			<h2 class="text-title-2 font-bold tracking-tight">Edit Profile</h2>
		</div>

		<!-- Input Fields Scroll Box -->
		<div class="flex-1 overflow-y-auto pr-1 flex flex-col gap-5">
			<!-- Name -->
			<div class="bg-black/30 border border-white/10 rounded-xl px-4 py-2.5 focus-within:border-brand-900 transition-all duration-300">
				<label class="block text-[10px] text-white/40 uppercase font-bold mb-0.5">Full Display Name</label>
				<input type="text" v-model="form.name" placeholder="Lisa Williamson" class="w-full bg-transparent border-0 outline-hidden text-par-s text-white font-medium placeholder:text-white/20" />
			</div>

			<!-- Username -->
			<div class="bg-black/30 border border-white/10 rounded-xl px-4 py-2.5 focus-within:border-brand-900 transition-all duration-300">
				<label class="block text-[10px] text-white/40 uppercase font-bold mb-0.5">Username</label>
				<input type="text" v-model="form.username" placeholder="lisawilliamson1" class="w-full bg-transparent border-0 outline-hidden text-par-s text-white font-medium placeholder:text-white/20" />
			</div>

			<!-- Bio -->
			<div class="bg-black/30 border border-white/10 rounded-xl px-4 py-2.5 focus-within:border-brand-900 transition-all duration-300">
				<label class="block text-[10px] text-white/40 uppercase font-bold mb-0.5">Bio Details</label>
				<textarea v-model="form.bio" rows="3" placeholder="Adult Star. Model. ✨" class="w-full bg-transparent border-0 outline-hidden text-par-s text-white font-medium placeholder:text-white/20 resize-none"></textarea>
			</div>

			<!-- Website -->
			<div class="bg-black/30 border border-white/10 rounded-xl px-4 py-2.5 focus-within:border-brand-900 transition-all duration-300">
				<label class="block text-[10px] text-white/40 uppercase font-bold mb-0.5">Website URL</label>
				<input type="text" v-model="form.website" placeholder="https://demure.app/lisawilliamson" class="w-full bg-transparent border-0 outline-hidden text-par-s text-white font-medium placeholder:text-white/20" />
			</div>

			<!-- Location -->
			<div class="bg-black/30 border border-white/10 rounded-xl px-4 py-2.5 focus-within:border-brand-900 transition-all duration-300">
				<label class="block text-[10px] text-white/40 uppercase font-bold mb-0.5">Location</label>
				<input type="text" v-model="form.location" placeholder="Los Angeles, CA" class="w-full bg-transparent border-0 outline-hidden text-par-s text-white font-medium placeholder:text-white/20" />
			</div>
		</div>

		<!-- Form Bottom Actions CTA -->
		<div class="shrink-0 pt-4 mb-safe-bottom">
			<button @click="saveProfile" class="relative group w-full py-4 rounded-xl font-semibold text-white tracking-wide bg-brand-900 hover:bg-brand-900/90 transition-all duration-300 shadow-xl shadow-brand-900/25 overflow-hidden">
				<div class="absolute inset-0 w-full h-full bg-gradient-to-r from-emerald-400 to-brand-900 opacity-0 group-hover:opacity-100 transition-opacity duration-300"></div>
				<span class="relative z-10">Save Profile Updates</span>
			</button>
		</div>
	</div>
</template>

<script>
	import { defineComponent, reactive, onMounted } from 'vue';
	import { useRouter } from 'vue-router';
	import { useAuthStore } from '@M/store/auth/auth.store.js';

	export default defineComponent({
		name: 'EditProfile',
		setup() {
			const authStore = useAuthStore();
			const router = useRouter();

			const form = reactive({
				name: '',
				username: '',
				bio: '',
				website: '',
				location: ''
			});

			onMounted(() => {
				if (authStore.userData) {
					form.name = authStore.userData.name || '';
					form.username = authStore.userData.username || '';
					form.bio = authStore.userData.bio || '';
					form.website = authStore.userData.website || '';
					form.location = authStore.userData.location || '';
				}
			});

			const saveProfile = () => {
				if (authStore.userData) {
					authStore.userData.name = form.name;
					authStore.userData.username = form.username;
					authStore.userData.bio = form.bio;
					authStore.userData.website = form.website;
					authStore.userData.location = form.location;
				}
				toastSuccess('Profile updated successfully!');
				goBack();
			};

			const goBack = () => {
				router.push({ name: 'profile_index', params: { id: form.username } });
			};

			return {
				form,
				saveProfile,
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
