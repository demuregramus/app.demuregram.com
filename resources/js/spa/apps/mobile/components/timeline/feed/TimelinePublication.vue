<template>
    <div class="base-publication min-h-40 border-b border-b-bord-tr">
        <div class="pt-4 max-w-full">
            <div class="flex overflow-hidden mb-2 px-4">
                <div class="flex-1 pr-2">
                    <PublicationHeader v-bind:postData="postData"></PublicationHeader>
                </div>
                <div class="shrink-0">
                    <div class="relative leading-none">
                        <div class="opacity-30 hover:opacity-100">
                            <DropdownButton v-on:click.stop="state.mainMenu.open"></DropdownButton>
                        </div>
                    </div>
                </div>
            </div>
            <div class="max-w-full">
                <template v-if="postHasContent">
                    <div class="overflow-hidden mb-4 px-4">
                        <PublicationText v-bind:postContent="postContent"></PublicationText>
                    </div>
                </template>
                <!-- If the post is locked and not accessible, render the premium glass paywall -->
                <div class="overflow-hidden mb-4 px-4" v-if="!postData.is_accessible">
                    <div class="glass-paywall-container relative w-full overflow-hidden rounded-2xl border border-white/10 shadow-[0_8px_32px_0_rgba(0,0,0,0.37)] bg-gradient-to-br from-black/40 to-black/20 p-6 flex flex-col items-center justify-center text-center backdrop-blur-xl min-h-[300px]">
                        <!-- Radial glow backgrounds for high-end VisionOS look -->
                        <div class="absolute -top-24 -left-24 w-48 h-48 bg-emerald-500/10 rounded-full blur-3xl pointer-events-none"></div>
                        <div class="absolute -bottom-24 -right-24 w-48 h-48 bg-emerald-500/10 rounded-full blur-3xl pointer-events-none"></div>

                        <!-- Shimmering Lock Icon -->
                        <div class="relative mb-4 flex items-center justify-center w-14 h-14 rounded-full bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 shadow-[0_0_15px_rgba(16,185,129,0.15)]">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-6 h-6 animate-pulse">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                            </svg>
                        </div>

                        <!-- Title & Subtitle -->
                        <h4 class="text-white text-lg font-bold mb-1 tracking-wide uppercase text-xs text-emerald-400">DEMURE PREMIUM CONTENT</h4>
                        <h3 class="text-white text-xl font-bold mb-2">Unlock Exclusive Media</h3>
                        <p class="text-white/60 text-sm max-w-sm mb-6 leading-relaxed font-normal">
                            This premium publication contains locked content from <span class="text-white font-medium">@{{ postData.relations.user.name }}</span>. Support the creator to view.
                        </p>

                        <!-- CTAs -->
                        <div class="flex flex-col gap-3 w-full max-w-md justify-center">
                            <!-- Unlock Post Button -->
                            <button v-if="postData.price > 0" 
                                    v-on:click.stop="triggerConfirmUnlock" 
                                    v-bind:disabled="state.isUnlocking"
                                    class="w-full inline-flex items-center justify-center px-5 py-3 rounded-xl bg-emerald-500 hover:bg-emerald-600 disabled:bg-emerald-500/50 text-white font-semibold text-sm transition-all duration-300 shadow-[0_4px_20px_rgba(16,185,129,0.3)] hover:shadow-[0_4px_25px_rgba(16,185,129,0.5)] transform active:scale-95">
                                <span v-if="state.isUnlocking" class="inline-flex items-center gap-2">
                                    <svg class="animate-spin h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                    </svg>
                                    Unlocking...
                                </span>
                                <span v-else>Unlock Post for ${{ postData.price.toFixed(2) }}</span>
                            </button>

                            <!-- Subscription Button -->
                            <button v-on:click.stop="triggerConfirmSubscribe" 
                                    v-bind:disabled="state.isSubscribing"
                                    class="w-full inline-flex items-center justify-center px-5 py-3 rounded-xl bg-white/10 hover:bg-white/20 disabled:bg-white/5 border border-white/20 text-white font-semibold text-sm transition-all duration-300 transform active:scale-95">
                                <span v-if="state.isSubscribing" class="inline-flex items-center gap-2">
                                    <svg class="animate-spin h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                    </svg>
                                    Joining...
                                </span>
                                <span v-else>Join Fan Club ($9.99/mo)</span>
                            </button>
                        </div>
                    </div>
                </div>
                <div class="mb-2" v-else-if="PostTypeUtils.isMedia(postData.type)">
                    <template v-if="PostTypeUtils.isImage(postData.type)">
                        <div v-on:click="lightboxImages" class="cursor-pointer">
                            <PublicationImage v-bind:isSensitive="isSensitive" v-bind:key="postData.hash_id" v-bind:postMedia="postMedia"></PublicationImage>
                        </div>
                    </template>
                    <template v-if="PostTypeUtils.isGif(postData.type)">
                        <PublicationGif v-bind:postMedia="postMedia"></PublicationGif>
                    </template>
                    <template v-else-if="PostTypeUtils.isVideo(postData.type)">
                        <PublicationVideo v-bind:postMedia="postMedia"></PublicationVideo>
                    </template>
                    <template v-else-if="PostTypeUtils.isAudio(postData.type)">
                        <PublicationAudio v-bind:postMedia="postMedia" v-bind:key="postData.id"></PublicationAudio>
                    </template>
                    <template v-else-if="PostTypeUtils.isDocument(postData.type)">
                        <PublicationDocument v-bind:postMedia="postMedia"></PublicationDocument>
                    </template>
                </div>
                <div class="overflow-hidden mb-4" v-else-if="PostTypeUtils.isPoll(postData.type)">
                    <PublicationPoll v-bind:postPoll="postPoll"></PublicationPoll>
                </div>
                <div v-else-if="postLinkSnapshot" class="overflow-hidden mb-2 px-4">
                    <a v-bind:href="postLinkSnapshot.url" target="_blank">
                        <LinkSnapshot v-bind:linkSnapshot="postLinkSnapshot"></LinkSnapshot>
                    </a>
                </div>
                <div v-else-if="postData.meta.is_quoting" class="overflow-hidden mb-2 px-4">
                    <PublicationQuote v-if="quotedPost" v-bind:quotedPost="quotedPost" v-bind:key="postData.id"></PublicationQuote>
                    <PublicationQuotePlaceholder v-else></PublicationQuotePlaceholder>
                </div>
                <div class="px-4" v-if="postReactions.length">
                    <ReactionsViewer v-on:add="addReaction" v-bind:reactions="postReactions"></ReactionsViewer>
                </div>
                <div class="pr-4 pl-3 mb-3">
                    <div class="flex items-center gap-1.5">
                        <div class="shrink-0 relative leading-zero">
                            <PrimaryIconButton v-on:click.stop="state.reactionMenu.open" buttonColor="text-lab-pr2" iconSize="6" iconName="heart-rounded" iconType="line"></PrimaryIconButton>
                        </div>
                        <div class="shrink-0 leading-zero relative">
                            <PrimaryIconButton v-on:click.stop="state.shareMenu.open" buttonColor="text-lab-pr2" iconSize="6" iconName="share-06" iconType="line"></PrimaryIconButton>
                        </div>
                        <div class="shrink-0 leading-zero relative">
                            <div class="inline-flex items-center">
                                <PrimaryIconButton 
                                    v-on:click.stop="state.commentsMenu.open"
                                    buttonColor="text-lab-pr2"
                                    iconSize="6"
                                    iconName="message-circle-02"
                                iconType="line"></PrimaryIconButton>

                                <span v-if="postData.comments_count.raw" class="text-lab-pr2 text-sm font-medium">
                                    {{ postData.comments_count.formatted }}
                                </span>
                            </div>
                        </div>
                        <div class="shrink-0 ml-auto">
                            <ViewsCounter v-bind:counterValue="postData.views_count.formatted"></ViewsCounter>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    

    <PublicationReactions v-if="state.reactionMenu.status"
        v-on:add="addReaction"
    v-on:close="state.reactionMenu.close"></PublicationReactions>

    <PublicationShare v-if="state.shareMenu.status"
        v-bind:postLink="postLink"
        v-on:close="state.shareMenu.close"></PublicationShare>

    <PublicationComments v-bind:postData="postData" v-if="state.commentsMenu.status" v-on:close="state.commentsMenu.close"></PublicationComments>

    <ActionSheet v-if="state.mainMenu.status" v-on:close="state.mainMenu.close" v-bind:isMuted="true">
        <div v-on:click.stop="state.mainMenu.close" class="h-full overflow-y-auto">
            <div class="mb-4">
                <ActionSheetReactions v-on:add="addReaction"></ActionSheetReactions>
            </div>

            <div class="mb-4">
                <ActionSheetGroup>
                    <ActionSheetItem
                        v-on:click="state.reactionMenu.open"
                        iconName="heart-rounded"
                    v-bind:textLabel="$t('dd.add_reaction')"></ActionSheetItem>
        
                    <RouterLink v-bind:to="{ name: 'publication_index', params: { hash_id: postData.hash_id }}">
                        <ActionSheetItem v-bind:notLast="true" iconName="arrow-up-right" v-bind:textLabel="$t('dd.post.open_post')"></ActionSheetItem>
                    </RouterLink>
            
                    <ActionSheetItem
                        v-on:click="bookmarkPost"
                        v-bind:iconName="postData.meta.activity.bookmarked ? 'bookmark-minus' : 'bookmark'"
                    v-bind:textLabel="postData.meta.activity.bookmarked ? $t('dd.post.unbookmark') : $t('dd.post.bookmark')"></ActionSheetItem>
                </ActionSheetGroup>
            </div>
            <div class="mb-4">
                <ActionSheetGroup>
                    <ActionSheetItem v-on:click="state.shareMenu.open" iconName="share-06" v-bind:textLabel="$t('dd.post.share')"></ActionSheetItem>
                    <ActionSheetItem v-on:click="copyLink" iconName="copy-06" v-bind:textLabel="$t('dd.post.copy_link')"></ActionSheetItem>
                    <ActionSheetItem
                        v-if="postHasContent"
                        v-on:click="copyContent"
                        iconName="type-01"
                    v-bind:textLabel="$t('dd.copy_text')"></ActionSheetItem>
                </ActionSheetGroup>
            </div>
            <ActionSheetGroup>
                <template v-if="canDeletePost">
                    <ActionSheetItem v-on:click="$emit('delete', postData)" itemColor="text-red-900" iconName="trash-04" v-bind:textLabel="$t('dd.post.delete_post')"></ActionSheetItem>
                </template>
                <template v-if="canReportPost">
                    <ActionSheetItem v-on:click="reportPost" itemColor="text-red-900" iconName="annotation-alert" v-bind:textLabel="$t('dd.post.report_post')"></ActionSheetItem>
                </template>
            </ActionSheetGroup>
        </div>
    </ActionSheet>

    <ConfirmationDialog v-if="state.showConfirmDialog"
        v-bind:actionType="state.confirmActionType"
        v-bind:creatorName="postData.relations.user.name"
        v-bind:price="state.confirmPrice"
        v-on:confirm="executeConfirmedAction"
        v-on:cancel="state.showConfirmDialog = false"></ConfirmationDialog>
