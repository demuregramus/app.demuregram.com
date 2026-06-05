<template>
	<div class="min-h-screen bg-bg-pr text-lab-pr p-6 flex flex-col justify-between">
		<!-- Navigation Header -->
		<div class="flex items-center gap-4 mb-6 shrink-0">
			<button @click="goBack" class="size-10 rounded-full border border-bord-pr bg-fill-fv backdrop-blur-md flex items-center justify-center text-lab-pr2 hover:text-lab-pr transition-all">
				<SvgIcon name="chevron-left" class="size-5"></SvgIcon>
			</button>
			<h2 class="text-title-2 font-bold tracking-tight text-lab-pr">Policies & Guidelines</h2>
		</div>

		<!-- Premium Glassmorphic Tab Selector -->
		<div class="flex p-1 rounded-xl bg-fill-qt border border-bord-pr mb-4 shrink-0">
			<button 
				v-for="tab in tabs" 
				:key="tab.id"
				@click="activeTab = tab.id"
				class="flex-1 py-2 text-center text-cap-s font-semibold rounded-lg transition-all duration-300"
				:class="activeTab === tab.id ? 'bg-brand-900 text-white shadow-lg shadow-brand-900/20' : 'text-lab-sc hover:text-lab-pr'"
			>
				{{ tab.name }}
			</button>
		</div>

		<!-- Interactive Document Scroll Box -->
		<div class="flex-1 overflow-y-auto pr-2 flex flex-col gap-5 p-5 rounded-2xl border border-bord-pr bg-fill-fv backdrop-blur-xl mb-4 font-light leading-relaxed text-lab-sc text-par-s select-text">
			
			<!-- TAB 1: TERMS OF SERVICE -->
			<div v-if="activeTab === 'terms'" class="flex flex-col gap-4 animate-fade-in">
				<div class="border-b border-bord-pr pb-3 mb-2">
					<h3 class="text-title-3 font-bold text-lab-pr mb-1">Terms of Service</h3>
					<p class="text-cap-s text-lab-sc">Effective Date: May 10, 2026</p>
				</div>

				<div class="p-4 rounded-xl bg-fill-fv border border-bord-sc mb-2">
					<h4 class="text-par-s font-bold text-brand-900 uppercase tracking-wider mb-1">Corporate Details</h4>
					<p class="text-cap-s text-lab-pr2 leading-normal">
						<strong>Demure Platforms, Inc.</strong> (operating as <em>Demure</em> and <em>Demuregram</em>) was launched on <strong>May 10, 2026</strong>, as a parent company incorporated in the <strong>United States of America</strong>.
					</p>
					<div class="grid grid-cols-3 gap-2 mt-3 text-[11px] border-t border-bord-tr pt-2">
						<div>
							<span class="block text-lab-tr font-semibold uppercase">Founder</span>
							<span class="text-lab-pr font-medium">Princeton T. Taylor</span>
						</div>
						<div>
							<span class="block text-lab-tr font-semibold uppercase">CEO</span>
							<span class="text-lab-pr font-medium">Prisandra T. Taylor</span>
						</div>
						<div>
							<span class="block text-lab-tr font-semibold uppercase">CO</span>
							<span class="text-lab-pr font-medium">Pearletheyah R. Taylor</span>
						</div>
					</div>
				</div>

				<section>
					<h4 class="text-par-m font-bold text-lab-pr mb-1.5">1. General Age Requirements</h4>
					<p>All users browsing public content, following accounts, or interacting on the platform must be at least <strong>18 years of age</strong>. Demure enforces strict 18+ browsing bounds to maintain a secure and legally compliant environment for payments and premium creator channels.</p>
				</section>

				<section>
					<h4 class="text-par-m font-bold text-lab-pr mb-1.5">2. Allowed Content & Intellectual Property</h4>
					<p>We encourage creators to express themselves freely. The following categories of content are welcomed and encouraged on Demure:</p>
					<ul class="list-disc pl-5 mt-1.5 space-y-1 text-lab-sc">
						<li>Original artistic, lifestyle, and photography creations.</li>
						<li>Creator-owned videos, vlogs, and performances.</li>
						<li>Educational content, reviews, and tutorials.</li>
						<li>Entertainment, comedy, and general lifestyle media.</li>
					</ul>
					<p class="mt-2">Creators retain 100% intellectual property ownership over their uploaded media and are solely responsible for ensuring proper licensing.</p>
				</section>

				<section>
					<h4 class="text-par-m font-bold text-red-900 mb-1.5">3. Prohibited Content (Zero Tolerance)</h4>
					<p>Demure maintains an absolute zero-tolerance policy for any content that endangers users, promotes illegal activities, or breaches moral standards. The following are strictly prohibited:</p>
					<ul class="list-disc pl-5 mt-1.5 space-y-1 text-red-900/80">
						<li><strong>Child Sexual Abuse Material (CSAM) or Exploitation:</strong> Immediate life-time ban, assets forfeiture, and law enforcement reporting.</li>
						<li>Illegal activities, drug distribution, or weapons sales.</li>
						<li>Promotion of violence, self-harm, or terrorism.</li>
						<li>Fraud, phishing schemes, spam, and deceptive practices.</li>
						<li>Copyright and trademark infringement.</li>
						<li>Targeted harassment, bullying, and non-consensual content.</li>
					</ul>
				</section>

				<section>
					<h4 class="text-par-m font-bold text-lab-pr mb-1.5">4. Account Moderation & Penalties</h4>
					<p>In the event of violations of these Terms or community guidelines, Demure Platforms, Inc. reserves the absolute right to:</p>
					<ul class="list-disc pl-5 mt-1.5 space-y-1 text-lab-sc">
						<li>Suspend or permanently ban user and creator accounts.</li>
						<li>Remove violating content without prior notice.</li>
						<li>Restrict features (such as messaging, uploading, or comments).</li>
						<li>Withhold or forfeit pending payouts during investigation.</li>
					</ul>
				</section>
			</div>

			<!-- TAB 2: PRIVACY POLICY -->
			<div v-if="activeTab === 'privacy'" class="flex flex-col gap-4 animate-fade-in">
				<div class="border-b border-bord-pr pb-3 mb-2">
					<h3 class="text-title-3 font-bold text-lab-pr mb-1">Privacy Policy</h3>
					<p class="text-cap-s text-lab-sc">Effective Date: May 10, 2026</p>
				</div>

				<p>This privacy policy describes how Demure Platforms, Inc. collects, stores, and protects user data. We employ bank-grade encryption to safeguard your private credentials and interaction records.</p>

				<section>
					<h4 class="text-par-m font-bold text-lab-pr mb-1.5">1. User Information Collected</h4>
					<p>We collect required identity details during account creation, including:</p>
					<ul class="list-disc pl-5 mt-1.5 space-y-1 text-lab-sc">
						<li>Verified Email Address & verified Phone Number.</li>
						<li>Profile Details: Display names, bios, and avatar images.</li>
						<li>Direct messages and chat speech bubbles.</li>
					</ul>
				</section>

				<section>
					<h4 class="text-par-m font-bold text-lab-pr mb-1.5">2. Content & Media Storage</h4>
					<p>We host and index your uploaded posts, stories, reels, and video files. Media is streamed securely, and locked content remains encrypted and blurred behind paywalls until authorized transactions are completed.</p>
				</section>

				<section>
					<h4 class="text-par-m font-bold text-lab-pr mb-1.5">3. Payment & Subscription Information</h4>
					<p>All subscription charges, coin purchases, and payouts are processed via PCI-DSS compliant secure vaults. We collect billing transaction metadata (including transaction hashes and subscription timelines), but card details are processed directly by our secure partners (Stripe, Apple Pay, PayPal).</p>
				</section>

				<section>
					<h4 class="text-par-m font-bold text-lab-pr mb-1.5">4. Analytics Tracking</h4>
					<p>We log platform metrics to calculate creator payouts and video ad revenue share:</p>
					<ul class="list-disc pl-5 mt-1.5 space-y-1 text-lab-sc">
						<li>Content views, scroll patterns, and total watch hours.</li>
						<li>Pre-roll, mid-roll, and post-roll VAST video ad impressions.</li>
						<li>User click-through rates and virtual gifting interactions.</li>
					</ul>
				</section>

				<section>
					<h4 class="text-par-m font-bold text-lab-pr mb-1.5">5. Security & Fraud Prevention</h4>
					<p>To prevent chargebacks, copyright disputes, and credit card fraud, our security systems trace device metadata, session IPs, and browser fingerprints. Any accounts flagged for fraudulent top-ups or payment manipulation will be blocked immediately.</p>
				</section>
			</div>

			<!-- TAB 3: CREATOR PROGRAM -->
			<div v-if="activeTab === 'creator'" class="flex flex-col gap-4 animate-fade-in">
				<div class="border-b border-bord-pr pb-3 mb-2">
					<h3 class="text-title-3 font-bold text-lab-pr mb-1">Creator Monetization Guidelines</h3>
					<p class="text-cap-s text-lab-sc">Demure Creator Program Rules</p>
				</div>

				<p>Demure Platforms, Inc. offers a premium monetization suite for content creators. Monetization features combine OnlyFans-style subscriptions and locked PPV content with YouTube-style video CPM ad revenue share.</p>

				<div class="p-4 rounded-xl bg-brand-900/10 border border-brand-900/20 mb-2">
					<h4 class="text-par-s font-bold text-brand-900 uppercase tracking-wider mb-1">Monetization Approval Requirements</h4>
					<p class="text-cap-s text-lab-pr">
						To protect our community and reduce financial risk, you must meet the following eligibility checks to apply for monetization and request payouts:
					</p>
					<ul class="list-disc pl-4 mt-2 space-y-1 text-[11px] text-lab-sc font-medium">
						<li><strong>Legal Age:</strong> Must be <strong>18+ years of age</strong> (both general creators and payout recipients).</li>
						<li><strong>Account Maturity:</strong> Account must be <strong>30+ days old</strong>.</li>
						<li><strong>Verifications:</strong> Verified email, verified phone number, and a successful <strong>Government ID / Passport identity check</strong>.</li>
						<li><strong>Engagement Benchmarks:</strong> Minimum of <strong>500 followers</strong>, <strong>1,000 video watch hours</strong>, and at least <strong>5 published posts/videos</strong>.</li>
						<li><strong>Good Standing:</strong> Zero active community guidelines violations, copyright strikes, or chargeback investigations.</li>
					</ul>
				</div>

				<section>
					<h4 class="text-par-m font-bold text-lab-pr mb-1.5">1. Monetization Channels & Content Locks</h4>
					<p>Once approved, creators can monetize content using four robust methods:</p>
					<ul class="list-disc pl-5 mt-1.5 space-y-1 text-lab-sc">
						<li><strong>Creator Subscriptions:</strong> Establish monthly subscription tiers starting at $4.99/mo to unlock exclusive content.</li>
						<li><strong>Locked Content (PPV):</strong> Set a direct coin cost on specific premium stories, posts, or video clips.</li>
						<li><strong>Direct Tips & 3D Gifts:</strong> Fans can send virtual gifts (e.g. Roses, Crowns, Rockets) in vertical reels/fliks or inbox chats.</li>
						<li><strong>Video Ads Program:</strong> Enable pre/mid/post-roll ads served via VAST on your uploaded videos to earn CPM impression payouts.</li>
					</ul>
				</section>

				<section>
					<h4 class="text-par-m font-bold text-lab-pr mb-1.5">2. Creator Revenue Split & Payout Rules</h4>
					<p>Demure offers a creator-first <strong>85/15 revenue split</strong> on all fan transactions. Creators keep 85% of subscription rates, tips, unlocks, and virtual gifts. Ad revenue is distributed at a premium CPM rate according to viewer territories.</p>
					<p class="mt-2"><strong>Monetization Rules:</strong> Demure Platforms, Inc. reserves the absolute right to suspend monetization, hold pending payout balances during audits, and recover fraudulent earnings (such as from chargebacks or bot impressions).</p>
				</section>
			</div>

		</div>

		<!-- Footer Brand Box -->
		<div class="shrink-0 text-center py-2 border-t border-bord-tr mt-auto">
			<p class="text-[10px] text-lab-tr tracking-widest uppercase">
				&copy; 2026 Demure Platforms, Inc. All Rights Reserved.
			</p>
			<p class="text-[9px] text-lab-qt mt-0.5 leading-none">
				Founder Princeton T. Taylor &bull; CEO Prisandra T. Taylor &bull; CO Pearletheyah R. Taylor
			</p>
		</div>
	</div>
</template>

<script>
	import { defineComponent, ref } from 'vue';
	import { useRouter } from 'vue-router';

	export default defineComponent({
		name: 'TermsSettings',
		setup() {
			const router = useRouter();
			const activeTab = ref('terms');

			const tabs = [
				{ id: 'terms', name: 'Terms of Service' },
				{ id: 'privacy', name: 'Privacy Policy' },
				{ id: 'creator', name: 'Creator Program' }
			];

			const goBack = () => {
				router.go(-1);
			};

			return {
				activeTab,
				tabs,
				goBack
			};
		}
	});
</script>

<style scoped>
	.animate-fade-in {
		animation: fadeIn 0.3s ease-out forwards;
	}
	@keyframes fadeIn {
		from { opacity: 0; transform: translateY(4px); }
		to { opacity: 1; transform: translateY(0); }
	}
</style>
