<template>
	<div class="min-h-screen bg-black">
		<transition name="fade-slide" mode="out-in">
			<!-- Screen 1: Splash -->
			<SplashScreen v-if="step === 'splash'" @next="step = 'phone'"></SplashScreen>

			<!-- Screen 2: Phone -->
			<PhoneScreen v-else-if="step === 'phone'" v-model:phone="phone" @next="step = 'otp'" @prev="step = 'splash'"></PhoneScreen>

			<!-- Screen 3: OTP -->
			<OTPScreen v-else-if="step === 'otp'" :phone="phone" @next="step = 'create_account'" @prev="step = 'phone'"></OTPScreen>

			<!-- Screen 4: Create Account -->
			<CreateAccountScreen v-else-if="step === 'create_account'" @complete="step = 'ai_avatar_setup'" @prev="step = 'otp'"></CreateAccountScreen>

			<!-- Screen 5 (Optional): AI Setup -->
			<AiAvatarSetupScreen v-else-if="step === 'ai_avatar_setup'" @complete="onCompleteOnboarding" @skip="onCompleteOnboarding"></AiAvatarSetupScreen>
		</transition>
	</div>
</template>

<script>
	import { defineComponent, ref } from 'vue';
	import { useRouter } from 'vue-router';
	import { useAuthStore } from '@M/store/auth/auth.store.js';

	import SplashScreen from './parts/SplashScreen.vue';
	import PhoneScreen from './parts/PhoneScreen.vue';
	import OTPScreen from './parts/OTPScreen.vue';
	import CreateAccountScreen from './parts/CreateAccountScreen.vue';
	import AiAvatarSetupScreen from './parts/AiAvatarSetupScreen.vue';

	export default defineComponent({
		name: 'OnboardingIndex',
		setup() {
			const step = ref('splash');
			const phone = ref('');
			const router = useRouter();
			const authStore = useAuthStore();

			const onCompleteOnboarding = (profileData) => {
				// Log the user into auth store for local simulation
				if (authStore.userData) {
					authStore.userData.username = profileData?.username || authStore.userData.username;
					authStore.userData.name = profileData?.name || authStore.userData.name;
					authStore.userData.bio = profileData?.bio || authStore.userData.bio;
					if (profileData?.avatar) {
						authStore.userData.avatar_url = profileData.avatar;
					}
				}
				
				// Show successful toast
				toastSuccess('Profile created successfully! Welcome to Demure.');
				
				// Route to home timeline index
				router.push({ name: 'home_index' });
			};

			return {
				step,
				phone,
				onCompleteOnboarding
			};
		},
		components: {
			SplashScreen,
			PhoneScreen,
			OTPScreen,
			CreateAccountScreen,
			AiAvatarSetupScreen
		}
	});
</script>


<style scoped>
	.fade-slide-enter-active, .fade-slide-leave-active {
		transition: all 0.35s ease;
	}
	.fade-slide-enter-from {
		opacity: 0;
		transform: translateX(10px);
	}
	.fade-slide-leave-to {
		opacity: 0;
		transform: translateX(-10px);
	}
</style>
