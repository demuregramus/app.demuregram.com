<template>
	<div class="relative flex flex-col items-center justify-between min-h-screen px-6 py-12 bg-radial-dark overflow-hidden">
		<!-- Back Button -->
		<div class="w-full max-w-sm z-10 flex items-center justify-start">
			<button @click="$emit('prev')" class="size-10 rounded-full border border-white/10 bg-white/5 backdrop-blur-md flex items-center justify-center text-white/80 hover:text-white transition-colors duration-200">
				<SvgIcon name="chevron-left" class="size-5"></SvgIcon>
			</button>
		</div>

		<!-- Central OTP Card -->
		<div class="flex flex-col max-w-sm w-full p-8 rounded-2xl border border-white/10 bg-white/5 backdrop-blur-xl shadow-2xl z-10 animate-slide-in">
			<h2 class="text-title-2 font-bold text-white mb-2">
				Enter OTP Code
			</h2>
			<p class="text-par-s text-white/50 mb-6 font-light">
				We've sent a 4-digit verification code to <span class="font-semibold text-white/80">{{ phone }}</span>.
			</p>

			<!-- Code Input Row -->
			<div class="flex justify-between gap-4 mb-6">
				<input v-for="(digit, idx) in 4" :key="idx" ref="inputs" type="text" pattern="[0-9]*" inputmode="numeric" maxlength="1" v-model="code[idx]" @input="handleInput(idx, $event)" @keydown.delete="handleDelete(idx)" class="w-14 h-16 border border-white/10 bg-black/30 rounded-xl text-center text-title-1 font-bold text-white focus:border-brand-900 focus:ring-1 focus:ring-brand-900/30 transition-all duration-300 outline-hidden" />
			</div>

			<p v-if="error" class="text-cap-s text-red-500 mb-4 text-center font-medium">{{ error }}</p>

			<!-- Resend & Timer Area -->
			<div class="flex flex-col items-center justify-center gap-2 mb-6 text-center">
				<span v-if="timeLeft > 0" class="text-cap-s text-white/40 font-medium">
					Resend code in <span class="text-brand-900 font-semibold">{{ formattedTime }}</span>
				</span>
				<button v-else @click="resendOTP" type="button" class="text-cap-s text-brand-900 hover:text-emerald-400 font-semibold underline transition-colors">
					Resend Code
				</button>
			</div>

			<!-- Step Indicator -->
			<div class="flex gap-1.5 mb-2 justify-center">
				<div class="w-1.5 h-1.5 rounded-full bg-white/20"></div>
				<div class="w-1.5 h-1.5 rounded-full bg-white/20"></div>
				<div class="w-6 h-1.5 rounded-full bg-brand-900"></div>
				<div class="w-1.5 h-1.5 rounded-full bg-white/20"></div>
			</div>
		</div>

		<!-- Submit Action -->
		<div class="w-full max-w-sm z-10">
			<button @click="verifyCode" :disabled="!isComplete" class="relative group w-full py-4 rounded-xl font-semibold text-white tracking-wide bg-brand-900 disabled:opacity-40 disabled:cursor-not-allowed hover:bg-brand-900/90 transition-all duration-300 shadow-xl shadow-brand-900/25 overflow-hidden">
				<div class="absolute inset-0 w-full h-full bg-gradient-to-r from-emerald-400 to-brand-900 opacity-0 group-hover:opacity-100 transition-opacity duration-300"></div>
				<span class="relative z-10">Verify & Continue</span>
			</button>
		</div>
	</div>
</template>

<script>
	import { defineComponent, ref, reactive, computed, onMounted, onUnmounted } from 'vue';

	export default defineComponent({
		name: 'OTPScreen',
		props: {
			phone: {
				type: String,
				default: ''
			}
		},
		emits: ['next', 'prev'],
		setup(props, { emit }) {
			const code = reactive(['', '', '', '']);
			const inputs = ref([]);
			const timeLeft = ref(119); // 1:59 timer
			const error = ref('');
			let timerId = null;

			const startTimer = () => {
				timeLeft.value = 119;
				if (timerId) clearInterval(timerId);
				timerId = setInterval(() => {
					if (timeLeft.value > 0) {
						timeLeft.value--;
					} else {
						clearInterval(timerId);
					}
				}, 1000);
			};

			onMounted(() => {
				startTimer();
				if (inputs.value[0]) {
					inputs.value[0].focus();
				}
			});

			onUnmounted(() => {
				if (timerId) clearInterval(timerId);
			});

			const formattedTime = computed(() => {
				const minutes = Math.floor(timeLeft.value / 60);
				const seconds = timeLeft.value % 60;
				return `${minutes}:${seconds < 10 ? '0' : ''}${seconds}`;
			});

			const handleInput = (idx, event) => {
				const val = event.target.value;
				code[idx] = val.slice(-1).replace(/[^0-9]/g, '');
				error.value = '';
				
				if (code[idx] !== '' && idx < 3) {
					inputs.value[idx + 1].focus();
				}
			};

			const handleDelete = (idx) => {
				if (code[idx] === '' && idx > 0) {
					code[idx - 1] = '';
					inputs.value[idx - 1].focus();
				} else {
					code[idx] = '';
				}
				error.value = '';
			};

			const isComplete = computed(() => {
				return code.every(digit => digit !== '');
			});

			const verifyCode = () => {
				const enteredCode = code.join('');
				// Secure simulation. The mock passcode is 1234.
				if (enteredCode === '1234') {
					emit('next');
				} else {
					error.value = 'Incorrect passcode. Please try again (Hint: 1234)';
				}
			};

			const resendOTP = () => {
				startTimer();
				code[0] = ''; code[1] = ''; code[2] = ''; code[3] = '';
				inputs.value[0].focus();
				error.value = '';
			};

			return {
				code,
				inputs,
				timeLeft,
				error,
				formattedTime,
				handleInput,
				handleDelete,
				isComplete,
				verifyCode,
				resendOTP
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
