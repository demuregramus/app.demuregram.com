<template>
	<div class="min-h-screen bg-bg-pr px-4 py-6 text-lab-pr pb-24 overflow-y-auto">
		<!-- Header Navigator -->
		<div class="flex items-center gap-3 mb-6">
			<button @click="$router.push({ name: 'settings_navigator' })" class="size-10 rounded-full bg-fill-fv border border-bord-pr flex items-center justify-center active:scale-95 transition-transform duration-200">
				<SvgIcon name="arrow-left" class="size-5"></SvgIcon>
			</button>
			<div>
				<h2 class="text-title-3 font-bold text-lab-pr">Demure AI Identity</h2>
				<p class="text-cap-s text-lab-sc">Manage your AI avatar, privacy consent, and generated history</p>
			</div>
		</div>

		<!-- Main Loading Spinner -->
		<div v-if="loading" class="flex flex-col items-center justify-center py-20">
			<div class="size-10 border-2 border-brand-900 border-t-transparent rounded-full animate-spin"></div>
			<p class="text-cap-s text-lab-sc mt-4">Syncing secure vault...</p>
		</div>

		<div v-else class="flex flex-col gap-6 animate-slide-in">
			<!-- Section 1: AI Avatar Status Card -->
			<div class="relative overflow-hidden rounded-2xl border border-bord-pr bg-fill-fv backdrop-blur-xl p-5 shadow-xl">
				<div class="absolute inset-0 bg-gradient-to-br from-brand-900/10 to-transparent pointer-events-none"></div>
				
				<div class="flex items-center justify-between mb-4">
					<div>
						<h3 class="text-par-l font-bold text-lab-pr mb-0.5">My AI Avatar</h3>
						<p class="text-cap-s text-lab-sc">Used to generate portraits and advertising</p>
					</div>
					<span :class="[
						'px-3 py-1 rounded-full text-cap-s font-semibold uppercase tracking-wider',
						statusClass
					]">
						{{ profile.avatar_status || 'inactive' }}
					</span>
				</div>

				<!-- Avatar Status Detail -->
				<div class="bg-fill-tr rounded-xl border border-bord-sc p-4 mb-4">
					<div v-if="profile.avatar_status === 'inactive'" class="flex items-center gap-3">
						<div class="size-10 rounded-full bg-fill-fv flex items-center justify-center">
							<SvgIcon name="camera-01" class="size-5 text-lab-tr"></SvgIcon>
						</div>
						<div>
							<p class="text-par-m font-semibold text-lab-pr2">Avatar Not Trained</p>
							<p class="text-cap-s text-lab-tr">Onboard during registration or retrain below.</p>
						</div>
					</div>

					<div v-else-if="profile.avatar_status === 'training'" class="flex items-center gap-3">
						<div class="size-10 rounded-full bg-brand-950/20 flex items-center justify-center animate-pulse">
							<div class="size-5 border-2 border-brand-900 border-t-transparent rounded-full animate-spin"></div>
						</div>
						<div>
							<p class="text-par-m font-semibold text-brand-900 animate-pulse">Model Training Active</p>
							<p class="text-cap-s text-lab-tr">Compiling photo coordinates. Ready in minutes.</p>
						</div>
					</div>

					<div v-else-if="profile.avatar_status === 'ready'" class="flex items-center gap-3">
						<div class="size-10 rounded-full bg-brand-950/20 flex items-center justify-center">
							<SvgIcon name="face-recognition" class="size-5 text-brand-900"></SvgIcon>
						</div>
						<div>
							<p class="text-par-m font-semibold text-lab-pr">Avatar Ready</p>
							<p class="text-cap-s text-lab-sc">Model Name: <span class="font-mono text-brand-900">{{ profile.model_name }}</span></p>
						</div>
					</div>
				</div>

				<!-- Retrain / Activation Panel -->
				<div class="flex gap-3">
					<button @click="triggerRetrain" :disabled="submitting || profile.avatar_status === 'training'" class="flex-1 py-3 rounded-xl font-semibold bg-brand-900 hover:bg-brand-900/90 disabled:opacity-40 text-white transition-all text-cap-m">
						Retrain Avatar
					</button>
					<button @click="confirmDeleteData" :disabled="submitting" class="py-3 px-4 rounded-xl font-semibold border border-red-500/20 bg-red-500/5 hover:bg-red-500/10 text-red-900 transition-all text-cap-m">
						Delete Training Data
					</button>
				</div>
			</div>

			<!-- Section 2: Personalization & Style Learning -->
			<div class="rounded-2xl border border-bord-pr bg-fill-fv backdrop-blur-xl p-5 shadow-xl">
				<h3 class="text-par-l font-bold text-lab-pr mb-1">My AI Content & Style Vibe</h3>
				<p class="text-cap-s text-lab-sc mb-4">Demure AI analyzes your feed uploads, likes, and interests securely without data exposure to curate premium styling.</p>

				<!-- Learned Vibe Details -->
				<div v-if="profile.personalized_style_data" class="bg-brand-900/10 rounded-xl border border-brand-900/20 p-4 mb-4 animate-fade-in">
					<div class="flex justify-between items-center mb-2">
						<span class="text-cap-s font-semibold uppercase tracking-wider text-brand-900">Style Profile Matched</span>
						<span class="text-[10px] text-lab-tr">Analyzed at: {{ formatDate(profile.personalized_style_data.learned_at) }}</span>
					</div>
					<div class="grid grid-cols-2 gap-3 mt-3">
						<div class="bg-fill-tr rounded-lg p-2.5">
							<p class="text-[10px] text-lab-tr uppercase">Primary Aesthetic</p>
							<p class="text-par-m font-bold text-lab-pr mt-0.5">{{ profile.personalized_style_data.primary_aesthetic }}</p>
						</div>
						<div class="bg-fill-tr rounded-lg p-2.5">
							<p class="text-[10px] text-lab-tr uppercase">Tone / Vibe</p>
							<p class="text-par-m font-bold text-lab-pr mt-0.5">{{ profile.personalized_style_data.vibe_learning }}</p>
						</div>
					</div>
				</div>

				<button @click="triggerPersonalizationAnalysis" :disabled="analyzingStyle" class="w-full py-3 rounded-xl border border-brand-900/30 bg-brand-900/10 hover:bg-brand-900/20 text-brand-900 font-semibold transition-all text-cap-m">
					<span v-if="analyzingStyle" class="flex items-center justify-center gap-2">
						<span class="size-4 border-2 border-brand-900 border-t-transparent rounded-full animate-spin"></span>
						Analyzing Feed Styles...
					</span>
					<span v-else>
						Securely Learn My Style Vibe ✨
					</span>
				</button>
			</div>

			<!-- Section 3: Granular Settings & Consent Toggles -->
			<div class="rounded-2xl border border-bord-pr bg-fill-fv backdrop-blur-xl p-5 shadow-xl">
				<h3 class="text-par-l font-bold text-lab-pr mb-1">User Consent Settings</h3>
				<p class="text-cap-s text-lab-sc mb-5">Individually toggle consent and permission scopes</p>

				<div class="flex flex-col gap-4">
					<!-- Toggle 1: Avatar Participation -->
					<div class="flex items-center justify-between pb-3 border-b border-bord-sc">
						<div class="max-w-[75%]">
							<p class="text-par-m font-semibold text-lab-pr2">AI Avatar Participation</p>
							<p class="text-cap-s text-lab-tr">Allow training of a custom avatar model for portraits</p>
						</div>
						<label class="relative inline-flex items-center cursor-pointer">
							<input type="checkbox" v-model="settings.avatar_participation" @change="updateSetting('avatar_participation')" class="sr-only peer">
							<div class="w-11 h-6 bg-fill-tr peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-brand-900"></div>
						</label>
					</div>

					<!-- Toggle 2: AI Personalized Content -->
					<div class="flex items-center justify-between pb-3 border-b border-bord-sc">
						<div class="max-w-[75%]">
							<p class="text-par-m font-semibold text-lab-pr2">AI Personalized Content</p>
							<p class="text-cap-s text-lab-tr">Securely analyze feed preferences to improve recommendations</p>
						</div>
						<label class="relative inline-flex items-center cursor-pointer">
							<input type="checkbox" v-model="settings.personalized_content" @change="updateSetting('personalized_content')" class="sr-only peer">
							<div class="w-11 h-6 bg-fill-tr peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-brand-900"></div>
						</label>
					</div>

					<!-- Toggle 3: Face Recognition Tag Suggestions -->
					<div class="flex items-center justify-between pb-3 border-b border-bord-sc">
						<div class="max-w-[75%]">
							<p class="text-par-m font-semibold text-lab-pr2">Face Recognition Tag Suggestions</p>
							<p class="text-cap-s text-lab-tr">Allow matching uploaded photos to suggest tags for you</p>
						</div>
						<label class="relative inline-flex items-center cursor-pointer">
							<input type="checkbox" v-model="settings.face_recognition_tag_suggestions" @change="updateSetting('face_recognition_tag_suggestions')" class="sr-only peer">
							<div class="w-11 h-6 bg-fill-tr peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-brand-900"></div>
						</label>
					</div>

					<!-- Toggle 4: AI Image Generation -->
					<div class="flex items-center justify-between pb-3 border-b border-bord-sc">
						<div class="max-w-[75%]">
							<p class="text-par-m font-semibold text-lab-pr2">AI Image Generation</p>
							<p class="text-cap-s text-lab-tr">Enable custom creative image generation in composer</p>
						</div>
						<label class="relative inline-flex items-center cursor-pointer">
							<input type="checkbox" v-model="settings.image_generation" @change="updateSetting('image_generation')" class="sr-only peer">
							<div class="w-11 h-6 bg-fill-tr peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-brand-900"></div>
						</label>
					</div>

					<!-- Toggle 5: AI Video Generation -->
					<div class="flex items-center justify-between pb-3 border-b border-bord-sc">
						<div class="max-w-[75%]">
							<p class="text-par-m font-semibold text-lab-pr2">AI Video Generation</p>
							<p class="text-cap-s text-lab-tr">Enable cinematic motion clip outputs in composer</p>
						</div>
						<label class="relative inline-flex items-center cursor-pointer">
							<input type="checkbox" v-model="settings.video_generation" @change="updateSetting('video_generation')" class="sr-only peer">
							<div class="w-11 h-6 bg-fill-tr peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-brand-900"></div>
						</label>
					</div>

					<!-- Toggle 6: Allow Friends To Request Collaborations -->
					<div class="flex items-center justify-between">
						<div class="max-w-[75%]">
							<p class="text-par-m font-semibold text-lab-pr2">Allow Friends To Request AI Collaborations</p>
							<p class="text-cap-s text-lab-tr">Allow other creators to include you in group AI content requests</p>
						</div>
						<label class="relative inline-flex items-center cursor-pointer">
							<input type="checkbox" v-model="settings.allow_friends_ai_collaboration" @change="updateSetting('allow_friends_ai_collaboration')" class="sr-only peer">
							<div class="w-11 h-6 bg-fill-tr peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-brand-900"></div>
						</label>
					</div>
				</div>
			</div>

			<!-- Section 4: Pending Face Tag Suggestions -->
			<div v-if="tagSuggestions.length > 0" class="rounded-2xl border border-brand-900/30 bg-brand-900/5 p-5 shadow-xl animate-fade-in">
				<div class="flex items-center gap-2 mb-3 text-brand-900">
					<SvgIcon name="face-recognition" class="size-5"></SvgIcon>
					<h3 class="text-par-l font-bold text-lab-pr">Review Tag Suggestions</h3>
				</div>
				<p class="text-cap-s text-lab-sc mb-4">A user uploaded a photo that matches your face scan. Tag will not display until you confirm.</p>

				<div class="flex flex-col gap-3">
					<div v-for="tag in tagSuggestions" :key="tag.id" class="flex items-center justify-between bg-fill-tr border border-bord-sc rounded-xl p-3.5">
						<div class="flex items-center gap-3">
							<div class="size-10 rounded-full bg-fill-fv overflow-hidden flex items-center justify-center border border-bord-pr">
								<img v-if="tag.media" :src="tag.media.source_url" class="size-full object-cover" />
								<SvgIcon v-else name="image-01" class="size-5 text-lab-tr"></SvgIcon>
							</div>
							<div>
								<p class="text-cap-m font-bold text-lab-pr">@{{ tag.suggested_by_user?.username || 'user' }}</p>
								<p class="text-[10px] text-lab-tr">Suggested on upload</p>
							</div>
						</div>
						<div class="flex gap-2">
							<button @click="respondToTag(tag.id, 'confirm')" class="px-3 py-1.5 rounded-lg text-[10px] font-bold bg-brand-900 text-white active:scale-95 transition-transform">
								Confirm
							</button>
							<button @click="respondToTag(tag.id, 'reject')" class="px-3 py-1.5 rounded-lg text-[10px] font-bold bg-fill-fv border border-bord-pr text-lab-pr2 active:scale-95 transition-transform">
								Ignore
							</button>
						</div>
					</div>
				</div>
			</div>

			<!-- Section 5: Friend Collaboration Requests -->
			<div v-if="collaborationRequests.length > 0" class="rounded-2xl border border-bord-pr bg-fill-fv p-5 shadow-xl">
				<h3 class="text-par-l font-bold text-lab-pr mb-1">Collaboration Invites</h3>
				<p class="text-cap-s text-lab-sc mb-4">Accept or block friends who want to generate content featuring your AI Avatar</p>

				<div class="flex flex-col gap-3">
					<div v-for="req in collaborationRequests" :key="collabReqKey(req)" class="flex flex-col gap-3 bg-fill-tr rounded-xl p-4 border border-bord-sc">
						<div class="flex justify-between items-center">
							<span class="text-cap-m font-bold text-lab-pr">@{{ req.requester?.username }} requests collaboration</span>
							<span class="text-[10px] text-brand-900 uppercase font-semibold">PENDING</span>
						</div>
						<div class="flex gap-2">
							<button @click="respondToCollab(req.id, 'approved')" class="flex-1 py-1.5 rounded-lg text-[10px] font-bold bg-brand-900 text-white transition-all">
								Approve
							</button>
							<button @click="respondToCollab(req.id, 'declined')" class="py-1.5 px-3 rounded-lg text-[10px] font-bold bg-fill-fv text-lab-pr2 transition-all">
								Decline
							</button>
							<button @click="respondToCollab(req.id, 'always_allow')" class="py-1.5 px-3 rounded-lg text-[10px] font-bold border border-brand-900/30 text-brand-900 transition-all">
								Always Allow
							</button>
						</div>
					</div>
				</div>
			</div>

			<!-- Section 6: Generation Logs & Audit History -->
			<div class="rounded-2xl border border-bord-pr bg-fill-fv p-5 shadow-xl">
				<h3 class="text-par-l font-bold text-lab-pr mb-1">My Generation History</h3>
				<p class="text-cap-s text-lab-sc mb-4">Complete cryptographic log of AI outputs created under your credentials</p>

				<div v-if="generationHistory.length === 0" class="text-center py-8 bg-fill-tr border border-bord-sc rounded-xl">
					<p class="text-cap-s text-lab-tr">No generation history found.</p>
				</div>
				<div v-else class="flex flex-col gap-3 max-h-[300px] overflow-y-auto pr-1">
					<div v-for="log in generationHistory" :key="log.id" class="flex items-center justify-between bg-fill-tr border border-bord-sc rounded-xl p-3">
						<div class="flex flex-col gap-0.5 max-w-[70%]">
							<p class="text-cap-s font-semibold text-lab-pr2 truncate">"{{ log.prompt }}"</p>
							<span class="text-[9px] uppercase font-mono text-brand-900 font-bold">{{ log.content_type }} | Record ID: {{ log.id.slice(0, 8) }}</span>
						</div>
						<button @click="deleteLogRecord(log.id)" class="size-8 rounded-lg hover:bg-fill-tr text-lab-tr hover:text-red-900 flex items-center justify-center transition-all">
							<SvgIcon name="trash-01" class="size-4.5"></SvgIcon>
						</button>
					</div>
				</div>
			</div>
		</div>
	</div>
