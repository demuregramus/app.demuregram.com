<template>
	<div class="flex flex-col fixed inset-0 z-50 bg-bg-pr" v-bind:class="{ 'pb-5': $isStandalone() }">
		<div class="shrink-0">
			<Toolbar v-bind:title="$t('editor.new_post')" v-on:close="leaveEditor"></Toolbar>
		</div>
		<Border height="h-2" opacity="opacity-60"></Border>
		<div class="flex-1 overflow-y-auto">
			<div class="flex flex-col h-full">
				<div class="flex-1">
					<textarea ref="contentInput"
						v-model="postData.content"
						v-on:input="textInputHandler"
						class="resize-none py-4 px-6 h-full w-full leading-normal bg-transparent text-title-3 text-lab-pr2 outline-hidden placeholder:font-light placeholder:text-title-3" 
					v-bind:placeholder="$t('editor.post_text_input_placeholder')"></textarea>
				</div>
				<div class="shrink-0">
					<template v-if="postHasMedia">
						<template v-if="PostTypeUtils.isImage(postData.type)">
							<PostImagePreview v-bind:postMedia="postMedia" v-on:delete="deletePostMedia"></PostImagePreview>
						</template>
						<template v-if="PostTypeUtils.isVideo(postData.type)">
							<PostVideoPreview v-bind:postMedia="postMedia" v-on:delete="deletePostMedia"></PostVideoPreview>
						</template>
						<template v-else-if="PostTypeUtils.isDocument(postData.type) || PostTypeUtils.isAudio(postData.type)">
                            <PostDocumentPreview v-bind:postMedia="postMedia" v-on:delete="deletePostMedia"></PostDocumentPreview>
                        </template>

						<template v-else-if="PostTypeUtils.isGif(postData.type)">
                            <PostGifPreview v-bind:postMedia="postMedia" v-on:delete="deletePostMedia"></PostGifPreview>
                        </template>
					</template>
				</div>

				<!-- Premium Mobile Glassmorphic Monetization Settings -->
				<div v-if="userData.is_author" class="mx-6 my-4 p-4 rounded-xl border border-white/10 glass-panel bg-white/5 backdrop-blur-md">
					<div class="flex items-center justify-between mb-3">
						<span class="text-par-m font-semibold text-white/90">Post Monetization Settings</span>
						<span class="text-cap-s text-white/60 font-medium">Demure Creator Program</span>
					</div>

					<div class="grid grid-cols-3 gap-2 mb-3">
						<button type="button" @click="monetization.access_control = 'public'" 
							class="py-2 px-2 rounded-lg border text-center transition-all duration-200 text-cap-s"
							:class="monetization.access_control === 'public' ? 'border-white/30 bg-white/10 text-white font-semibold' : 'border-white/5 bg-white/5 text-white/60'">
							Public (Free)
						</button>
						<button type="button" @click="userData.monetization_level >= 3 && !userData.is_disqualified ? monetization.access_control = 'subscribers' : validatePost('Subscribers Only lock is available at Level 3 of the Demure Creator Program.')" 
							class="py-2 px-2 rounded-lg border text-center transition-all duration-200 text-cap-s"
							:class="[
								monetization.access_control === 'subscribers' ? 'border-white/30 bg-white/10 text-white font-semibold' : 'border-white/5 bg-white/5 text-white/60',
								(userData.monetization_level < 3 || userData.is_disqualified) ? 'opacity-40 cursor-not-allowed' : ''
							]">
							Subscribers Only
						</button>
						<button type="button" @click="userData.monetization_level >= 4 && !userData.is_disqualified ? monetization.access_control = 'paid_unlock' : validatePost('Paid Unlock (PPV) is available at Level 4 of the Demure Creator Program.')" 
							class="py-2 px-2 rounded-lg border text-center transition-all duration-200 text-cap-s"
							:class="[
								monetization.access_control === 'paid_unlock' ? 'border-white/30 bg-white/10 text-white font-semibold' : 'border-white/5 bg-white/5 text-white/60',
								(userData.monetization_level < 4 || userData.is_disqualified) ? 'opacity-40 cursor-not-allowed' : ''
							]">
							Paid Unlock (PPV)
						</button>
					</div>

					<div v-if="monetization.access_control === 'paid_unlock'" class="flex items-center gap-2 bg-black/20 p-2 rounded-lg border border-white/5">
						<span class="text-cap-s text-white/70">Price ($):</span>
						<input type="number" step="0.01" min="0.49" v-model="monetization.price"
							class="flex-1 bg-white/5 border border-white/10 rounded px-2 py-1 text-par-m text-white focus:outline-none focus:border-white/30" 
							placeholder="e.g. 4.99" />
					</div>

					<div v-if="PostTypeUtils.isVideo(postData.type)" class="mt-3 flex items-center justify-between bg-black/10 p-2 rounded-lg border border-white/5">
						<div class="flex flex-col">
							<span class="text-cap-s text-white/70">CPM Ad Monetization:</span>
							<span v-if="userData.monetization_level < 6 || userData.is_disqualified" class="text-[10px] text-white/35 font-light leading-none mt-0.5">Requires Program Level 6</span>
						</div>
						<label class="relative inline-flex items-center" :class="(userData.monetization_level < 6 || userData.is_disqualified) ? 'cursor-not-allowed opacity-40' : 'cursor-pointer'">
							<input type="checkbox" v-model="monetization.is_video_monetized" :disabled="userData.monetization_level < 6 || userData.is_disqualified" class="sr-only peer">
							<div class="w-9 h-5 bg-white/10 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-white/40"></div>
						</label>
					</div>
				</div>
			</div>
		</div>
		<div v-if="state.uploadProgress">
			<div class="flex">
				<div class="flex-1 bg-fill-tr h-1">
					<div class="bg-green-900 min-w-10 h-full" v-bind:style="{ width: state.uploadProgress + '%' }"></div>
				</div>
			</div>
		</div>
		<div class="shrink-0 px-6 pt-4 pb-4 mb-safe-bottom">
			<div class="flex gap-2 items-center mb-2 -translate-x-1.5">
				<PrimaryIconButton v-on:click="selectImage" v-bind:disabled="postMediaButtonStatus(PostType.IMAGE)" iconName="image-01" iconType="line" buttonColor="text-lab-pr3"></PrimaryIconButton>
				<PrimaryIconButton v-on:click="selectVideo" v-bind:disabled="postMediaButtonStatus(PostType.VIDEO)" iconName="video-recorder" iconType="line" buttonColor="text-lab-pr3"></PrimaryIconButton>
				<PrimaryIconButton v-on:click="selectAudio" v-bind:disabled="postMediaButtonStatus(PostType.AUDIO)" iconName="music-note-01" iconType="line" buttonColor="text-lab-pr3"></PrimaryIconButton>
				<PrimaryIconButton v-on:click="createPoll" v-bind:disabled="postMediaButtonStatus(PostType.POLL)" iconName="bar-chart-12" iconType="line" buttonColor="text-lab-pr3"></PrimaryIconButton>
				<PrimaryIconButton v-on:click="toggleGifPicker" v-bind:disabled="postMediaButtonStatus(PostType.GIF)" iconName="gif" iconType="line" buttonColor="text-lab-pr3"></PrimaryIconButton>

				<div class="ml-auto opacity-80">
					<PrimaryIconButton v-bind:disabled="submitButtonStatus" v-on:click="submitForm" iconName="send-03" buttonColor="text-lab-pr2"></PrimaryIconButton>
				</div>
			</div>

			<p class="text-par-s text-red-900 mb-2" v-if="validationError">
				{{ validationError }}
			</p>
			
			<p  v-if="userData.is_author" class="text-par-s text-lab-sc">
				{{ $t('editor.post_privacy') }}
			</p>
			<p v-else class="text-par-s text-lab-sc">
				{{ $t('editor.post_author_note') }} <a v-bind:href="$getRoute('become_author')" class="hover:underline text-brand-900">{{ $t('labels.learn_more') }}</a>
			</p>
		</div>

		<div class="hidden">
			<input v-on:change="onImageSelect" type="file" accept="image/*" ref="imageFileInput">
			<input v-on:change="onVideoSelect" type="file" accept="video/*" ref="videoFileInput">
			<input v-on:change="onAudioSelect" type="file" accept="audio/*" ref="audioFileInput">
		</div>

		<!-- Full screen glassmorphic loading overlay for AI async processing -->
		<div v-if="state.aiProcessing" class="fixed inset-0 z-[100] bg-black/85 backdrop-blur-xl flex flex-col items-center justify-center p-6 text-center animate-fade-in">
			<div class="relative mb-6">
				<!-- Outer spinning glow ring -->
				<div class="size-20 rounded-full border-4 border-brand-900/30 border-t-brand-900 animate-spin"></div>
				<!-- Inner rotating gear or icon -->
				<div class="absolute inset-0 flex items-center justify-center">
					<span class="text-3xl animate-pulse">🤖</span>
				</div>
			</div>
			
			<h3 class="text-title-3 font-extrabold text-white mb-2">Demure AI Creative Studio</h3>
			<p class="text-par-m text-brand-900 font-semibold animate-pulse mb-6">{{ currentAiStepMessage }}</p>
			
			<div class="max-w-xs bg-white/5 rounded-xl border border-white/10 p-3.5 flex items-center gap-3">
				<span class="text-base">💎</span>
				<div class="text-left">
					<p class="text-[10px] text-white/40 uppercase font-bold">Estimated Cost</p>
					<p class="text-cap-s text-white/80">{{ estimatedCost }} credits consumed</p>
				</div>
			</div>
		</div>
	</div>


	<GIFPicker v-on:select="selectGif" v-if="state.isGifPickerOpen" v-on:close="state.isGifPickerOpen = false"></GIFPicker>

	<PollEditor v-if="postHasPoll" v-on:leave="leaveEditor"></PollEditor>
