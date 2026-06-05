<template>
	<div class="relative flex flex-col items-center justify-between min-h-screen px-6 py-12 bg-radial-dark overflow-hidden">
		<!-- Back Button -->
		<div class="w-full max-w-sm z-10 flex items-center justify-start">
			<button @click="$emit('prev')" class="size-10 rounded-full border border-white/10 bg-white/5 backdrop-blur-md flex items-center justify-center text-white/80 hover:text-white transition-colors duration-200">
				<SvgIcon name="chevron-left" class="size-5"></SvgIcon>
			</button>
		</div>

		<!-- Central Phone Card -->
		<div class="flex flex-col max-w-sm w-full p-8 rounded-2xl border border-white/10 bg-white/5 backdrop-blur-xl shadow-2xl z-10 animate-slide-in">
			<h2 class="text-title-2 font-bold text-white mb-2">
				Phone Verification
			</h2>
			<p class="text-par-s text-white/50 mb-6 font-light">
				Please enter your mobile phone number to receive your secure 4-digit verification code.
			</p>

			<!-- Input Layout -->
			<div class="flex flex-col gap-4 mb-6">
				<!-- Country Selector Row -->
				<div class="relative">
					<label class="block text-cap-s text-white/40 mb-1.5 uppercase tracking-wider font-semibold">Country / Region</label>
					<button @click="toggleCountryDropdown" type="button" class="w-full flex items-center justify-between py-3 px-4 rounded-xl border border-white/10 bg-black/20 text-white text-par-m hover:border-brand-900/50 transition-all duration-300">
						<span class="flex items-center gap-2">
							<span class="text-xl">{{ selectedCountry.flag }}</span>
							<span>{{ selectedCountry.name }} ({{ selectedCountry.code }})</span>
						</span>
						<SvgIcon name="chevron-down" class="size-4 text-white/50"></SvgIcon>
					</button>

					<!-- Country Dropdown Overlay -->
					<div v-if="dropdownOpen" class="absolute left-0 right-0 mt-2 z-50 max-h-52 overflow-y-auto rounded-xl border border-white/15 bg-slate-900/95 backdrop-blur-2xl shadow-xl scrollbar-none">
						<div v-for="country in countries" :key="country.code" @click="selectCountry(country)" class="flex items-center gap-3 px-4 py-3 hover:bg-white/10 cursor-pointer border-b border-white/5 last:border-0 transition-colors">
							<span class="text-xl">{{ country.flag }}</span>
							<span class="flex-1 text-white text-par-s font-medium">{{ country.name }}</span>
							<span class="text-brand-900 text-cap-s font-semibold">{{ country.code }}</span>
						</div>
					</div>
				</div>

				<!-- Phone Number Input -->
				<div>
					<label class="block text-cap-s text-white/40 mb-1.5 uppercase tracking-wider font-semibold">Phone Number</label>
					<div class="flex items-center bg-black/20 border border-white/10 rounded-xl px-4 py-1 focus-within:border-brand-900 focus-within:ring-1 focus-within:ring-brand-900/30 transition-all duration-300">
						<span class="text-par-m text-white/60 mr-2 font-medium">{{ selectedCountry.code }}</span>
						<input type="tel" v-model="phoneNumber" @input="formatPhone" placeholder="(555) 000-0000" class="flex-1 bg-transparent border-0 outline-hidden py-3 text-white text-par-m placeholder:text-white/20" />
					</div>
					<p v-if="error" class="text-cap-s text-red-500 mt-2 font-medium">{{ error }}</p>
				</div>
			</div>

			<!-- Step Indicator -->
			<div class="flex gap-1.5 mb-2 justify-center">
				<div class="w-1.5 h-1.5 rounded-full bg-white/20"></div>
				<div class="w-6 h-1.5 rounded-full bg-brand-900"></div>
				<div class="w-1.5 h-1.5 rounded-full bg-white/20"></div>
				<div class="w-1.5 h-1.5 rounded-full bg-white/20"></div>
			</div>
		</div>

		<!-- Submit Action -->
		<div class="w-full max-w-sm z-10">
			<button @click="handleSubmit" :disabled="!isPhoneValid" class="relative group w-full py-4 rounded-xl font-semibold text-white tracking-wide bg-brand-900 disabled:opacity-40 disabled:cursor-not-allowed hover:bg-brand-900/90 transition-all duration-300 shadow-xl shadow-brand-900/25 overflow-hidden">
				<div class="absolute inset-0 w-full h-full bg-gradient-to-r from-emerald-400 to-brand-900 opacity-0 group-hover:opacity-100 transition-opacity duration-300"></div>
				<span class="relative z-10">Send Verification Code</span>
			</button>
		</div>
	</div>
</template>

<script>
	import { defineComponent, ref, computed } from 'vue';

	export default defineComponent({
		name: 'PhoneScreen',
		emits: ['next', 'prev', 'update:phone'],
		setup(props, { emit }) {
			const phoneNumber = ref('');
			const dropdownOpen = ref(false);
			const error = ref('');

			const countries = [
				{ name: 'United States', code: '+1', flag: '🇺🇸' },
				{ name: 'Canada', code: '+1', flag: '🇨🇦' },
				{ name: 'United Kingdom', code: '+44', flag: '🇬🇧' },
				{ name: 'Australia', code: '+61', flag: '🇦🇺' },
				{ name: 'United Arab Emirates', code: '+971', flag: '🇦🇪' },
				{ name: 'Germany', code: '+49', flag: '🇩🇪' },
				{ name: 'France', code: '+33', flag: '🇫🇷' },
			];

			const selectedCountry = ref(countries[0]);

			const toggleCountryDropdown = () => {
				dropdownOpen.value = !dropdownOpen.value;
			};

			const selectCountry = (country) => {
				selectedCountry.value = country;
				dropdownOpen.value = false;
			};

			const formatPhone = () => {
				let x = phoneNumber.value.replace(/\D/g, '').match(/(\d{0,3})(\d{0,3})(\d{0,4})/);
				phoneNumber.value = !x[2] ? x[1] : '(' + x[1] + ') ' + x[2] + (x[3] ? '-' + x[3] : '');
				error.value = '';
			};

			const isPhoneValid = computed(() => {
				const digits = phoneNumber.value.replace(/\D/g, '');
				return digits.length >= 10;
			});

			const handleSubmit = () => {
				if (!isPhoneValid.value) {
					error.value = 'Please enter a valid phone number';
					return;
				}
				const fullPhone = `${selectedCountry.value.code} ${phoneNumber.value}`;
				emit('update:phone', fullPhone);
				emit('next');
			};

			return {
				phoneNumber,
				countries,
				selectedCountry,
				dropdownOpen,
				error,
				toggleCountryDropdown,
				selectCountry,
				formatPhone,
				isPhoneValid,
				handleSubmit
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