</template>

<script>
	import { defineComponent, ref, reactive, onMounted, computed } from 'vue';
	import axios from 'axios';

	export default defineComponent({
		name: 'AiSettings',
		setup() {
			const loading = ref(true);
			const submitting = ref(false);
			const analyzingStyle = ref(false);

			const profile = ref({
				avatar_status: 'inactive',
				model_name: null,
				personalized_style_data: null
			});

			const settings = reactive({
				avatar_participation: false,
				personalized_content: false,
				face_recognition_tag_suggestions: false,
				image_generation: false,
				video_generation: false,
				allow_friends_ai_collaboration: false,
			});

			const trainingAssets = ref([]);
			const generationHistory = ref([]);
			const collaborationRequests = ref([]);
			const tagSuggestions = ref([]);

			const fetchVaultData = async () => {
				try {
					const res = await axios.get('/api/ai/control-panel');
					const data = res.data.data;

					profile.value = data.profile || { avatar_status: 'inactive' };
					Object.assign(settings, data.permissions || {});
					trainingAssets.value = data.training_assets || [];
					generationHistory.value = data.generation_history || [];
					collaborationRequests.value = data.collaboration_requests || [];

					// Fetch tag suggestions
					const tagsRes = await axios.get('/api/ai/tag-suggestions');
					tagSuggestions.value = tagsRes.data.data || [];
				} catch (err) {
					console.error('Error fetching vault:', err);
				} finally {
					loading.value = false;
				}
			};

			const updateSetting = async (key) => {
				try {
					await axios.post('/api/ai/settings', {
						[key]: settings[key]
					});
					toastSuccess('Security consent updated.');
				} catch (err) {
					console.error('Error updating consent:', err);
				}
			};

			const triggerRetrain = async () => {
				submitting.value = true;
				try {
					const res = await axios.post('/api/ai/retrain');
					profile.value.avatar_status = 'training';
					toastSuccess(res.data.message);
				} catch (err) {
					toastError(err.response?.data?.message || 'Retraining failed.');
				} finally {
					submitting.value = false;
				}
			};

			const confirmDeleteData = async () => {
				if (!confirm('Are you absolutely sure you want to permanently delete all secure AI training data, photo sets, and avatar models? This action is irreversible.')) {
					return;
				}
				submitting.value = true;
				try {
					await axios.delete('/api/ai/training-data');
					profile.value.avatar_status = 'inactive';
					profile.value.model_name = null;
					trainingAssets.value = [];
					toastSuccess('All training photos and avatar assets completely purged.');
				} catch (err) {
					console.error(err);
				} finally {
					submitting.value = false;
				}
			};

			const triggerPersonalizationAnalysis = async () => {
				analyzingStyle.value = true;
				try {
					const res = await axios.post('/api/ai/personalize-learn');
					profile.value.personalized_style_data = res.data.data;
					toastSuccess(res.data.message);
				} catch (err) {
					console.error(err);
				} finally {
					analyzingStyle.value = false;
				}
			};

			const respondToTag = async (tagId, action) => {
				try {
					await axios.post(`/api/ai/tag-suggestions/${tagId}/${action}`);
					tagSuggestions.value = tagSuggestions.value.filter(t => tagId !== t.id);
					toastSuccess(action === 'confirm' ? 'Tagged successfully!' : 'Tag proposal dismissed.');
				} catch (err) {
					console.error(err);
				}
			};

			const respondToCollab = async (collabId, action) => {
				try {
					await axios.post(`/api/ai/collaboration-requests/${collabId}/respond`, { action });
					collaborationRequests.value = collaborationRequests.value.filter(c => collabId !== c.id);
					toastSuccess('Responded: ' + action.toUpperCase());
				} catch (err) {
					console.error(err);
				}
			};

			const deleteLogRecord = async (logId) => {
				try {
					await axios.delete(`/api/ai/generation-history/${logId}`);
					generationHistory.value = generationHistory.value.filter(l => logId !== l.id);
					toastSuccess('Record log removed.');
				} catch (err) {
					console.error(err);
				}
			};

			const statusClass = computed(() => {
				const map = {
					inactive: 'bg-fill-fv border border-bord-pr text-lab-sc',
					training: 'bg-amber-500/15 border border-amber-500/20 text-amber-500',
					ready: 'bg-brand-900/15 border border-brand-900/20 text-brand-900'
				};
				return map[profile.value.avatar_status] || map.inactive;
			});

			const formatDate = (str) => {
				if (!str) return '';
				try {
					return new Date(str).toLocaleDateString();
				} catch (e) {
					return str;
				}
			};

			const collabReqKey = (req) => {
				return req.id || req.requester_id;
			};

			onMounted(() => {
				fetchVaultData();
			});

			return {
				loading,
				submitting,
				analyzingStyle,
				profile,
				settings,
				trainingAssets,
				generationHistory,
				collaborationRequests,
				tagSuggestions,
				statusClass,
				updateSetting,
				triggerRetrain,
				confirmDeleteData,
				triggerPersonalizationAnalysis,
				respondToTag,
				respondToCollab,
				deleteLogRecord,
				formatDate,
				collabReqKey
			};
		}
	});
</script>

<style scoped>
	@keyframes slideIn {
		from { opacity: 0; transform: translateY(15px); }
		to { opacity: 1; transform: translateY(0); }
	}
	.animate-slide-in {
		animation: slideIn 0.35s cubic-bezier(0.16, 1, 0.3, 1) forwards;
	}
</style>
