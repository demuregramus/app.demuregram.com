<template>
	<div class="min-h-screen bg-radial-dark text-white p-6 flex flex-col justify-between">
		<!-- Navigation Header -->
		<div class="flex items-center gap-4 mb-6 shrink-0">
			<button @click="goBack" class="size-10 rounded-full border border-white/10 bg-white/5 backdrop-blur-md flex items-center justify-center text-white/80 hover:text-white transition-all">
				<SvgIcon name="chevron-left" class="size-5"></SvgIcon>
			</button>
			<h2 class="text-title-2 font-bold tracking-tight">Help & Support</h2>
		</div>

		<!-- FAQs and Contact Box -->
		<div class="flex-1 overflow-y-auto pr-1 flex flex-col gap-6">
			<!-- FAQ Section -->
			<div>
				<h3 class="text-cap-s text-white/40 uppercase font-bold tracking-wider mb-3">Frequently Asked Questions</h3>
				<div class="flex flex-col gap-3">
					<div v-for="(faq, idx) in faqs" :key="idx" class="rounded-xl border border-white/5 bg-white/5 overflow-hidden transition-all duration-300">
						<button @click="toggleFaq(idx)" class="w-full p-4 flex items-center justify-between text-left font-semibold text-par-m text-white/90 hover:text-white">
							<span>{{ faq.q }}</span>
							<SvgIcon :name="activeFaq === idx ? 'chevron-up' : 'chevron-down'" class="size-4 text-white/50"></SvgIcon>
						</button>
						<transition name="fade-slide">
							<div v-if="activeFaq === idx" class="p-4 pt-0 border-t border-white/5 text-par-s text-white/60 font-light leading-relaxed">
								{{ faq.a }}
							</div>
						</transition>
					</div>
				</div>
			</div>

			<!-- Contact Support Form -->
			<div class="p-5 rounded-2xl border border-white/10 bg-white/5 backdrop-blur-xl">
				<h3 class="text-par-m font-bold text-white mb-1.5">Direct Inquiry Support</h3>
				<p class="text-cap-s text-white/50 font-light mb-4">Send us a direct message and our support team will reply within 24 hours.</p>

				<div class="flex flex-col gap-3">
					<!-- Subject Input -->
					<div class="bg-black/30 border border-white/10 rounded-xl px-4 py-2.5 focus-within:border-brand-900 transition-all duration-300">
						<label class="block text-[10px] text-white/40 uppercase font-bold mb-0.5">Subject</label>
						<input type="text" v-model="contactForm.subject" placeholder="Wallet coins top-up issue" class="w-full bg-transparent border-0 outline-hidden text-par-s text-white font-medium placeholder:text-white/20" />
					</div>

					<!-- Message Box -->
					<div class="bg-black/30 border border-white/10 rounded-xl px-4 py-2.5 focus-within:border-brand-900 transition-all duration-300">
						<label class="block text-[10px] text-white/40 uppercase font-bold mb-0.5">Message / Details</label>
						<textarea v-model="contactForm.message" rows="3" placeholder="Please describe your inquiry in detail..." class="w-full bg-transparent border-0 outline-hidden text-par-s text-white font-medium placeholder:text-white/20 resize-none"></textarea>
					</div>

					<!-- Send Action -->
					<button @click="sendTicket" :disabled="!isContactValid" class="w-full py-3.5 rounded-xl font-semibold text-white bg-brand-900 disabled:opacity-40 hover:bg-brand-900/90 transition-all mt-2 shadow-lg shadow-brand-900/25">
						Send Support Ticket
					</button>
				</div>
			</div>
		</div>
	</div>
</template>

<script>
	import { defineComponent, ref, reactive, computed } from 'vue';
	import { useRouter } from 'vue-router';

	export default defineComponent({
		name: 'HelpSettings',
		setup() {
			const router = useRouter();
			const activeFaq = ref(null);

			const faqs = [
				{ q: 'What is Demure Platforms, Inc.?', a: 'Demure Platforms, Inc. (operating as Demuregram and Demure) was launched on May 10, 2026, as a parent company in the United States of America. It is founded by Princeton T. Taylor, with Prisandra T. Taylor serving as CEO and Pearletheyah R. Taylor as CO.' },
				{ q: 'What are the Creator Program requirements?', a: 'To protect the platform and fans, creators must be 18+ years of age, have an account age of 30+ days, have a verified email and phone number, submit Government ID verification, have at least 500 followers, 1,000 video watch hours, and 5 published posts/videos with zero active violations.' },
				{ q: 'How do I purchase wallet coins?', a: 'You can buy coin packages inside your Wallet tab. Tapping "Add Coins" takes you to the Packages store where you can checkout using credit cards, PayPal, or Apple Pay.' },
				{ q: 'How do I earn revenue as a creator?', a: 'Creators on Demure can set custom pricing on premium locked posts, offer monthly paid fan subscriptions, receive direct tips, and monetize video uploads with CPM pre/mid/post-roll ads.' },
				{ q: 'What is the platform fee on tips and gifts?', a: 'Demure offers a creator-first 85/15 revenue split. Creators retain 85% of all tips, subscriptions, unlocks, and gifts sent by their fans.' }
			];

			const contactForm = reactive({
				subject: '',
				message: ''
			});

			const toggleFaq = (idx) => {
				activeFaq.value = activeFaq.value === idx ? null : idx;
			};

			const isContactValid = computed(() => {
				return contactForm.subject.trim() !== '' && contactForm.message.trim() !== '';
			});

			const sendTicket = () => {
				contactForm.subject = '';
				contactForm.message = '';
				toastSuccess('Your support ticket has been registered! Check your email inbox for updates.');
			};

			const goBack = () => {
				router.go(-1);
			};

			return {
				activeFaq,
				faqs,
				contactForm,
				toggleFaq,
				isContactValid,
				sendTicket,
				goBack
			};
		}
	});
</script>

<style scoped>
	.bg-radial-dark {
		background: radial-gradient(circle at center, #111827 0%, #05070f 100%);
	}
	.fade-slide-enter-active, .fade-slide-leave-active {
		transition: all 0.3s ease;
	}
	.fade-slide-enter-from, .fade-slide-leave-to {
		opacity: 0;
		transform: translateY(-8px);
	}
</style>
