<template>
	<div class="min-h-screen bg-bg-pr text-lab-pr p-6 flex flex-col justify-between">
		<!-- Header -->
		<div class="flex items-center gap-4 mb-6 shrink-0">
			<button @click="goBack" class="size-10 rounded-full border border-bord-pr bg-fill-fv backdrop-blur-md flex items-center justify-center text-lab-pr2 hover:text-lab-pr transition-all">
				<!-- Chevron Left SVG -->
				<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" class="size-5">
					<path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5" />
				</svg>
			</button>
			<div>
				<h2 class="text-title-2 font-bold tracking-tight leading-none text-lab-pr">Creator Program</h2>
				<span class="text-[11px] text-lab-tr tracking-wider uppercase font-semibold">Monetization Tiers</span>
			</div>
		</div>

		<!-- Loader State -->
		<div v-if="loading" class="flex-1 flex flex-col items-center justify-center gap-3">
			<div class="size-10 border-4 border-emerald-500/20 border-t-emerald-500 rounded-full animate-spin"></div>
			<p class="text-cap-s text-lab-tr font-medium">Fetching creator tier credentials...</p>
		</div>

		<!-- Main Dashboard -->
		<div v-else class="flex-1 flex flex-col gap-6 overflow-y-auto pr-1">
			<!-- Corporate & Compliance Prefill Banner -->
			<div class="p-4 rounded-2xl border border-bord-pr bg-fill-fv backdrop-blur-xl flex flex-col gap-2">
				<div class="flex items-center gap-2">
					<div class="p-1.5 rounded-lg bg-emerald-500/10 border border-emerald-500/20 text-emerald-400">
						<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="size-4">
							<path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12c0 1.268-.63 2.39-1.593 3.068a3.745 3.745 0 01-1.043 3.296 3.745 3.745 0 01-3.296 1.043A3.745 3.745 0 0112 21c-1.268 0-2.39-.63-3.068-1.593a3.746 3.746 0 01-3.296-1.043 3.745 3.745 0 01-1.043-3.296A3.745 3.745 0 013 12c0-1.268.63-2.39 1.593-3.068a3.745 3.745 0 011.043-3.296 3.746 3.746 0 013.296-1.043A3.746 3.746 0 0112 3c1.268 0 2.39.63 3.068 1.593a3.746 3.746 0 013.296 1.043 3.746 3.746 0 011.043 3.296A3.745 3.745 0 0121 12z" />
						</svg>
					</div>
					<h3 class="text-par-m font-bold text-lab-pr">Demure Platforms, Inc.</h3>
				</div>
				<p class="text-cap-s text-lab-sc leading-normal font-light">
					Demure (operating as <em>Demuregram</em>) was launched on <strong>May 10, 2026</strong>, incorporated in the <strong>United States of America</strong>. Monetization features strictly enforce a tiered adult (18+) verification system to reduce legal risk and payment fraud.
				</p>
				<div class="grid grid-cols-3 gap-2 mt-2 pt-2 border-t border-bord-sc text-[10px] text-lab-sc leading-tight">
					<div>
						<span class="block text-lab-tr uppercase font-semibold">Founder</span>
						<span class="text-lab-pr font-medium">Princeton T. Taylor</span>
					</div>
					<div>
						<span class="block text-lab-tr uppercase font-semibold">CEO</span>
						<span class="text-lab-pr font-medium">Prisandra T. Taylor</span>
					</div>
					<div>
						<span class="block text-lab-tr uppercase font-semibold">CO</span>
						<span class="text-lab-pr font-medium">Pearletheyah R. Taylor</span>
					</div>
				</div>
			</div>

			<!-- Current Level Overview Card -->
			<div 
				class="p-5 rounded-3xl border shadow-xl relative overflow-hidden transition-all duration-500"
				:class="status.is_disqualified 
					? 'bg-red-500/5 border-red-500/30' 
					: 'bg-emerald-500/5 border-emerald-500/20'"
			>
				<div 
					class="absolute -right-8 -top-8 size-24 rounded-full blur-xl transition-all duration-500"
					:class="status.is_disqualified ? 'bg-red-500/10' : 'bg-emerald-500/10'"
				></div>
				<div class="flex flex-col gap-3">
					<div class="flex items-center justify-between">
						<span 
							class="text-cap-xs font-bold tracking-widest uppercase"
							:class="status.is_disqualified ? 'text-red-400' : 'text-emerald-400'"
						>
							Current Status
						</span>
						<!-- Standing Badge -->
						<span 
							class="px-2 py-0.5 text-[9px] font-bold rounded-md uppercase tracking-wider border transition-all duration-300"
							:class="status.is_disqualified
								? 'bg-red-500/10 border-red-500/20 text-red-400 animate-pulse'
								: 'bg-emerald-500/10 border-emerald-500/20 text-emerald-400'"
						>
							{{ status.is_disqualified ? 'Disqualified' : 'Good Standing' }}
						</span>
					</div>

					<div class="flex items-baseline gap-2">
						<h1 class="text-title-1 font-extrabold tracking-tight text-lab-pr leading-none">Level {{ status.current_level }}</h1>
						<span class="text-par-s text-lab-sc font-semibold">/ 8</span>
					</div>
					<p class="text-par-s text-lab-pr2 font-medium mt-1 leading-snug">
						{{ status.levels[status.current_level]?.name || 'Basic Account' }}
					</p>

					<!-- If Disqualified Warning Message -->
					<div v-if="status.is_disqualified" class="mt-2 p-3 rounded-xl border border-red-500/20 bg-red-950/30 text-cap-s text-red-300 leading-normal">
						<strong>Monetization Suspended:</strong> This account has been disqualified from monetization features due to platform policy violations (<em>{{ status.disqualification_reason }}</em>). To appeal or resolve, please contact support.
					</div>

					<div class="flex items-center gap-4 mt-2 text-cap-xs text-lab-tr font-semibold uppercase tracking-wider">
						<div class="flex items-center gap-1">
							<span class="text-lab-pr font-bold">{{ status.followers_count }}</span> followers
						</div>
						<div class="size-1 rounded-full bg-fill-qt"></div>
						<div class="flex items-center gap-1">
							<span class="text-lab-pr font-bold">{{ status.posts_count }}</span> publications
						</div>
					</div>
				</div>
			</div>

			<!-- Sequential Level Progression List -->
			<div class="flex flex-col gap-4">
				<h3 class="text-par-s font-bold text-lab-sc uppercase tracking-widest px-1">Progression Tiers</h3>

				<div 
					v-for="(level, num) in status.levels" 
					:key="num"
					class="rounded-2xl border transition-all duration-300 overflow-hidden"
					:class="num <= status.current_level && !status.is_disqualified
						? 'border-emerald-500/20 bg-fill-fv' 
						: 'border-bord-sc bg-fill-qt'"
				>
					<!-- Tier Header Row -->
					<div 
						@click="toggleLevel(num)"
						class="p-4 flex items-center justify-between cursor-pointer hover:bg-fill-fv transition-all"
					>
						<div class="flex items-center gap-3">
							<!-- Level Number Indicator -->
							<div 
								class="size-8 rounded-xl font-bold flex items-center justify-center text-par-m"
								:class="num <= status.current_level && !status.is_disqualified
									? 'bg-emerald-500 text-slate-950' 
									: 'bg-fill-fv text-lab-sc border border-bord-pr'"
							>
								{{ num }}
							</div>
							
							<div>
								<h4 
									class="text-par-m font-bold leading-tight"
									:class="num <= status.current_level && !status.is_disqualified ? 'text-lab-pr' : 'text-lab-sc'"
								>
									{{ level.name.replace('Level ' + num + ': ', '') }}
								</h4>
								<span 
									class="text-[10px] uppercase font-bold tracking-wider"
									:class="num <= status.current_level && !status.is_disqualified ? 'text-emerald-400' : 'text-lab-tr'"
								>
									{{ num <= status.current_level && !status.is_disqualified ? 'Active & Unlocked' : 'Locked' }}
								</span>
							</div>
						</div>

						<div class="flex items-center gap-2">
							<!-- Checkmark / Lock Icon -->
							<span v-if="num <= status.current_level && !status.is_disqualified" class="text-emerald-400">
								<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="size-5">
									<path fill-rule="evenodd" d="M2.25 12c0-5.385 4.365-9.75 9.75-9.75s9.75 4.365 9.75 9.75-4.365 9.75-9.75 9.75S2.25 17.385 2.25 12zm13.36-1.814a.75.75 0 10-1.22-.872l-3.236 4.53L9.53 12.22a.75.75 0 00-1.06 1.06l2.25 2.25a.75.75 0 001.14-.094l3.748-5.25z" clip-rule="evenodd" />
								</svg>
							</span>
							<span v-else class="text-lab-tr">
								<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="size-4.5">
									<path fill-rule="evenodd" d="M12 1.5a5.25 5.25 0 00-5.25 5.25v3a3 3 0 00-3 3v6.75a3 3 0 003 3h10.5a3 3 0 003-3v-6.75a3 3 0 00-3-3v-3c0-2.9-2.35-5.25-5.25-5.25zm3.75 8.25v-3a3.75 3.75 0 10-7.5 0v3h7.5z" clip-rule="evenodd" />
								</svg>
							</span>

							<!-- Chevron Down/Up -->
							<span class="text-lab-sc transition-transform duration-300" :class="{ 'rotate-180': expandedLevel === num }">
								<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="size-4">
									<path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
								</svg>
							</span>
						</div>
					</div>

					<!-- Expanded Requirements Checklist -->
					<div 
						v-if="expandedLevel === num" 
						class="p-4 border-t border-bord-sc bg-fill-fv flex flex-col gap-4 animate-fade-in"
					>
						<p class="text-cap-s text-lab-sc leading-relaxed font-light">
							{{ level.description }}
						</p>

						<!-- Requirements checklist -->
						<div class="flex flex-col gap-2.5">
							<span class="text-[10px] uppercase font-bold text-lab-tr tracking-widest">Requirements</span>
							<div 
								v-for="(req, idx) in level.requirements" 
								:key="idx"
								class="flex items-center gap-2.5 text-cap-s font-medium"
							>
								<!-- Indicator -->
								<span :class="req.status && !status.is_disqualified ? 'text-emerald-400' : 'text-lab-tr'">
									<svg v-if="req.status && !status.is_disqualified" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="size-4">
										<path fill-rule="evenodd" d="M2.25 12c0-5.385 4.365-9.75 9.75-9.75s9.75 4.365 9.75 9.75-4.365 9.75-9.75 9.75S2.25 17.385 2.25 12zm13.36-1.814a.75.75 0 10-1.22-.872l-3.236 4.53L9.53 12.22a.75.75 0 00-1.06 1.06l2.25 2.25a.75.75 0 001.14-.094l3.748-5.25z" clip-rule="evenodd" />
									</svg>
									<svg v-else xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" class="size-4">
										<path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
									</svg>
								</span>
								<span :class="req.status && !status.is_disqualified ? 'text-lab-pr2 font-normal' : 'text-lab-sc font-light'">{{ req.label }}</span>
							</div>
						</div>

						<!-- Unlocked Features -->
						<div class="flex flex-col gap-2 border-t border-bord-sc pt-3 mt-1">
							<span class="text-[10px] uppercase font-bold text-lab-tr tracking-widest">Unlocked Features</span>
							<div class="flex flex-wrap gap-1.5">
								<span 
									v-for="(unlock, uidx) in level.unlocks" 
									:key="uidx"
									class="px-2.5 py-1 text-[10px] font-semibold rounded-full border"
									:class="num <= status.current_level && !status.is_disqualified
										? 'bg-emerald-500/10 border-emerald-500/20 text-emerald-500' 
										: 'bg-fill-fv border-bord-sc text-lab-sc'"
								>
									{{ unlock }}
								</span>
							</div>
						</div>
					</div>
				</div>
			</div>

			<!-- Monetization Disqualifiers Card -->
			<div class="p-5 rounded-3xl border border-bord-pr bg-fill-fv backdrop-blur-xl flex flex-col gap-4">
				<div class="flex items-center justify-between">
					<div class="flex items-center gap-2">
						<div class="p-1.5 rounded-lg bg-red-500/10 border border-red-500/20 text-red-400">
							<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" class="size-4">
								<path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
							</svg>
						</div>
						<h3 class="text-par-s font-bold text-lab-pr uppercase tracking-wider">Monetization Disqualifiers</h3>
					</div>
					<span class="text-[9px] text-lab-tr uppercase font-semibold">Compliance Policy</span>
				</div>
				<p class="text-cap-s text-lab-sc leading-relaxed font-light">
					Monetization is a privilege. Creators will lose eligibility immediately and have all features suspended if they violate any of the following restricted activities:
				</p>

				<div class="grid grid-cols-1 gap-2 mt-1">
					<div 
						v-for="(disq, idx) in status.disqualifiers" 
						:key="idx"
						class="p-3 rounded-xl border flex items-center justify-between text-cap-s transition-all duration-300"
						:class="disq.violated 
							? 'bg-red-500/10 border-red-500/30 text-red-900' 
							: 'bg-fill-fv border-bord-sc text-lab-sc'"
					>
						<span class="font-medium leading-none">{{ disq.label }}</span>
						
						<!-- Status label -->
						<div class="flex items-center gap-1.5">
							<span 
								class="text-[10px] uppercase font-bold"
								:class="disq.violated ? 'text-red-400 animate-pulse' : 'text-emerald-500/80'"
							>
								{{ disq.violated ? 'Violated' : 'Good Standing' }}
							</span>
							<span :class="disq.violated ? 'text-red-400' : 'text-emerald-500'">
								<svg v-if="disq.violated" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="size-4">
									<path fill-rule="evenodd" d="M12 2.25c-5.385 0-9.75 4.365-9.75 9.75s4.365 9.75 9.75 9.75 9.75-4.365 9.75-9.75S17.385 2.25 12 2.25zm-1.72 6.97a.75.75 0 10-1.06 1.06L10.94 12l-1.72 1.72a.75.75 0 101.06 1.06L12 13.06l1.72 1.72a.75.75 0 101.06-1.06L13.06 12l1.72-1.72a.75.75 0 10-1.06-1.06L12 10.94l-1.72-1.72z" clip-rule="evenodd" />
								</svg>
								<svg v-else xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="size-4">
									<path fill-rule="evenodd" d="M2.25 12c0-5.385 4.365-9.75 9.75-9.75s9.75 4.365 9.75 9.75-4.365 9.75-9.75 9.75S2.25 17.385 2.25 12zm13.36-1.814a.75.75 0 10-1.22-.872l-3.236 4.53L9.53 12.22a.75.75 0 00-1.06 1.06l2.25 2.25a.75.75 0 001.14-.094l3.748-5.25z" clip-rule="evenodd" />
								</svg>
							</span>
						</div>
					</div>
				</div>
			</div>

			<!-- Dynamic Ad serving details if Level 6 unlocked -->
			<div 
				v-if="status.current_level >= 6 && !status.is_disqualified" 
				class="p-4 rounded-2xl border border-blue-500/20 bg-blue-500/5 flex flex-col gap-2 animate-fade-in"
			>
				<div class="flex items-center gap-2 text-blue-400">
					<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="size-4.5">
						<path stroke-linecap="round" stroke-linejoin="round" d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5" />
					</svg>
					<h4 class="text-par-s font-bold uppercase tracking-wider">Programmatic CPM Ads Unlocked</h4>
				</div>
				<p class="text-cap-s text-lab-sc leading-normal font-light">
					Your account is now dynamically configured with **DemureAds VAST** stream tags. Pre-roll, mid-roll, and post-roll video ad monetization is active on your video uploads, feeding ad revenue share directly into your **DemurePay (DMR)** wallet.
				</p>
			</div>

			<!-- Dynamic OnlyFans features if Level 3 unlocked -->
			<div 
				v-if="status.current_level >= 3 && !status.is_disqualified" 
				class="p-4 rounded-2xl border border-emerald-500/20 bg-emerald-500/5 flex flex-col gap-2 animate-fade-in"
			>
				<div class="flex items-center gap-2 text-emerald-400">
					<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="size-4.5">
						<path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
					</svg>
					<h4 class="text-par-s font-bold uppercase tracking-wider">Premium Paywalls Active</h4>
				</div>
				<p class="text-cap-s text-lab-sc leading-normal font-light">
					You can now lock posts behind subscriber checkmarks or PPV coin unlock values. Fans must unlock content or subscribe to view your media stream.
				</p>
			</div>

			<!-- SIMULATION SANDBOX PANEL -->
			<div class="mt-4 p-5 rounded-3xl border border-orange-500/30 bg-orange-500/5 backdrop-blur-xl flex flex-col gap-4">
				<div class="flex items-center gap-2 text-orange-400">
					<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="size-5 animate-pulse">
						<path stroke-linecap="round" stroke-linejoin="round" d="M11.42 15.17L17.25 21A2.67 2.67 0 1113.5 17.25l-1.42-1.42M14.25 13.5l1.42-1.42M18 10a6 6 0 11-12 0 6 6 0 0112 0z" />
					</svg>
					<h4 class="text-par-m font-bold uppercase tracking-wider">Simulation Sandbox</h4>
				</div>
				<p class="text-cap-s text-lab-sc leading-normal font-light">
					Simulate verification triggers and account milestones to immediately update your monetization level and test the platform end-to-end.
				</p>

				<div class="grid grid-cols-2 gap-2">
					<button 
						@click="runSimulation('verify_id')" 
						:disabled="simulating"
						class="py-2.5 px-3 rounded-xl border border-bord-pr bg-fill-fv text-left flex flex-col gap-0.5 hover:bg-fill-sc hover:border-orange-500/30 transition-all disabled:opacity-50"
					>
						<span class="text-cap-xs text-orange-400 font-bold uppercase">Step 1</span>
						<span class="text-cap-s text-lab-pr font-medium leading-none mt-1">Verify ID & Age</span>
					</button>

					<button 
						@click="runSimulation('verify_payout')" 
						:disabled="simulating"
						class="py-2.5 px-3 rounded-xl border border-bord-pr bg-fill-fv text-left flex flex-col gap-0.5 hover:bg-fill-sc hover:border-orange-500/30 transition-all disabled:opacity-50"
					>
						<span class="text-cap-xs text-orange-400 font-bold uppercase">Step 2</span>
						<span class="text-cap-s text-lab-pr font-medium leading-none mt-1">Verify Payout</span>
					</button>

					<button 
						@click="runSimulation('simulate_metrics')" 
						:disabled="simulating"
						class="py-2.5 px-3 rounded-xl border border-bord-pr bg-fill-fv text-left flex flex-col gap-0.5 hover:bg-fill-sc hover:border-orange-500/30 transition-all disabled:opacity-50"
					>
						<span class="text-cap-xs text-orange-400 font-bold uppercase">Step 3</span>
						<span class="text-cap-s text-lab-pr font-medium leading-none mt-1">Boost Metrics</span>
					</button>

					<button 
						@click="runSimulation('reset')" 
						:disabled="simulating"
						class="py-2.5 px-3 rounded-xl border border-red-500/20 bg-red-500/5 text-left flex flex-col gap-0.5 hover:bg-red-500/10 hover:border-red-500/30 transition-all disabled:opacity-50"
					>
						<span class="text-cap-xs text-red-400 font-bold uppercase">Reset</span>
						<span class="text-cap-s text-lab-pr font-medium leading-none mt-1">Reset Account</span>
					</button>
				</div>

				<!-- Policy Violation Simulator -->
				<div class="flex flex-col gap-2 mt-2 pt-3 border-t border-bord-sc">
					<span class="text-[10px] text-orange-400 font-bold uppercase tracking-wider">Trigger Compliance Violation</span>
					<div class="flex gap-2">
						<select 
							v-model="selectedViolation" 
							class="flex-1 bg-fill-tr border border-bord-pr rounded-xl px-3 py-2.5 text-cap-s text-lab-pr focus:outline-none focus:border-orange-500/50"
						>
							<option value="Upload stolen content">Upload stolen content</option>
							<option value="Commit fraud">Commit fraud</option>
							<option value="Abuse the payment system">Abuse payment system</option>
							<option value="Generate fake views">Generate fake views</option>
							<option value="Use bots">Use bots</option>
							<option value="Evade bans">Evade bans</option>
							<option value="Violate copyright repeatedly">Repeated copyright violations</option>
							<option value="Upload illegal content">Upload illegal content</option>
							<option value="Provide false identity information">False identity details</option>
						</select>
						
						<button 
							@click="runSimulation('simulate_violation', selectedViolation)" 
							:disabled="simulating"
							class="py-2.5 px-4 rounded-xl bg-orange-500 text-slate-950 text-cap-s font-bold hover:bg-orange-400 transition-all disabled:opacity-50 shadow-md shrink-0"
						>
							Violate
						</button>
					</div>
				</div>
			</div>
		</div>

		<!-- Footer Brand Box -->
		<div class="shrink-0 text-center py-2 border-t border-bord-tr mt-6">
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
	import { defineComponent, ref, onMounted } from 'vue';
	import { useRouter } from 'vue-router';
	import axios from 'axios';
	import { useAppStore } from '@M/store/app/app.store.js';

	export default defineComponent({
		name: 'MonetizationTiers',
		setup() {
			const router = useRouter();
			const appStore = useAppStore();
			const loading = ref(true);
			const simulating = ref(false);
			const expandedLevel = ref(1);
			const selectedViolation = ref('Commit fraud');
			const status = ref({
				current_level: 1,
				is_author: false,
				account_age_days: 0,
				posts_count: 0,
				followers_count: 0,
				total_views: 0,
				is_disqualified: false,
				disqualification_reason: null,
				disqualifiers: [],
				levels: {}
			});

			const goBack = () => {
				router.go(-1);
			};

			const fetchTiersStatus = async () => {
				try {
					loading.value = true;
					const endpoint = window.location.origin + '/api/monetization/tier-status';
					const response = await axios.get(endpoint);
					if (response.data && response.data.data && response.data.data.status) {
						status.value = response.data.data.status;
					}
				} catch (err) {
					console.error('Error fetching monetization tiers status:', err);
				} finally {
					loading.value = false;
				}
			};

			const runSimulation = async (action, reason = null) => {
				try {
					simulating.value = true;
					const endpoint = window.location.origin + '/api/monetization/simulate-tiers';
					const payload = { action };
					if (reason) {
						payload.reason = reason;
					}
					const response = await axios.post(endpoint, payload);
					if (response.data && response.data.data && response.data.data.status) {
						status.value = response.data.data.status;
						// Expand the newly reached level or keep the active one
						expandedLevel.value = status.value.current_level;
						
						// Refetch bootstrap application to update auth store
						await appStore.bootstrapApplication();

						// Emit event to update parent state/header coins if needed
						if (window.colibriEventBus) {
							window.colibriEventBus.emit('user:updated');
						}
					}
				} catch (err) {
					console.error('Simulation execution error:', err);
				} finally {
					simulating.value = false;
				}
			};

			const toggleLevel = (levelNum) => {
				if (expandedLevel.value === levelNum) {
					expandedLevel.value = null;
				} else {
					expandedLevel.value = levelNum;
				}
			};

			onMounted(() => {
				fetchTiersStatus();
			});

			return {
				router,
				loading,
				simulating,
				expandedLevel,
				selectedViolation,
				status,
				goBack,
				toggleLevel,
				runSimulation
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
