<template>
    <div class="block leading-none"
        v-on:drop.prevent="handleFileDrop"
		v-on:dragenter.prevent="state.isDragging = true"
		v-on:dragover.prevent="state.isDragging = true">
        <form class="block" v-on:submit.prevent="submitForm">
            <div class="block px-5 pb-3 pt-6">
                <div class="flex gap-2.5">
                    <div class="shrink-0">
                        <AvatarSmall v-bind:avatarSrc="userData.avatar_url"></AvatarSmall>
                    </div>
                    <div class="flex-1 pb-2">
                        <div class="mb-1">
                            <h4 class="text-par-m font-semibold text-lab-pr2">
                                {{ userData.name }}
                            </h4>
                        </div>
                        <textarea
                            v-on:paste="onMediaPaste"
                            v-on:input="textInputHandler"
                            ref="postTextInputField"
                            v-model="postData.content"
                            class="resize-none w-full min-h-[80px] leading-5 bg-transparent text-par-l text-lab-pr2 pr-4 outline-hidden placeholder:font-light placeholder:text-par-l pt-0.5" 
                        v-bind:placeholder="postTextInputPlaceholder"></textarea>

                        <template v-if="state.emojisMenu.status">
                            <div class="relative">
                                <div class="absolute top-full left-0 w-80 z-50">
                                    <EmojisPicker 
                                        v-on:pick="insertPostEmoji"
                                    v-on:close="state.emojisMenu.close"></EmojisPicker>
                                </div>
                            </div>
                        </template>
                    </div>
                    <div class="shrink-0 opacity-90">
                        <EmojisPickerButton v-on:click.stop="state.emojisMenu.open"></EmojisPickerButton>
                    </div>
                </div>
                <div v-if="isAiGeneratedPost" class="block mb-3">
                    <div class="text-cap-s text-lab-sc font-medium">
                        {{ $t('labels.ai_generated') }}
                    </div>
                </div>
                <MentionsPicker 
                    v-on:select="selectMention" 
                classes="absolute top-0 left-0 w-80 z-50 border border-bord-pr rounded-lg popup-background-tr"></MentionsPicker>
                <template v-if="state.isDragging">
                    <MediaFileDropper v-on:click="state.isDragging = false"></MediaFileDropper>
                </template>
                <template v-else>
                    <div v-if="postHasMedia" class="block mb-3">
                        <template v-if="PostTypeUtils.isImage(postData.type)">
                            <div class="overflow-hidden">
                                <div class="grid grid-cols-3 gap-1">
                                    <div v-for="mediaItem in postMedia" v-bind:key="mediaItem.id" class="relative rounded-md overflow-hidden border border-bord-card">
                                        <MediaBlurOverlay v-if="mediaItem.deleted"></MediaBlurOverlay>

                                        <div v-else class="absolute top-2 right-2 inline-block">
                                            <MediaDeleteButton v-on:click="deletePostMedia(mediaItem)"></MediaDeleteButton>
                                        </div>

                                        <img v-bind:src="mediaItem.source_url" class="w-full aspect-square h-full object-cover bg-fill-tr" alt="Image">
                                    </div>
                                </div>
                            </div>
                        </template>
                        <template v-else-if="PostTypeUtils.isVideo(postData.type)">
                            <PostVideoPreview
                                v-for="mediaItem in postMedia" v-bind:key="mediaItem.id" 
                                v-bind:mediaItem="mediaItem"
                            v-on:delete="deletePostMedia"></PostVideoPreview>
                        </template>
                        <template v-else-if="PostTypeUtils.isGif(postData.type)">
                            <PostGifPreview v-bind:postMedia="postMedia" v-on:delete="deletePostMedia"></PostGifPreview>
                        </template>
                        <template v-else-if="PostTypeUtils.isDocument(postData.type) || PostTypeUtils.isAudio(postData.type)">
                            <PostDocumentPreview v-bind:postMedia="postMedia" v-on:delete="deletePostMedia"></PostDocumentPreview>
                        </template>
                    </div>
                    <div v-else-if="postHasPoll" class="block mb-3">
                        <PostPollForm v-on:remove="deletePostPoll"></PostPollForm>
                    </div>
                    <div v-else-if="postHasLinkSnapshot" class="block mb-3">
                        <PostLinkSnapshotPreview
                            v-bind:key="postLinkSnapshot.id"
                            v-on:delete="deletePostLinkSnapshot"
                        v-bind:linkSnapshot="postLinkSnapshot"></PostLinkSnapshotPreview>
                    </div>
                    <div v-if="postHasQuotedPost" class="block mb-3">
                        <PublicationQuote v-bind:quotedPost="quotedPost" v-bind:key="quotedPost.id"></PublicationQuote>
                    </div>
                </template>

                <!-- Premium Glassmorphic Monetization Settings -->
                <div v-if="userData.is_author" class="mt-4 p-4 rounded-xl border border-white/10 glass-panel bg-white/5 backdrop-blur-md">
                    <div class="flex items-center justify-between mb-3">
                        <div class="flex items-center gap-2">
                            <div class="w-2 h-2 rounded-full bg-white/40 animate-pulse"></div>
                            <span class="text-par-m font-semibold text-white/90">Post Monetization Settings</span>
                        </div>
                        <span class="text-cap-s text-white/60 font-medium">Demure Creator Program</span>
                    </div>

                    <div class="grid grid-cols-3 gap-2 mb-3">
                        <button type="button" @click="monetization.access_control = 'public'" 
                            class="py-2 px-3 rounded-lg border text-center transition-all duration-200 text-cap-s"
                            :class="monetization.access_control === 'public' ? 'border-white/30 bg-white/10 text-white font-semibold' : 'border-white/5 bg-white/5 text-white/60 hover:bg-white/10'">
                            Public (Free)
                        </button>
                        <button type="button" @click="userData.monetization_level >= 3 && !userData.is_disqualified ? monetization.access_control = 'subscribers' : validatePost('Subscribers Only lock is available at Level 3 of the Demure Creator Program.')" 
                            class="py-2 px-3 rounded-lg border text-center transition-all duration-200 text-cap-s"
                            :class="[
                                monetization.access_control === 'subscribers' ? 'border-white/30 bg-white/10 text-white font-semibold' : 'border-white/5 bg-white/5 text-white/60 hover:bg-white/10',
                                (userData.monetization_level < 3 || userData.is_disqualified) ? 'opacity-40 cursor-not-allowed' : ''
                            ]">
                            Subscribers Only
                        </button>
                        <button type="button" @click="userData.monetization_level >= 4 && !userData.is_disqualified ? monetization.access_control = 'paid_unlock' : validatePost('Paid Unlock (PPV) is available at Level 4 of the Demure Creator Program.')" 
                            class="py-2 px-3 rounded-lg border text-center transition-all duration-200 text-cap-s"
                            :class="[
                                monetization.access_control === 'paid_unlock' ? 'border-white/30 bg-white/10 text-white font-semibold' : 'border-white/5 bg-white/5 text-white/60 hover:bg-white/10',
                                (userData.monetization_level < 4 || userData.is_disqualified) ? 'opacity-40 cursor-not-allowed' : ''
                            ]">
                            Paid Unlock (PPV)
                        </button>
                    </div>

                    <div v-if="monetization.access_control === 'paid_unlock'" class="flex items-center gap-3 bg-black/20 p-2.5 rounded-lg border border-white/5">
                        <span class="text-par-s text-white/70">Set Post Unlock Price ($):</span>
                        <input type="number" step="0.01" min="0.49" v-model="monetization.price"
                            class="flex-1 bg-white/5 border border-white/10 rounded px-2.5 py-1 text-par-m text-white focus:outline-none focus:border-white/30" 
                            placeholder="e.g. 4.99" />
                    </div>

                    <div v-if="PostTypeUtils.isVideo(postData.type)" class="mt-3 flex items-center justify-between bg-black/10 p-2 rounded-lg border border-white/5">
                        <div class="flex flex-col">
                            <span class="text-cap-s text-white/70">Enable CPM Ad Monetization (Pre/Mid/Post-roll video ads):</span>
                            <span v-if="userData.monetization_level < 6 || userData.is_disqualified" class="text-[10px] text-white/35 font-light leading-none mt-0.5">Requires Program Level 6</span>
                        </div>
                        <label class="relative inline-flex items-center" :class="(userData.monetization_level < 6 || userData.is_disqualified) ? 'cursor-not-allowed opacity-40' : 'cursor-pointer'">
                            <input type="checkbox" v-model="monetization.is_video_monetized" :disabled="userData.monetization_level < 6 || userData.is_disqualified" class="sr-only peer">
                            <div class="w-9 h-5 bg-white/10 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-white/40"></div>
                        </label>
                    </div>
                </div>
            </div>
            <div class="pb-4 px-5 pt-3">
                <div class="flex items-center mb-5 gap-2.5">
                    <div class="shrink-0 inline-flex relative">
                        <MediaCreateButton v-on:click.stop="state.mainMenu.open" iconName="plus" iconType="solid"></MediaCreateButton>

                        <div class="absolute w-96 top-full left-0 z-50" v-if="state.mainMenu.status">
                            <RichMenu v-outside-click="state.mainMenu.close" v-on:click="state.mainMenu.close">
                                <RichMenuItem
                                    v-on:click="selectImage" 
                                    v-bind:disabled="postMediaButtonStatus(PostType.IMAGE)" 
                                    iconName="image-05"
                                    v-bind:title="$t('editor.main_menu.image.title')"
                                v-bind:description="$t('editor.main_menu.image.description')"></RichMenuItem>
                                <RichMenuItem
                                    v-on:click="selectVideo" 
                                    v-bind:disabled="postMediaButtonStatus(PostType.VIDEO)" 
                                    iconName="video-recorder"
                                    v-bind:title="$t('editor.main_menu.video.title')"
                                v-bind:description="$t('editor.main_menu.video.description')"></RichMenuItem>
                                <RouterLink v-bind:to="{ name: 'live_index' }">
                                    <RichMenuItem
                                        iconName="signal-01"
                                        iconType="line"
                                        trailingIconName="arrow-up-right"
                                        v-bind:title="$t('editor.main_menu.live.title')"
                                    v-bind:description="$t('editor.main_menu.live.description')"></RichMenuItem>
                                </RouterLink>
                                <RichMenuItem
                                    v-on:click="createPoll"
                                    v-bind:disabled="postMediaButtonStatus(PostType.POLL)"
                                    iconName="bar-chart-12"
                                    v-bind:title="$t('editor.main_menu.poll.title')"
                                v-bind:description="$t('editor.main_menu.poll.description')"></RichMenuItem>
                                <RichMenuItem
                                    v-on:click="selectAudio"
                                    v-bind:disabled="postMediaButtonStatus(PostType.AUDIO)"
                                    iconName="music-note-01"
                                    v-bind:title="$t('editor.main_menu.audio.title')"
                                v-bind:description="$t('editor.main_menu.audio.description')"></RichMenuItem>
                                <RichMenuItem
                                    v-on:click="selectDocument"
                                    v-bind:disabled="postMediaButtonStatus(PostType.DOCUMENT)" 
                                    iconName="sticker-square"
                                    v-bind:title="$t('editor.main_menu.document.title')"
                                v-bind:description="$t('editor.main_menu.document.description')"></RichMenuItem>
                                <RichMenuItem
                                    v-on:click="state.recorderMenu.open"
                                    v-bind:disabled="postMediaButtonStatus(PostType.RECORDING)"  
                                    iconName="recording-02"
                                    iconType="line"
                                    v-bind:title="$t('editor.main_menu.recording.title')"
                                    trailingIconName="microphone-01"
                                v-bind:description="$t('editor.main_menu.recording.description')"></RichMenuItem>
                                <RichMenuItem
                                    v-on:click.stop="state.gifMenu.open(); state.mainMenu.close();"
                                    v-bind:disabled="postMediaButtonStatus(PostType.GIF)"  
                                    iconName="gif"
                                    iconType="line"
                                    v-bind:title="$t('editor.main_menu.gif.title')"
                                v-bind:description="$t('editor.main_menu.gif.description')"></RichMenuItem>
                            </RichMenu>
                        </div>
                        <template v-if="state.recorderMenu.status">
                            <div class="absolute top-full left-0 w-80">
                                <PostRecordingForm v-on:uploaded="onAudioRecorded" v-on:close="state.recorderMenu.close"></PostRecordingForm>
                            </div>
                        </template>

                        <template v-if="state.gifMenu.status">
                            <div class="absolute top-full left-0 w-80 z-50">
                                <PostGifForm v-outside-click="state.gifMenu.close" v-on:select="selectGif"></PostGifForm>
                            </div>
                        </template>
                    </div>
                    <span class="w-px h-4 bg-bord-sc"></span>
                    <div class="shrink-0 inline-flex relative">
                        <MediaCreateButton v-on:click="openCheatSheetPanel" iconName="type-01"></MediaCreateButton>
                    </div>
                    <span class="w-px h-4 bg-bord-sc"></span>
                    <div class="shrink-0 inline-flex relative">
                        <MediaCreateButton v-on:click.stop="state.moreMenu.open" iconName="circle-dots"></MediaCreateButton>

                        <div class="absolute top-full left-0 z-50" v-if="state.moreMenu.status">
                            <DropdownMenu v-outside-click="state.moreMenu.close" v-on:click="state.moreMenu.close">
                                <DropdownMenuItem v-on:click="markPostAsSensitive" iconName="alert-triangle" v-bind:textLabel="(isSensitivePost ? $t('editor.unmark_sensitive') : $t('editor.mark_sensitive'))"></DropdownMenuItem>
                                <DropdownMenuItem v-on:click="markPostAsAiGenerated" iconName="cpu-chip-02" v-bind:textLabel="(isAiGeneratedPost ? $t('editor.unmark_ai_generated') : $t('editor.mark_ai_generated'))"></DropdownMenuItem>
                                <Border/>
                                <a v-bind:href="$link('guide_links.publication_rules')" target="_blank">
                                    <DropdownMenuItem
                                        iconName="arrow-up-right"
                                    v-bind:textLabel="$t('editor.publication_guidelines')"></DropdownMenuItem>
                                </a>
                            </DropdownMenu>
                        </div>
                    </div>
                    <template v-if="state.postMediaUploadProgress">
                        <span class="w-px h-4 bg-bord-sc"></span>
                        <div class="shrink-0 inline-flex">
                            <span class="inline-flex text-par-s items-center gap-2 text-lab-sc leading-none disabled:opacity-60">
                                <span class="text-brand-900">{{ $t('labels.uploading') }} <span class="inline-block w-8">{{ state.postMediaUploadProgress }}%</span></span>
                            </span>
                        </div>
                    </template>

                    <div class="ml-auto">
                        <PrimaryTextButton buttonRole="marginal" buttonType="submit" v-bind:loading="state.postSubmitting" v-bind:buttonText="$t('editor.publish')"></PrimaryTextButton>
                    </div>
                </div>
                <div class="block leading-normal">
                    <div class="w-10/12">
                        <p  v-if="userData.is_author" class="text-par-s text-lab-sc">
                            {{ $t('editor.post_privacy') }}
                        </p>
                        <p v-else class="text-par-s text-lab-sc">
                            {{ $t('editor.post_author_note') }} <a v-bind:href="$getRoute('become_author')" class="hover:underline text-brand-900">{{ $t('labels.learn_more') }}</a>
                        </p>
                    </div>
                </div>
            </div>
            <div class="hidden">
                <input v-on:change="onImageSelect" type="file" accept="image/*" ref="postImageFileInput">
                <input v-on:change="onVideoSelect" type="file" accept="video/*" ref="postVideoFileInput">
                <input v-on:change="onDocumentSelect" type="file" ref="postDocumentFileInput">
                <input v-on:change="onAudioSelect" type="file" accept="audio/*" ref="postAudioFileInput">
            </div>
        </form>
        <SensitivePostTape v-if="isSensitivePost"></SensitivePostTape>

        <!-- Full screen glassmorphic loading overlay for AI async processing -->
        <div v-if="state.aiProcessing" class="fixed inset-0 z-[100] bg-black/85 backdrop-blur-xl flex flex-col items-center justify-center p-6 text-center animate-fade-in">
            <div class="relative mb-6">
                <!-- Outer spinning glow ring -->
                <div class="w-20 h-20 rounded-full border-4 border-brand-900/30 border-t-brand-900 animate-spin"></div>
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
</template>