</template>

<script>
    import { defineComponent, defineAsyncComponent, reactive, computed, ref } from 'vue';
    import { PostTypeUtils } from '@/kernel/enums/post/post.type.js';
    import { colibriEventBus } from '@/kernel/events/bus/index.js';
    import { colibriAPI } from '@/kernel/services/api-client/native/index.js';
    import { colibriTranslator } from '@/kernel/services/translator/index.js';
    import { useLightboxStore } from '@M/store/lightbox/lightbox.store.js';
    import { useMenu } from '@/kernel/vue/composables/menu/index.js';
    import { AxiosAuth } from '@/kernel/services/axios/index.js';

	// Mobile components
	import PublicationHeader from '@M/components/timeline/feed/parts/PublicationHeader.vue';
    import PublicationText from '@M/components/timeline/feed/parts/text/PublicationText.vue';
    import PublicationImage from '@M/components/timeline/feed/parts/media/PublicationImage.vue';
    import PublicationVideo from '@M/components/timeline/feed/parts/media/PublicationVideo.vue';
    import PublicationGif from '@M/components/timeline/feed/parts/media/PublicationGif.vue';
    import PublicationDocument from '@M/components/timeline/feed/parts/media/PublicationDocument.vue';
    import PublicationPoll from '@M/components/timeline/feed/parts/poll/PublicationPoll.vue';
    import DropdownButton from '@M/components/general/dropdowns/DropdownButton.vue';
    import LinkSnapshot from '@M/components/media/links/LinkSnapshot.vue';
    import PrimaryIconButton from '@M/components/inter-ui/buttons/PrimaryIconButton.vue';
    import ViewsCounter from '@/kernel/vue/components/general/counters/ViewsCounter.vue';
    import ActionSheet from '@M/components/general/sheets/ActionSheet.vue';
    import ActionSheetItem from '@M/components/general/sheets/ActionSheetItem.vue';
    import ActionSheetGroup from '@M/components/general/sheets/ActionSheetGroup.vue';
    import ActionSheetReactions from '@M/components/general/sheets/ActionSheetReactions.vue';
    import PublicationComments from '@M/components/timeline/feed/parts/comments/PublicationComments.vue';
    import ConfirmationDialog from '@M/components/general/dialogs/ConfirmationDialog.vue';

    // This component is used to display a publication in the timeline feed.
    // It is used in the BookmarksPostsPage component.
    // Changes to this component will affect the timeline feed and the bookmarks page.

    export default defineComponent({
        props: {
            postData: {
                type: Object,
                default: {}
            }
        },
        emits: ['delete'],
        setup: function(props) {
            const lightboxStore = useLightboxStore();

            const state = reactive({
                shareMenu: useMenu(),
                commentsMenu: useMenu(),
                reactionMenu: useMenu(),
                mainMenu: useMenu(),
                isUnlocking: false,
                isSubscribing: false,
                showConfirmDialog: false,
                confirmActionType: 'unlock',
                confirmPrice: 0
            });
            
            const postData = computed(() => {
                return props.postData;
            });

            const postLink = computed(() => {
                return base_url(`publication/${postData.value.hash_id}`);
            });

            const postContent = computed(() => {
                return postData.value.content;
            });

            const unlockPost = () => {
                if (state.isUnlocking) return;
                state.isUnlocking = true;
                AxiosAuth.post('monetization/posts/' + postData.value.id + '/unlock')
                    .then((response) => {
                        toastSuccess(response.data.message || 'Post unlocked successfully!');
                        // Re-fetch post data to update media and other attributes in place
                        AxiosAuth.get('timeline/post/' + postData.value.hash_id)
                            .then((res) => {
                                if (res.data && res.data.data && res.data.data.post) {
                                    Object.assign(props.postData, res.data.data.post);
                                }
                            })
                            .catch((err) => {
                                console.error('Error re-fetching post details:', err);
                            })
                            .finally(() => {
                                state.isUnlocking = false;
                            });
                    })
                    .catch((error) => {
                        toastError(error.response?.data?.message || 'Failed to unlock post.');
                        state.isUnlocking = false;
                    });
            };

            const subscribeCreator = () => {
                if (state.isSubscribing) return;
                state.isSubscribing = true;
                AxiosAuth.post('monetization/creators/' + postData.value.relations.user.id + '/subscribe')
                    .then((response) => {
                        toastSuccess(response.data.message || 'Subscribed successfully!');
                        // Re-fetch post data to update media and other attributes in place
                        AxiosAuth.get('timeline/post/' + postData.value.hash_id)
                            .then((res) => {
                                if (res.data && res.data.data && res.data.data.post) {
                                    Object.assign(props.postData, res.data.data.post);
                                }
                            })
                            .catch((err) => {
                                console.error('Error re-fetching post details:', err);
                            })
                            .finally(() => {
                                state.isSubscribing = false;
                            });
                    })
                    .catch((error) => {
                        toastError(error.response?.data?.message || 'Failed to subscribe.');
                        state.isSubscribing = false;
                    });
            };

            const triggerConfirmUnlock = () => {
                state.confirmActionType = 'unlock';
                state.confirmPrice = postData.value.price || 5.00;
                state.showConfirmDialog = true;
            };

            const triggerConfirmSubscribe = () => {
                state.confirmActionType = 'subscribe';
                state.confirmPrice = 10.00;
                state.showConfirmDialog = true;
            };

            const executeConfirmedAction = () => {
                state.showConfirmDialog = false;
                if (state.confirmActionType === 'unlock') {
                    unlockPost();
                } else {
                    subscribeCreator();
                }
            };

            return {
                triggerConfirmUnlock,
                triggerConfirmSubscribe,
                executeConfirmedAction,
                unlockPost: unlockPost,
                subscribeCreator: subscribeCreator,
                postContent: postContent,
                PostTypeUtils: PostTypeUtils,
                postData: postData,
                state: state,
                postHasContent: computed(() => {
                    return postData.value.content.length;
                }),
				postLink: postLink,
                quotedPost: computed(() => {
                    return postData.value.relations.quoted_post;
                }),
                postMedia: computed(() => {
                    return postData.value.relations.media;
                }),
                postPoll: computed(() => {
                    return postData.value.relations.poll;
                }),
                isSensitive: computed(() => {
                    return postData.value.meta.is_sensitive;
                }),
                postLinkSnapshot: computed(() => {
                    return postData.value.relations.link_snapshot;
                }),
                postReactions: computed(() => {
                    return postData.value.relations.reactions;
                }),
                canDeletePost: computed(() => {
                    return postData.value.meta.permissions.can_delete;
                }),
                canReportPost: computed(() => {
                    return postData.value.meta.permissions.can_report;
                }),
                addReaction: (reactionId) => {
                    state.reactionMenu.close();

                    colibriAPI().userTimeline().with({
                        unified_id: reactionId,
                        post_id: postData.value.id
                    }).sendTo('post/reaction/add').then((response) => {
                        postData.value.relations.reactions = response.data.data;
                    }).catch((error) => {
                        if (error.response) {
                            toastError(error.response.data.message);
                        }
                    });
                },
                lightboxImages: () => {
                    lightboxStore.add({
                        albumName: `${postData.value.relations.user.name} ${postData.value.relations.user.caption}`,
                        date: postData.value.date.iso,
                        images: postData.value.relations.media.map((item) => {
                            return item.source_url;
                        })
                    });
                },
                reportPost: () => {
                    colibriEventBus.emit('report:open', {
                        type: 'post',
                        reportableId: postData.value.id
                    });
                },
                bookmarkPost: () => {
                    colibriAPI().userTimeline().with({
                        id: postData.value.id
                    }).sendTo('post/bookmarks/add').then((response) => {
                        postData.value.meta.activity.bookmarked = response.data.data.bookmarked;

                        if(response.data.data.bookmarked) {
                            toastSuccess(__t('toast.post.bookmarked'));
                        }
                        else {
                            toastError(__t('toast.post.unbookmarked'));
                        }
                    }).catch((error) => {
                        if (error.response) {
                            toastError(error.response.data.message);
                        }
                    });
                },
                copyLink: () => {
                    try {
                        navigator.clipboard.writeText(postLink.value).then(() => {
                            toastSuccess(__t('toast.post.link_copied'));
                        });
                    } catch (error) {
                        toastError(error);
                    }
                },
                copyContent: () => {
                    try {
                        navigator.clipboard.writeText(postContent.value).then(() => {
                            toastSuccess(__t('toast.post.content_copied'));
                        });
                    } catch (error) {
                        toastError(error);
                    }
                }
            }
        },
        components: {
			PublicationHeader: PublicationHeader,
            PublicationText: PublicationText,
            PublicationImage: PublicationImage,
            PublicationVideo: PublicationVideo,
            PublicationGif: PublicationGif,
            PublicationDocument: PublicationDocument,
            ActionSheetReactions: ActionSheetReactions,
            PublicationPoll: PublicationPoll,
            DropdownButton: DropdownButton,
            LinkSnapshot: LinkSnapshot,
            PrimaryIconButton: PrimaryIconButton,
            ViewsCounter: ViewsCounter,
            ActionSheet: ActionSheet,
            ActionSheetItem: ActionSheetItem,
            ActionSheetGroup: ActionSheetGroup,
            PublicationComments: PublicationComments,
            ConfirmationDialog: ConfirmationDialog,
            ReactionsViewer: defineAsyncComponent(() => {
                return import('@/kernel/vue/components/reactions/ReactionsViewer.vue');
            }),
            PublicationShare: defineAsyncComponent(() => {
				return import('@M/components/timeline/feed/parts/share/PublicationShare.vue');
			}),
            PublicationReactions: defineAsyncComponent(() => {
				return import('@M/components/timeline/feed/parts/reactions/PublicationReactions.vue');
			}),
            PublicationAudio: defineAsyncComponent(() => {
				return import('@M/components/timeline/feed/parts/media/PublicationAudio.vue');
			}),
            PublicationQuote: defineAsyncComponent(() => {
                return import('@M/components/timeline/feed/parts/quote/PublicationQuote.vue');
            }),
            PublicationQuotePlaceholder: defineAsyncComponent(() => {
                return import('@M/components/timeline/feed/parts/quote/PublicationQuotePlaceholder.vue');
            }),
		}
    });
</script>