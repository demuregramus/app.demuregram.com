<template>
	<div class="fixed inset-0 z-50 flex items-end justify-center bg-black/60 backdrop-blur-xs animate-fade-in" @click.self="$emit('close')">
		<!-- Main Bottom Sheet Panel -->
		<div class="relative w-full max-w-md h-[80vh] rounded-t-3xl border-t border-white/10 bg-slate-900/90 backdrop-blur-2xl flex flex-col overflow-hidden animate-slide-up">
			<!-- Handle Bar -->
			<div class="flex justify-center py-3">
				<div class="w-12 h-1.5 rounded-full bg-white/20"></div>
			</div>

			<!-- Title Header -->
			<div class="flex items-center justify-between px-6 pb-4 border-b border-white/5">
				<h3 class="text-title-3 font-semibold text-white">Comments ({{ comments.length }})</h3>
				<button @click="$emit('close')" class="p-1 rounded-full bg-white/5 hover:bg-white/10 text-white/60 transition-colors">
					<SvgIcon name="close" class="size-5"></SvgIcon>
				</button>
			</div>

			<!-- Comments List Scroll Area -->
			<div class="flex-1 overflow-y-auto p-6 flex flex-col gap-4">
				<div v-if="comments.length === 0" class="flex flex-col items-center justify-center h-full text-center py-20">
					<SvgIcon name="message-chat-circle" class="size-12 text-white/20 mb-3"></SvgIcon>
					<p class="text-par-m text-white/50 font-light">No comments yet.</p>
					<p class="text-cap-s text-white/30">Be the first to share your thoughts!</p>
				</div>
				<div v-else v-for="c in comments" :key="c.id" class="flex items-start gap-3 p-3 rounded-xl border border-white/5 bg-white/5 backdrop-blur-md animate-fade-in">
					<img :src="c.user.avatar_url" class="size-10 rounded-full object-cover border border-white/10" />
					<div class="flex-1">
						<div class="flex items-center gap-1.5 mb-1">
							<span class="text-par-s font-semibold text-white/90">{{ c.user.name }}</span>
							<span class="text-cap-s text-white/40">@{{ c.user.username }}</span>
							<span v-if="c.user.is_verified" class="size-3.5 text-brand-900"><VerificationBadge></VerificationBadge></span>
						</div>
						<p class="text-par-s text-white/80 font-light leading-normal">{{ c.text }}</p>
						<span class="block text-cap-s text-white/30 mt-2">{{ c.time }}</span>
					</div>
				</div>
			</div>

			<!-- Comment Composer Input Row -->
			<div class="shrink-0 p-4 border-t border-white/5 bg-black/40 mb-safe-bottom">
				<div class="flex items-center bg-white/5 border border-white/10 rounded-2xl px-4 py-1.5 focus-within:border-brand-900 transition-all duration-300">
					<input type="text" v-model="newComment" @keyup.enter="postComment" placeholder="Add a comment for the community..." class="flex-1 bg-transparent border-0 outline-hidden py-2.5 text-white text-par-s placeholder:text-white/30" />
					<button @click="postComment" :disabled="!newComment.trim()" class="p-2 rounded-xl bg-brand-900 text-white disabled:opacity-45 disabled:cursor-not-allowed hover:bg-emerald-400 transition-colors shadow-lg">
						<SvgIcon name="send-03" class="size-4"></SvgIcon>
					</button>
				</div>
			</div>
		</div>
	</div>
</template>

<script>
	import { defineComponent, ref, reactive } from 'vue';
	import { useAuthStore } from '@M/store/auth/auth.store.js';

	export default defineComponent({
		name: 'CommentsSheet',
		emits: ['close'],
		setup() {
			const authStore = useAuthStore();
			const newComment = ref('');

			const comments = reactive([
				{
					id: 1,
					user: {
						name: 'Emil Williamson',
						username: 'emil_w',
						avatar_url: 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=150',
						is_verified: true
					},
					text: 'Your posts are absolutely mesmerizing! I love the colors and lighting on this shot. 😍📸',
					time: '2 hours ago'
				},
				{
					id: 2,
					user: {
						name: 'Linda Haydon',
						username: 'linda_haydon',
						avatar_url: 'https://images.unsplash.com/photo-1544005313-94ddf0286df2?w=150',
						is_verified: false
					},
					text: 'Wow, this is a masterpiece. Can’t wait for your exclusive video release next week!',
					time: '4 hours ago'
				}
			]);

			const postComment = () => {
				if (!newComment.value.trim()) return;
				
				comments.push({
					id: Date.now(),
					user: {
						name: authStore.userData?.name || 'You',
						username: authStore.userData?.username || 'user',
						avatar_url: authStore.userData?.avatar_url || 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?w=150',
						is_verified: authStore.userData?.is_verified || false
					},
					text: newComment.value,
					time: 'Just now'
				});

				newComment.value = '';
				toastSuccess('Comment added successfully!');
			};

			return {
				comments,
				newComment,
				postComment
			};
		}
	});
</script>

<style scoped>
	@keyframes fadeIn {
		from { opacity: 0; }
		to { opacity: 1; }
	}
	@keyframes slideUp {
		from { transform: translateY(100%); }
		to { transform: translateY(0); }
	}
	.animate-fade-in {
		animation: fadeIn 0.3s ease-out forwards;
	}
	.animate-slide-up {
		animation: slideUp 0.4s cubic-bezier(0.16, 1, 0.3, 1) forwards;
	}
</style>
