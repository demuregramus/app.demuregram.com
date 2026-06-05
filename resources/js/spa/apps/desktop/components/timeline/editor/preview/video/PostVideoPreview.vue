<template>
	<div class="bg-black border border-bord-card flex justify-center rounded-2xl max-h-[620px] overflow-hidden relative shadow-lg">
		<template v-if="mediaItem.deleted">
			<MediaBlurOverlay></MediaBlurOverlay>
		</template>

		<template v-else>
			<!-- Edit Video Button -->
			<div class="absolute top-4 left-4 inline-block z-10">
				<button type="button" @click="openStudio" class="bg-[#10b981] hover:bg-[#059669] text-black font-bold text-xs px-3.5 py-1.5 rounded-full flex items-center gap-1.5 shadow-lg shadow-[#10b981]/25 active:scale-95 transition-all">
					<svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
						<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
					</svg>
					Edit Video
				</button>
			</div>

			<div class="absolute top-4 right-4 inline-block z-10">
				<MediaDeleteButton v-on:click="$emit('delete', mediaItem)"></MediaDeleteButton>
			</div>
		</template>

		<div class="w-full">
			<img v-bind:src="mediaItem.thumbnail_url" class="w-full h-full object-cover" alt="Image">
		</div>

		<div class="from-black/60 to-transparent bg-gradient-to-t absolute bottom-0 left-0 right-0 px-4 pb-4 pt-6 flex items-center justify-between z-10">
			<VideoDurationTime v-bind:videoDuration="mediaItem.metadata.duration"></VideoDurationTime>
			<span v-if="mediaItem.metadata?.video_edits" class="text-[10px] bg-[#10b981]/25 text-[#10b981] border border-[#10b981]/30 font-semibold px-2 py-0.5 rounded-md flex items-center gap-1">
				<span class="w-1 h-1 rounded-full bg-[#10b981] animate-ping"></span>
				Custom Edits Applied
			</span>
		</div>
	</div>

	<!-- Premium Creative Video Studio Overlay Modal -->
	<VideoEditorStudio
		v-if="showStudio"
		:videoUrl="mediaItem.source_url"
		:initialEdits="mediaItem.metadata?.video_edits || {}"
		@save="onSaveEdits"
		@close="showStudio = false"
	></VideoEditorStudio>
</template>

<script>
	import { defineComponent, ref } from 'vue';

	import MediaBlurOverlay from '@D/components/timeline/editor/animations/MediaBlurOverlay.vue';
	import MediaDeleteButton from '@D/components/timeline/editor/buttons/MediaDeleteButton.vue';
	import VideoDurationTime from '@/kernel/vue/components/media/video/VideoDurationTime.vue';
	import VideoEditorStudio from '@/kernel/vue/components/media/video/VideoEditorStudio.vue';

	export default defineComponent({
		props: {
			mediaItem: {
				type: Object,
				required: true
			}
		},
		emits: ['delete'],
		setup: function(props, context) {
			const showStudio = ref(false);

			const openStudio = () => {
				showStudio.value = true;
			};

			const onSaveEdits = (edits) => {
				if (props.mediaItem) {
					if (!props.mediaItem.metadata) {
						props.mediaItem.metadata = {};
					}
					props.mediaItem.metadata.video_edits = edits;
				}
				showStudio.value = false;
			};

			return {
				showStudio,
				openStudio,
				onSaveEdits
			};
		},
		components: {
			MediaBlurOverlay: MediaBlurOverlay,
			MediaDeleteButton: MediaDeleteButton,
			VideoDurationTime: VideoDurationTime,
			VideoEditorStudio: VideoEditorStudio
		}
	});
</script>