</template>

<script>
	import { defineComponent, reactive, ref, defineAsyncComponent, computed, onMounted } from 'vue';
	import { useRouter, useRoute } from 'vue-router';
	import { useInputHandlers } from '@/kernel/vue/composables/input/index.js';
	import { colibriAPI } from '@/kernel/services/api-client/native/index.js';
	import { usePostEditorStore } from '@M/store/timeline/editor.store.js';
	import { useAuthStore } from '@M/store/auth/auth.store.js';
	import { PostTypeUtils, PostType } from '@/kernel/enums/post/post.type.js';
	import { colibriSounds } from '@/kernel/services/sounds/index.js';
	import axios from 'axios';

	import Toolbar from '@M/components/layout/Toolbar.vue';
	import PrimaryIconButton from '@M/components/inter-ui/buttons/PrimaryIconButton.vue';

	export default defineComponent({
		setup: function() {
			const postEditorStore = usePostEditorStore();
			const imageFileInput = ref(null);
			const videoFileInput = ref(null);
			const audioFileInput = ref(null);
			const contentInput = ref(null);
			const authStore = useAuthStore();
			const router = useRouter();
			const route = useRoute();
			const validationError = ref(null);
			const { autoResize } = useInputHandlers();

			const postData = computed(() => {
                return postEditorStore.draftPost;
            });

			const userData = computed(() => {
				return authStore.userData;
			});

			const state = reactive({
				postSubmitting: false,
				uploadProgress: 0,
				isGifPickerOpen: false,
				skipAi: false,
				aiProcessing: false,
				aiStepIndex: 0,
			});

			const estimatedCost = ref(0);

			const aiStepMessages = [
				"Analyzing prompt intent and aesthetic categories...",
				"Allocating secure GPU vault resources...",
				"Synthesizing creative content structures...",
				"Rendering high-fidelity pixels and captions...",
				"Deducting credits and compiling final post structure..."
			];

			const currentAiStepMessage = computed(() => {
				return aiStepMessages[state.aiStepIndex % aiStepMessages.length];
			});

			const monetization = reactive({
				access_control: 'public',
				price: 4.99,
				is_video_monetized: false
			});

			let validationTimeout = null;
			const validatePost = (message) => {
				// TODO: Add validation error to the editor store
				// Improve UX in future.

				validationError.value = message;

				if (validationTimeout) {
					clearTimeout(validationTimeout);
				}

				validationTimeout = setTimeout(() => {
					validationError.value = null;
				}, 3000);

				try {
					colibriSounds.uiFeedback();
					
					navigator.vibrate([150, 50, 150]);

				} catch (error) {
					//
				}
			}

			const getFormSubmitData = () => {
                let formData = {
                    content: postData.value.content,
                    access_control: monetization.access_control,
                    price: monetization.price,
                    is_video_monetized: monetization.is_video_monetized,
                    skip_ai: state.skipAi || (postData.value.relations?.media?.length > 0)
                };

                // Add video edits if video media is present
                const mediaItem = postData.value.relations?.media?.[0];
                if (mediaItem && mediaItem.metadata?.video_edits) {
                    formData.video_edits = mediaItem.metadata.video_edits;
                }

                return formData;
            }

			onMounted(async function() {
                await postEditorStore.fetchDraftPost();
				if (route.query.preselect === 'video') {
					setTimeout(() => {
						if (videoFileInput.value) {
							videoFileInput.value.click();
						}
					}, 500);
				}
            });

			const uploadMedia = (mediaFile, type = 'image') => {
                const formData = new FormData();
                formData.append(type, mediaFile);

                colibriAPI().postEditor().with(formData).withHeaders({
                    'Content-Type': 'multipart/form-data'
                }).uploadProgress((progressEvent) => {                    
                    state.uploadProgress = Math.round((progressEvent.loaded / progressEvent.total) * 100);
                }).sendTo(`media/${type}/upload`).then((response) => {

                    postEditorStore.fetchDraftPost();

                    state.uploadProgress = 0;

                    resetFileInputTags();

                }).catch((error) => {
                    validatePost(error.response.data.message);

                    state.uploadProgress = 0;

                    resetFileInputTags();
                });
            }

			const pollJobStatus = (jobId) => {
				let intervalId = setInterval(async () => {
					state.aiStepIndex++;
					
					try {
						const res = await axios.get(`/api/ai/credits/jobs/${jobId}/status`);
						const job = res.data.data;
						
						if (job.status === 'completed') {
							clearInterval(intervalId);
							state.aiProcessing = false;
							state.postSubmitting = false;
							
							if (job.publish_mode === 'review') {
								await postEditorStore.fetchDraftPost();
								state.skipAi = true;
								setTimeout(() => {
									if (contentInput.value) {
										autoResize(contentInput.value);
									}
								}, 100);
								toastSuccess("AI content generated! Please review and publish.");
							} else {
								postEditorStore.finishEditing();
								autoResize(contentInput.value);
								leaveEditor();
								toastSuccess('AI post compiled and published successfully!');
							}
						} else if (job.status === 'failed') {
							clearInterval(intervalId);
							state.aiProcessing = false;
							state.postSubmitting = false;
							
							validatePost(job.error_message || 'AI content generation failed. Your credits have been refunded.');
						}
					} catch (err) {
						console.error('Error polling AI job status:', err);
					}
				}, 2500);
			};

			const submitForm = async () => {
                state.postSubmitting = true;
                
                await colibriAPI().postEditor().with(getFormSubmitData()).sendTo('create').then((response) => {
                    const data = response.data.data;

                    if (data && data.is_async) {
                        state.aiProcessing = true;
                        estimatedCost.value = data.cost;
                        state.aiStepIndex = 0;
                        pollJobStatus(data.job_id);
                        return;
                    }

                    if (data && data.is_review) {
                        postEditorStore.setDraftPost(data.draft);
                        state.skipAi = true;
                        state.postSubmitting = false;
                        toastSuccess("AI content generated! Please review and publish.");
                        return;
                    }

					postEditorStore.finishEditing();

                    autoResize(contentInput.value);

					leaveEditor();

					toastSuccess(__t('toast.post_published'));
                }).catch((error) => {
                    const errorMsg = error.response?.data?.message || 'Error occurred during publishing.';
                    validatePost(errorMsg);
                    state.postSubmitting = false;
                });

                if (!state.aiProcessing) {
                    state.postSubmitting = false;
                }
            }

			const resetFileInputTags = () => {
                imageFileInput.value.value = '';
            }

			const leaveEditor = () => {
				router.go(-1);
			}

			return {
				leaveEditor: leaveEditor,
				state: state,
				monetization: monetization,
				currentAiStepMessage: currentAiStepMessage,
				estimatedCost: estimatedCost,
				PostTypeUtils: PostTypeUtils,
				PostType: PostType,
				userData: userData,
				submitForm: submitForm,
				validationError: validationError,
				postData: postData,
				contentInput: contentInput,
				videoFileInput: videoFileInput,
				imageFileInput: imageFileInput,
				audioFileInput: audioFileInput,
				textInputHandler: function() {
					autoResize(contentInput.value);
				},
				onImageSelect: function(event) {
					uploadMedia(event.target.files[0], 'image');
				},
				onAudioSelect: function(event) {
					uploadMedia(event.target.files[0], 'audio');
				},
				onVideoSelect: function(event) {
					uploadMedia(event.target.files[0], 'video');
				},
				selectImage: function() {
					imageFileInput.value.click();
				},
				selectAudio: function() {
					audioFileInput.value.click();
				},
				selectVideo: function() {
					videoFileInput.value.click();
				},
				postHasMedia: computed(() => {
                    return postData.value.relations?.media?.length;
                }),
				postHasPoll: computed(() => {
                    return postData.value.relations?.poll;
                }),
				postMedia: computed(() => {
                    return postData.value.relations.media;
                }),
				selectGif: (gifItem) => {
					colibriAPI().postEditor().with({
						id: gifItem.id
					}).sendTo('gif/create').then((response) => {
						postEditorStore.fetchDraftPost();
					}).catch((error) => {
						validatePost(error.response.data.message);
					});

					state.isGifPickerOpen = false;
				},
				createPoll: () => {
					colibriAPI().postEditor().sendTo('poll/create').then((response) => {
						postEditorStore.fetchDraftPost();
					}).catch((error) => {
						validatePost(error.response.data.message);
					});
				},
				submitButtonStatus: computed(() => {
					return state.postSubmitting || state.uploadProgress;
				}),
				postMediaButtonStatus: (postType = null) => {
                    // Disable media button if post is being submitted
                    if (state.postSubmitting || state.uploadProgress) {
                        return true;
                    }
                    else {
                        // For text posts, media button is always enabled
                        if(PostTypeUtils.isText(postData.value.type)) {
                            return false;
                        }
                        else {
                            // For image posts, enable media button only if both
							// current and target types are images

                            if (PostTypeUtils.isImage(postData.value.type) && PostTypeUtils.isImage(postType)) {
                                return false;
                            }

                            // Otherwise disable if post type is set
                            return !!postData.value.type;
                        }
                    }
                },
				deletePostMedia: (mediaItem) => {
                    mediaItem.deleted = true;

                    colibriAPI().postEditor().with({
                        id: mediaItem.id
                    }).delete('media/delete').then((response) => {
                        postEditorStore.fetchDraftPost();
                    });
                },
				toggleGifPicker: () => {
					state.isGifPickerOpen = !state.isGifPickerOpen;
				}
			};
		},
		components: {
			Toolbar: Toolbar,
			PrimaryIconButton: PrimaryIconButton,
			PostImagePreview: defineAsyncComponent(() => {
				return import('@M/views/editors/post/parts/preview/PostImagePreview.vue');
			}),
			PostVideoPreview: defineAsyncComponent(() => {
				return import('@M/views/editors/post/parts/preview/PostVideoPreview.vue');
			}),
			PostDocumentPreview: defineAsyncComponent(() => {
				return import('@M/views/editors/post/parts/preview/PostDocumentPreview.vue');
			}),
			PostGifPreview: defineAsyncComponent(() => {
				return import('@M/views/editors/post/parts/preview/PostGifPreview.vue');
			}),
			GIFPicker: defineAsyncComponent(() => {
                return import('@M/components/gif/GIFPicker.vue');
            }),
			PollEditor: defineAsyncComponent(() => {
                return import('@M/views/editors/post/parts/poll/PollEditor.vue');
            }),
		}
	});
</script>