<script>
    import { defineComponent, defineAsyncComponent, onMounted, ref, reactive, computed, nextTick } from 'vue';
    import { PostTypeUtils, PostType } from '@/kernel/enums/post/post.type.js';
    import axios from 'axios';
    
    import { colibriAPI } from '@/kernel/services/api-client/native/index.js';
    import { colibriEventBus } from '@/kernel/events/bus/index.js';
    import { imagePasteHandler } from '@/kernel/events/image-paste/index.js';
    import { useCheatSheet } from '@D/core/composables/cheat-sheet/index.js';
    import { useInputHandlers } from '@/kernel/vue/composables/input/index.js';
    import { useAuthStore } from '@D/store/auth/auth.store.js';
    import { useTimelineStore } from '@D/store/timeline/timeline.store.js';
    import { usePostEditorStore } from '@D/store/timeline/editor.store.js';
    import { useMenu } from '@/kernel/vue/composables/menu/index.js';

    import DropdownButton from '@D/components/general/dropdowns/parts/DropdownButton.vue';
    
    import PrimaryTextButton from '@D/components/inter-ui/buttons/PrimaryTextButton.vue';
    import MediaCreateButton from '@D/components/timeline/editor/buttons/MediaCreateButton.vue';
    import EmojisPickerButton from '@D/components/timeline/editor/buttons/EmojisPickerButton.vue';
    
    import MentionsPicker from '@D/components/mentions/MentionsPicker.vue';
    import DropdownMenu from '@D/components/general/dropdowns/parts/DropdownMenu.vue';
    import DropdownMenuItem from '@D/components/general/dropdowns/parts/DropdownMenuItem.vue';
    import AvatarSmall from '@D/components/general/avatars/AvatarSmall.vue';
    import RichMenu from '@D/components/general/rich-menu/RichMenu.vue';
    import RichMenuItem from '@D/components/general/rich-menu/RichMenuItem.vue';

    export default defineComponent({
        setup: function(props, context) {
            const postImageFileInput = ref(null);
            const postDocumentFileInput = ref(null);
            const postVideoFileInput = ref(null);
            const postAudioFileInput = ref(null);
            const postTextInputField = ref('');
            const ignoredLinkSnapshots = ref([]);

            const { openCheatSheetPanel } = useCheatSheet();
            const { autoResize, insertSymbolAtCaret, matchMention, matchLink, completeText } = useInputHandlers();
            
            const authStore = useAuthStore();
            const timelineStore = useTimelineStore();
            const postEditorStore = usePostEditorStore();
            const userData = computed(() => {
                return authStore.userData;
            });

            const postData = computed(() => {
                return postEditorStore.draftPost;
            });

            const state = reactive({
                postSubmitting: false,
                postMediaUploadProgress: 0,
                isDragging: false,
                isLinkPreviewing: false,
                isFetchingLinkPreview: false,
                skipAi: false,
                aiProcessing: false,
                aiStepIndex: 0,
                moreMenu: useMenu(),
                emojisMenu: useMenu(),
                recorderMenu: useMenu(),
                gifMenu: useMenu(),
                mainMenu: useMenu()
            });

            const monetization = reactive({
                access_control: 'public',
                price: 4.99,
                is_video_monetized: false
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
                                if (postEditorStore.draftPost) {
                                    postData.value.content = postEditorStore.draftPost.content;
                                }
                                state.skipAi = true;
                                postEditorStore.marks.isAiGenerated = true;
                                setTimeout(() => {
                                    if (postTextInputField.value) {
                                        autoResize(postTextInputField.value);
                                    }
                                }, 100);
                                toastSuccess("AI content generated! Please review and publish.");
                            } else {
                                // Fetch completed post details to prepend to feed
                                const hashId = job.result_data.post_hash_id;
                                if (hashId) {
                                    try {
                                        const postRes = await axios.get(`/api/timeline/post/${hashId}`);
                                        const postObj = postRes.data.data?.post;
                                        if (postObj) {
                                            timelineStore.prependPost(postObj);
                                        }
                                    } catch (fetchErr) {
                                        console.error('Error fetching completed post:', fetchErr);
                                    }
                                }
                                
                                postEditorStore.finishEditing();
                                if (postTextInputField.value) {
                                    autoResize(postTextInputField.value);
                                }
                                colibriEventBus.emit('post-editor:close');
                                toastSuccess('AI post compiled and published successfully!');
                            }
                        } else if (job.status === 'failed') {
                            clearInterval(intervalId);
                            state.aiProcessing = false;
                            state.postSubmitting = false;
                            
                            toastError(job.error_message || 'AI content generation failed. Your credits have been refunded.');
                        }
                    } catch (err) {
                        console.error('Error polling AI job status:', err);
                    }
                }, 2500);
            };

            const textInputHandler = function() {
                const mentionMatch = matchMention(postTextInputField.value);

                if(mentionMatch) {
                    colibriEventBus.emit('editor:mention-input', mentionMatch.username);
                }

                if(! state.isLinkPreviewing && ! state.isFetchingLinkPreview) {
                    const linkMatch = matchLink(postTextInputField.value);
                    
                    if(PostTypeUtils.isText(postData.value.type) && linkMatch && ! ignoredLinkSnapshots.value.includes(linkMatch)) {
                        // If the link has already been previewed and ignored, don't preview it again
                        // This is to prevent spamming the API with the same link over and over

                        state.isFetchingLinkPreview = true;

                        colibriAPI().postEditor().with({
                            url: linkMatch
                        }).sendTo('link/preview').then((response) => {

                            // Using nextTick to ensure reactivity updates are processed
                            nextTick(() => {
                                postEditorStore.setLinkSnapshot(response.data.data);
                            });

                            state.isLinkPreviewing = true;
                            state.isFetchingLinkPreview = false;
                        }).catch((error) => {
                            state.isLinkPreviewing = false;
                            state.isFetchingLinkPreview = false;
                        });
                    }
                }

                autoResize(postTextInputField.value);
            }

            const resetFileInputTags = () => {
                postImageFileInput.value.value = '';
                postDocumentFileInput.value.value = '';
                postVideoFileInput.value.value = '';
                postAudioFileInput.value.value = '';
            }

            onMounted(async function() {
                await postEditorStore.fetchDraftPost();
            });

            const uploadPostMedia = (mediaFile, type = 'image') => {
                const formData = new FormData();
                formData.append(type, mediaFile);

                colibriAPI().postEditor().with(formData).withHeaders({
                    'Content-Type': 'multipart/form-data'
                }).uploadProgress((progressEvent) => {                    
                    state.postMediaUploadProgress = Math.round((progressEvent.loaded / progressEvent.total) * 100);
                }).sendTo(`media/${type}/upload`).then((response) => {

                    postEditorStore.fetchDraftPost();

                    state.postMediaUploadProgress = 0;

                    resetFileInputTags();

                }).catch((error) => {
                    toastError(error.response.data.message);

                    state.postMediaUploadProgress = 0;

                    resetFileInputTags();
                });
            }

			const getFormSubmitData = () => {
                let formData = {
                    content: postData.value.content,
                    marks: {
                        is_sensitive: postEditorStore.isSensitive,
                        is_ai_generated: postEditorStore.isAiGenerated
                    },
                    access_control: monetization.access_control,
                    price: monetization.price,
                    is_video_monetized: monetization.is_video_monetized,
                    skip_ai: state.skipAi || (postData.value.relations?.media?.length > 0)
                };

                if(PostTypeUtils.isPoll(postData.value.type)) {
                    formData['poll_options'] = postData.value.relations.poll.choices;
                }

                if(postEditorStore.quotedPost) {
                    formData['quoted_post_id'] = postEditorStore.quotedPost.id;
                }

                // Add video edits if video media is present
                const mediaItem = postData.value.relations?.media?.[0];
                if (mediaItem && mediaItem.metadata?.video_edits) {
                    formData.video_edits = mediaItem.metadata.video_edits;
                }

                return formData;
            }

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
                        postData.value.content = data.draft.content;
                        state.skipAi = true;
                        postEditorStore.marks.isAiGenerated = true;
                        state.postSubmitting = false;
                        toastSuccess("AI content generated! Please review and publish.");
                        return;
                    }

                    timelineStore.prependPost(data);
                    
                    autoResize(postTextInputField.value);

                    postEditorStore.finishEditing();

                    colibriEventBus.emit('post-editor:close');
                }).catch((error) => {
                    const errorMsg = error.response?.data?.message || 'Error occurred during publishing.';
                    toastError(errorMsg);

                    if(PostTypeUtils.isPoll(postData.value.type)) {
                        postEditorStore.validatePollOptions(error.response.data.errors);
                    }
                    state.postSubmitting = false;
                });

                if (!state.aiProcessing) {
                    state.postSubmitting = false;
                }
            }

            const selectDocument = () => {
                postDocumentFileInput.value.click();
            }

            const selectImage = () => {
                postImageFileInput.value.click();
            }

            const selectAudio = () => {
                postAudioFileInput.value.click();
            }

            const selectVideo = () => {
                postVideoFileInput.value.click();
            }

            const createPoll = () => {
                colibriAPI().postEditor().sendTo('poll/create').then((response) => {
                    postEditorStore.fetchDraftPost();
                });
            };

            const selectGif = (gifItem) => {
                colibriAPI().postEditor().with({
                    id: gifItem.id
                }).sendTo('gif/create').then((response) => {
                    postEditorStore.fetchDraftPost();
                }).catch((error) => {
                    toastError(error.response.data.message);
                });

                state.gifMenu.close();
            };

            return {
                state: state,
                userData: userData,
                postData: postData,
                currentAiStepMessage: currentAiStepMessage,
                estimatedCost: estimatedCost,
                monetization: monetization,
                textInputHandler: textInputHandler,
                postTextInputField: postTextInputField,
                PostTypeUtils: PostTypeUtils,
                PostType: PostType,
                openCheatSheetPanel: openCheatSheetPanel,
                onImageSelect: (event) => {
                    uploadPostMedia(event.target.files[0], 'image');
                },
                onAudioSelect: (event) => {
                    uploadPostMedia(event.target.files[0], 'audio');
                },
                onVideoSelect: (event) => {
                    uploadPostMedia(event.target.files[0], 'video');
                },
                onDocumentSelect: (event) => {
                    uploadPostMedia(event.target.files[0], 'document');
                },
                onAudioRecorded: (audioFile) => {
                    state.recorderMenu.close();

                    uploadPostMedia(audioFile, 'audio');
                },
                onMediaPaste: (event) => {
                    imagePasteHandler(event, (imageFile) => {
                        uploadPostMedia(imageFile, 'image');
                    });
                },
                submitForm: submitForm,
                deletePostMedia: (mediaItem) => {
                    mediaItem.deleted = true;

                    colibriAPI().postEditor().with({
                        id: mediaItem.id
                    }).delete('media/delete').then((response) => {
                        postEditorStore.fetchDraftPost();
                    });
                },
                deletePostLinkSnapshot: () => {
                    ignoredLinkSnapshots.value.push(postData.value.relations.link_snapshot.url);

                    colibriAPI().postEditor().delete('link/delete').then(() => {
                        postEditorStore.deleteLinkSnapshot();
                        state.isLinkPreviewing = false;
                    });
                },
                deletePostPoll: () => {
                    colibriAPI().postEditor().delete('poll/delete').then(() => {
                        postEditorStore.fetchDraftPost();
                    });
                },
                deletePostGif: () => {
                    postEditorStore.resetDraftPost();
                },
                postHasMedia: computed(() => {
                    return postData.value.relations?.media?.length;
                }),
                postHasPoll: computed(() => {
                    return postData.value.relations?.poll;
                }),
                postHasLinkSnapshot: computed(() => {
                    if(postData.value.relations?.link_snapshot) {
                        return true;
                    }

                    return false;
                }),
                postHasQuotedPost: computed(() => {
                    return postEditorStore.quotedPost !== null;
                }),
                postMedia: computed(() => {
                    return postData.value.relations.media;
                }),
                quotedPost: computed(() => {
                    return postEditorStore.quotedPost;
                }),
                postLinkSnapshot: computed(() => {
                    return postData.value.relations.link_snapshot;
                }),
                selectGif: selectGif,
                createPoll: createPoll,
                selectImage: selectImage,
                selectVideo: selectVideo,
                selectAudio: selectAudio,
                selectDocument: selectDocument,
                postImageFileInput: postImageFileInput,
                postVideoFileInput: postVideoFileInput,
                postDocumentFileInput: postDocumentFileInput,
                postAudioFileInput: postAudioFileInput,
                postTextInputPlaceholder: computed(() => {
                    if(PostTypeUtils.isPoll(postData.value.type)) {
                        return __t('editor.post_poll_input_placeholder');
                    }
                    else{
                        return __t('editor.post_text_input_placeholder');
                    }
                }),
                postMediaButtonStatus: (postType = null) => {
                    if (state.postSubmitting) {
                        return true;
                    }
                    else if(state.recorderMenu.status && PostTypeUtils.isRecording(postType)) {
                        return false;
                    }
                    else if(state.recorderMenu.status) {
                        return true;
                    }
                    else{
                        if(PostTypeUtils.isText(postData.value.type)) {
                            return false;
                        }
                        else{
                            if (PostTypeUtils.isImage(postData.value.type) && PostTypeUtils.isImage(postType)) {
                                return false;
                            }

                            return !!postData.value.type;
                        }
                    }
                },
                insertPostEmoji: (emojiSymbol) => {
                    postData.value.content = insertSymbolAtCaret(postTextInputField.value, emojiSymbol);
                    postTextInputField.value.focus();
                },
                handleFileDrop: (event) => {
                    state.isDragging = false;

					const droppedFile = event.dataTransfer.files[0];

					if (droppedFile) {
						if (droppedFile.type.startsWith('image')) {
                            uploadPostMedia(droppedFile, 'image');
                        }
                        else if(droppedFile.type.startsWith('video')) {
                            uploadPostMedia(droppedFile, 'video');
                        }
					}
                },
                validatePost: (message) => {
                    toastError(message);
                },
                markPostAsSensitive: postEditorStore.markPostAsSensitive,
                markPostAsAiGenerated: postEditorStore.markPostAsAiGenerated,
                isSensitivePost: computed(() => {
                    return postEditorStore.isSensitive;
                }),
                isAiGeneratedPost: computed(() => {
                    return postEditorStore.isAiGenerated;
                }),
                selectMention: (username) => {
					let mentionMatch = matchMention(postTextInputField.value);

					if(mentionMatch) {
						postData.value.content = completeText(postTextInputField.value, {
							completable: `@${username}`,
							start: mentionMatch.start,
							end: mentionMatch.end
						});

						postTextInputField.value.focus();
					}
                }
            };
        },
        components: {
            PrimaryTextButton: PrimaryTextButton,
            MediaCreateButton: MediaCreateButton,
            DropdownButton: DropdownButton,
            DropdownMenu: DropdownMenu,
            AvatarSmall: AvatarSmall,
            DropdownMenuItem: DropdownMenuItem,
            MentionsPicker: MentionsPicker,
            RichMenu: RichMenu,
            RichMenuItem: RichMenuItem,
            EmojisPickerButton: EmojisPickerButton,
            MediaDeleteButton: defineAsyncComponent(() => {
                return import('@D/components/timeline/editor/buttons/MediaDeleteButton.vue');
            }),
            MediaBlurOverlay: defineAsyncComponent(() => {
                return import('@D/components/timeline/editor/animations/MediaBlurOverlay.vue');
            }),
            PostPollForm: defineAsyncComponent(() => {
                return import('@D/components/timeline/editor/poll/PostPollForm.vue');
            }),
            PostGifForm: defineAsyncComponent(() => {
                return import('@D/components/timeline/editor/gif/PostGifForm.vue');
            }),
            PostRecordingForm: defineAsyncComponent(() => {
                return import('@D/components/timeline/editor/recording/PostRecordingForm.vue');
            }),
            PostGifPreview: defineAsyncComponent(() => {
                return import('@D/components/timeline/editor/preview/gif/PostGifPreview.vue');
            }),
            PostDocumentPreview: defineAsyncComponent(() => {
                return import('@D/components/timeline/editor/preview/document/PostDocumentPreview.vue');
            }),
            PostVideoPreview: defineAsyncComponent(() => {
                return import('@D/components/timeline/editor/preview/video/PostVideoPreview.vue');
            }),
            SensitivePostTape: defineAsyncComponent(() => {
                return import('@D/components/timeline/editor/assets/SensitivePostTape.vue');
            }),
            MediaFileDropper: defineAsyncComponent(() => {
                return import('@D/components/timeline/editor/parts/MediaFileDropper.vue');
            }),
            EmojisPicker: defineAsyncComponent(() => {
                return import('@D/components/emojis/EmojisPicker.vue');
            }),
            PublicationQuote: defineAsyncComponent(() => {
                return import('@D/components/timeline/feed/parts/quote/PublicationQuote.vue');
            }),
            PostLinkSnapshotPreview: defineAsyncComponent(() => {
                return import('@D/components/timeline/editor/preview/link/PostLinkSnapshotPreview.vue');
            })
        }
    });
</script>