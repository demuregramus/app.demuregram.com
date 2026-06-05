<template>
	<div v-if="mediaItem" class="flex w-full">
		<PublicationVideoProcessing
			v-if="MediaStatusUtils.isProcessing(mediaItem.status)"
			v-bind:mediaItem="mediaItem"
			v-bind:isPortrait="isPortrait"
		></PublicationVideoProcessing>
		<div v-else
			v-bind:class="[isPortrait ? 'w-72' : 'w-full']"
			class="bg-fill-pr block border border-bord-card rounded-xl overflow-hidden"
		>
			<VideoPlayer
				v-bind:thumbnailUrl="mediaItem.thumbnail_url"
				v-bind:duration="mediaItem.metadata?.duration || 0"
				v-bind:videoUrl="mediaItem.source_url"
			></VideoPlayer>
		</div>
	</div>
</template>

<script>
	import { defineComponent, computed, defineAsyncComponent } from 'vue';
	import { MediaStatusUtils } from '@/kernel/enums/post/media.status.js';

	import VideoPlayer from '@D/components/players/video/VideoPlayer.vue';

	export default defineComponent({
		props: {
			postMedia: {
                type: [Object, Array],
                default: () => ({})
            }
		},
		setup: function(props) {
			const mediaItem = computed(() => {
				if (!props.postMedia) return null;
				if (Array.isArray(props.postMedia)) {
					return props.postMedia.length > 0 ? props.postMedia[0] : null;
				}
				const values = Object.values(props.postMedia);
				return values.length > 0 ? values[0] : null;
			});

			return {
				mediaItem: mediaItem,
				MediaStatusUtils: MediaStatusUtils,
				isPortrait: computed(() => {
					return mediaItem.value && mediaItem.value.metadata ? mediaItem.value.metadata.is_portrait : false;
				})
			};
		},
		components: {
			VideoPlayer: VideoPlayer,
			PublicationVideoProcessing: defineAsyncComponent(() => {
                return import('@D/components/timeline/feed/parts/media/state/PublicationVideoProcessing.vue');
            })
		}
	});
</script>