<template>
	<div v-if="mediaItem" class="flex w-full">
		<PublicationVideoProcessing
			v-if="MediaStatusUtils.isProcessing(mediaItem.status)"
			v-bind:mediaItem="mediaItem"
		></PublicationVideoProcessing>

		<div v-else class="overflow-hidden w-full">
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

	import VideoPlayer from '@M/components/players/video/VideoPlayer.vue';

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
				MediaStatusUtils: MediaStatusUtils
			};
		},
		components: {
			VideoPlayer: VideoPlayer,
			PublicationVideoProcessing: defineAsyncComponent(() => {
                return import('@M/components/timeline/feed/parts/media/state/PublicationVideoProcessing.vue');
            })
		}
	});
</script>