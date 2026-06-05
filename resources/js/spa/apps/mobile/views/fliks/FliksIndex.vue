<template>
	<div class="relative min-h-screen md:h-screen bg-neutral-950 flex flex-col justify-between overflow-hidden select-none select-none-touch md:p-6 md:flex-row md:items-center md:justify-center md:gap-8">
		
		<!-- Massive Blurred Backdrop for Desktop Viewports (premium glassmorphism) -->
		<div class="hidden md:block absolute inset-0 size-full pointer-events-none transition-all duration-700 ease-in-out scale-110 blur-3xl opacity-30 animate-fade-in" :style="{ backgroundImage: `url(${reels[currentIndex]?.cover_url})`, backgroundSize: 'cover', backgroundPosition: 'center' }"></div>
		
		<!-- Viewport Shell (aspect-ratio locked centered frame on desktop, full-screen on mobile) -->
		<div class="relative w-full h-full md:w-[400px] md:h-[800px] md:aspect-[9/16] md:rounded-2xl md:border md:border-white/15 md:shadow-2xl md:shadow-brand-900/10 overflow-hidden bg-black shrink-0">
			
			<!-- Loading State Skeleton -->
			<div v-if="isLoading" class="absolute inset-0 size-full flex flex-col items-center justify-center bg-neutral-950 gap-4 z-40">
				<div class="size-12 rounded-full border-4 border-brand-900/20 border-t-brand-900 animate-spin"></div>
				<span class="text-cap-s font-semibold text-white/50 tracking-wider uppercase animate-pulse">Loading Fliks...</span>
			</div>

			<!-- Main Vertical Slider Container -->
			<div v-else-if="reels.length" class="absolute inset-0 w-full h-full flex flex-col transition-transform duration-500 ease-out" :style="{ transform: `translateY(-${currentIndex * 100}%)` }" @mousedown="onDragStart" @mousemove="onDragMove" @mouseup="onDragEnd" @mouseleave="onDragEnd" @touchstart="onTouchStart" @touchmove="onTouchMove" @touchend="onTouchEnd">
				<!-- Video Slides -->
				<div v-for="(reel, index) in reels" :key="reel.id" class="relative w-full h-full shrink-0 overflow-hidden" @dblclick="onDoubleTap($event, index)">
					<!-- Video/Image Background Container -->
					<div class="absolute inset-0 size-full flex items-center justify-center bg-black">
						<!-- Premium HTML5 Video Player -->
						<video
							v-if="reel.video_url"
							:ref="el => { if (el) videoRefs[index] = el }"
							:src="reel.video_url"
							:poster="reel.cover_url"
							class="absolute inset-0 size-full object-cover opacity-90 filter brightness-90 saturate-110"
							loop
							muted
							playsinline
							webkit-playsinline
							@click="togglePlay(index)"
						></video>
						<!-- Fallback Static Cover image -->
						<img v-else :src="reel.cover_url" class="absolute inset-0 size-full object-cover opacity-90 filter brightness-90 saturate-110" />
						
						<!-- Semi-transparent overlay to keep text highly legible -->
						<div class="absolute inset-0 bg-gradient-to-t from-black/90 via-transparent to-black/50 pointer-events-none"></div>
					</div>

					<!-- Visual Play/Pause Indicator Overlay -->
					<div v-if="!reel.isPlaying && reel.video_url" class="absolute inset-0 flex items-center justify-center z-10 pointer-events-none">
						<div class="size-16 rounded-full bg-black/50 border border-white/10 flex items-center justify-center text-white backdrop-blur-md animate-ping-once">
							<svg xmlns="http://www.w3.org/2000/svg" fill="currentColor" viewBox="0 0 24 24" class="size-8 translate-x-0.5">
								<path d="M8 5v14l11-7z" />
							</svg>
						</div>
					</div>

					<!-- Huge Double Tap Floating Heart popups -->
					<div v-for="h in doubleTapHearts" :key="h.id" v-if="h.slideIndex === index" class="absolute size-24 pointer-events-none flex items-center justify-center animate-heart-pop text-red-500" :style="{ left: `${h.x - 48}px`, top: `${h.y - 48}px` }">
						<SvgIcon name="heart" class="size-full fill-current"></SvgIcon>
					</div>

					<!-- Bottom Reels Content Info Column -->
					<div class="absolute bottom-16 left-0 right-16 p-6 z-20 flex flex-col gap-3">
						<div class="flex items-center gap-2">
							<img :src="reel.creator_avatar" class="size-10 rounded-full object-cover border-2 border-brand-900" />
							<div class="flex flex-col">
								<div class="flex items-center gap-1">
									<span class="text-par-m font-bold text-white">@{{ reel.creator_username }}</span>
									<span class="size-4 text-brand-900"><VerificationBadge></VerificationBadge></span>
								</div>
								<span class="text-cap-s text-white/60">Demure Author</span>
							</div>
						</div>
						<p class="text-par-s text-white/95 font-light leading-relaxed mb-1">{{ reel.caption }}</p>
						
						<!-- Scrolling Soundtrack Ticker Marquee -->
						<div class="flex items-center gap-2 text-white/80 bg-black/45 border border-white/5 py-1.5 px-3 rounded-full w-fit max-w-[220px] overflow-hidden">
							<SvgIcon name="music-note-01" class="size-4 animate-spin-slow text-brand-900"></SvgIcon>
							<div class="text-cap-s font-medium whitespace-nowrap animate-marquee">
								{{ reel.audio_name }} &bull; {{ reel.audio_name }}
							</div>
						</div>
					</div>

					<!-- Floating Right Sidebar Actions Column -->
					<div class="absolute bottom-20 right-4 z-20 flex flex-col items-center gap-5">
						<!-- Like Action Button -->
						<button @click="toggleLike(index)" class="flex flex-col items-center group">
							<div class="size-12 rounded-full bg-black/40 backdrop-blur-md border border-white/10 flex items-center justify-center text-white transition-all duration-300 group-hover:scale-110" :class="{ 'text-red-500 border-red-500/30 bg-red-500/10': reel.is_liked }">
								<SvgIcon name="heart" class="size-6" :class="{ 'fill-current': reel.is_liked }"></SvgIcon>
							</div>
							<span class="text-cap-s font-semibold text-white/90 mt-1 shadow-sm">{{ reel.likes_count }}</span>
						</button>

						<!-- Comment Action Button -->
						<button @click="openComments" class="flex flex-col items-center group">
							<div class="size-12 rounded-full bg-black/40 backdrop-blur-md border border-white/10 flex items-center justify-center text-white transition-all duration-300 group-hover:scale-110">
								<SvgIcon name="message-chat-circle" class="size-6"></SvgIcon>
							</div>
							<span class="text-cap-s font-semibold text-white/90 mt-1 shadow-sm">{{ reel.comments_count }}</span>
						</button>

						<!-- Share Action Button -->
						<button @click="shareReel(index)" class="flex flex-col items-center group">
							<div class="size-12 rounded-full bg-black/40 backdrop-blur-md border border-white/10 flex items-center justify-center text-white transition-all duration-300 group-hover:scale-110">
								<SvgIcon name="send-03" class="size-6"></SvgIcon>
							</div>
							<span class="text-cap-s font-semibold text-white/90 mt-1 shadow-sm">Share</span>
						</button>

						<!-- Gifting Action Button -->
						<button @click="openGifting(index)" class="flex flex-col items-center group mt-2">
							<div class="size-13 rounded-full bg-gradient-to-tr from-amber-500 via-yellow-400 to-amber-300 p-0.5 shadow-lg shadow-amber-500/25 animate-bounce-slow transition-all duration-300 group-hover:scale-115">
								<div class="size-full bg-black/85 rounded-full flex items-center justify-center text-amber-400 font-semibold">
									🎁
								</div>
							</div>
							<span class="text-cap-s font-bold text-amber-400 mt-1 text-center leading-none">Gift</span>
						</button>
					</div>
				</div>
			</div>

			<!-- Empty State Fallback -->
			<div v-else class="absolute inset-0 size-full flex flex-col items-center justify-center bg-neutral-950 p-6 text-center gap-4 z-40">
				<span class="text-4xl">🎬</span>
				<h3 class="text-title-3 font-bold text-white">No Fliks Yet</h3>
				<p class="text-par-s text-white/60 max-w-xs">Be the first to upload an amazing vertical video reel to the platform!</p>
				<RouterLink v-bind:to="{ name: 'post_editor', query: { preselect: 'video' } }" class="mt-2 px-6 py-2.5 rounded-full bg-brand-900 text-white font-bold text-par-s shadow-lg shadow-brand-900/30 hover:bg-brand-950 transition-all">
					Upload Your First Flik
				</RouterLink>
			</div>

			<!-- Top Layer Overlay Controls -->
			<div class="absolute top-6 left-6 right-6 flex items-center justify-between z-30">
				<span class="text-title-3 font-extrabold tracking-wider text-white uppercase bg-black/20 backdrop-blur-md px-3 py-1 rounded-lg">Fliks</span>
				<div class="flex items-center gap-3">
					<!-- Glassmorphic Upload Flik Button -->
					<RouterLink v-bind:to="{ name: 'post_editor', query: { preselect: 'video' } }" class="flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-brand-900 hover:bg-brand-950 text-white font-bold text-cap-s shadow-lg shadow-brand-900/30 transition-all duration-300 hover:scale-105 active:scale-95 cursor-pointer backdrop-blur-md border border-brand-900/40">
						<SvgIcon name="video-recorder" class="size-4"></SvgIcon>
						<span>Upload Flik</span>
					</RouterLink>

					<div class="flex gap-2">
						<div class="size-2.5 rounded-full cursor-pointer transition-all duration-300" v-for="(r, i) in reels" :key="'indicator-' + i" :class="currentIndex === i ? 'bg-brand-900 scale-125 shadow-[0_0_8px_rgba(16,185,129,0.7)]' : 'bg-white/30'" @click="currentIndex = i"></div>
					</div>
				</div>
			</div>
		</div>

		<!-- Premium Desktop Side-Control Panel (visible only on desktop, explaining keyboard hotkeys) -->
		<div class="hidden md:flex flex-col gap-6 p-6 w-[280px] bg-slate-900/40 border border-white/5 backdrop-blur-md rounded-2xl shrink-0 z-20">
			<div>
				<h4 class="text-title-3 font-bold text-white flex items-center gap-2">
					<span class="animate-pulse text-brand-900">●</span> Live Reels
				</h4>
				<p class="text-par-s text-white/60 mt-1">Experience immersive vertical video reels right from your desktop.</p>
			</div>

			<RouterLink v-bind:to="{ name: 'post_editor', query: { preselect: 'video' } }" class="w-full flex items-center justify-center gap-2 py-3 rounded-xl bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-600 hover:to-teal-600 text-white font-bold text-par-m shadow-lg shadow-emerald-500/25 transition-all duration-300 hover:scale-[1.03] active:scale-[0.98]">
				<SvgIcon name="video-recorder" class="size-5"></SvgIcon>
				<span>Upload New Flik</span>
			</RouterLink>

			<div class="flex flex-col gap-3 border-t border-white/5 pt-4">
				<span class="text-cap-s font-semibold text-white/40 uppercase tracking-widest">Keyboard Controls</span>
				<div class="flex items-center justify-between text-par-s">
					<span class="text-white/80">Next Reel</span>
					<kbd class="px-2 py-1 bg-white/10 rounded border border-white/10 text-white text-cap-s font-mono">↓</kbd>
				</div>
				<div class="flex items-center justify-between text-par-s">
					<span class="text-white/80">Previous Reel</span>
					<kbd class="px-2 py-1 bg-white/10 rounded border border-white/10 text-white text-cap-s font-mono">↑</kbd>
				</div>
				<div class="flex items-center justify-between text-par-s">
					<span class="text-white/80">Double-Tap to Like</span>
					<kbd class="px-2 py-1 bg-white/10 rounded border border-white/10 text-white text-cap-s font-mono">Double Click</kbd>
				</div>
			</div>
		</div>

		<!-- Child Sheet Teleports -->
		<Teleport to="body">
			<CommentsSheet v-if="commentsOpen" @close="commentsOpen = false"></CommentsSheet>
			<SendGiftSheet v-if="giftingOpen && reels.length && reels[currentIndex]" :creatorName="reels[currentIndex].creator_username" @close="giftingOpen = false"></SendGiftSheet>
		</Teleport>
	</div>
</template>

<script>
	import { defineComponent, ref, reactive, onMounted, onUnmounted, watch } from 'vue';
	import { colibriAPI } from '@/kernel/services/api-client/native/index.js';

	import CommentsSheet from '../../components/general/sheets/CommentsSheet.vue';
	import SendGiftSheet from './parts/SendGiftSheet.vue';

	export default defineComponent({
		name: 'FliksIndex',
		setup() {
			const currentIndex = ref(0);
			const commentsOpen = ref(false);
			const giftingOpen = ref(false);
			const doubleTapHearts = ref([]);
			const isLoading = ref(true);

			// Video Element Refs and Tracking
			const videoRefs = ref([]);
			const reels = ref([]);

			// Gesture State
			let startY = 0;
			let isDragging = false;

			// Premium Fallback Reels
			const fallbackReels = [
				{
					id: 'fallback-1',
					creator_username: 'demure_official',
					creator_avatar: '/storage/ai_stock/success_mountain.jpg',
					cover_url: '/storage/ai_stock/demuregram_promo.png',
					video_url: '/storage/ai_stock/stock_video.mp4',
					caption: 'Welcome to Demuregram! ✨ Experiencing luxury red carpet photography in business attire. This is how we welcome you to the platform! 👔📸💼 #luxury #lifestyle #welcome',
					audio_name: 'Demure Welcome Theme - Original Sound',
					is_liked: false,
					likes_count: 5820,
					comments_count: 142,
					isPlaying: false
				},
				{
					id: 'fallback-2',
					creator_username: 'emerald_driver',
					creator_avatar: '/storage/ai_stock/abstract_tech.jpg',
					cover_url: '/storage/ai_stock/emerald_green_car.png',
					video_url: '/storage/ai_stock/stock_video.mp4',
					caption: 'Riding through the neon city in the custom emerald-green supercar. Glassmorphism and dark mode in full motion! 🏎️💨💚 #supercar #demure #neon',
					audio_name: 'Midnight Chase - Synth Synth',
					is_liked: true,
					likes_count: 4210,
					comments_count: 88,
					isPlaying: false
				}
			];

			const loadFliks = async () => {
				isLoading.value = true;
				try {
					const response = await colibriAPI().userTimeline().getFrom('fliks');
					const posts = response?.data?.data || [];
					
					if (posts.length) {
						reels.value = posts.map(post => {
							const media = post.relations?.media?.[0] || {};
							const reactions = post.relations?.reactions || [];
							const likesCount = reactions.reduce((acc, r) => acc + (r.count || 0), 0) || Math.floor(Math.random() * 50) + 10;
							const isLiked = reactions.some(r => r.user_reacted);
							return {
								id: post.id,
								hash_id: post.hash_id,
								creator_username: post.relations?.user?.username || 'user',
								creator_avatar: post.relations?.user?.avatar_url || 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?w=150',
								cover_url: media.thumbnail_url || media.source_url || '/storage/ai_stock/success_mountain.jpg',
								video_url: media.source_url || '/storage/ai_stock/stock_video.mp4',
								caption: post.content || 'Demure style!',
								audio_name: 'Original Sound - @' + (post.relations?.user?.username || 'user'),
								is_liked: isLiked,
								likes_count: likesCount,
								comments_count: post.comments_count?.raw || 0,
								isPlaying: false
							};
						});
					} else {
						// Fallback if no database videos
						reels.value = [...fallbackReels];
					}
				} catch (err) {
					console.error('Error loading fliks:', err);
					reels.value = [...fallbackReels];
				} finally {
					isLoading.value = false;
					// Play the first video after elements are rendered
					setTimeout(() => {
						updateVideoPlayState(0);
					}, 300);
				}
			};

			const updateVideoPlayState = (activeIndex) => {
				if (!videoRefs.value || !videoRefs.value.length) return;
				videoRefs.value.forEach((video, index) => {
					if (!video) return;
					if (index === activeIndex) {
						video.play()
							.then(() => {
								if (reels.value[index]) reels.value[index].isPlaying = true;
							})
							.catch(err => {
								console.log('Autoplay blocked:', err);
								if (reels.value[index]) reels.value[index].isPlaying = false;
							});
					} else {
						video.pause();
						if (reels.value[index]) reels.value[index].isPlaying = false;
					}
				});
			};

			const togglePlay = (index) => {
				const video = videoRefs.value[index];
				if (!video) return;
				
				if (video.paused) {
					video.play()
						.then(() => {
							reels.value[index].isPlaying = true;
						})
						.catch(err => console.error(err));
				} else {
					video.pause();
					reels.value[index].isPlaying = false;
				}
			};

			watch(currentIndex, (newIndex) => {
				updateVideoPlayState(newIndex);
			});

			// Swipe Gestures
			const onDragStart = (e) => {
				startY = e.clientY;
				isDragging = true;
			};
			const onDragMove = (e) => {
				if (!isDragging) return;
			};
			const onDragEnd = (e) => {
				if (!isDragging) return;
				isDragging = false;
				const deltaY = startY - e.clientY;
				handleSwipe(deltaY);
			};

			const onTouchStart = (e) => {
				startY = e.touches[0].clientY;
				isDragging = true;
			};
			const onTouchMove = (e) => {
				if (!isDragging) return;
			};
			const onTouchEnd = (e) => {
				if (!isDragging) return;
				isDragging = false;
				const deltaY = startY - e.changedTouches[0].clientY;
				handleSwipe(deltaY);
			};

			const handleSwipe = (deltaY) => {
				if (Math.abs(deltaY) > 50) {
					if (deltaY > 0 && currentIndex.value < reels.value.length - 1) {
						currentIndex.value++;
					} else if (deltaY < 0 && currentIndex.value > 0) {
						currentIndex.value--;
					}
				}
			};

			// Keyboard event listener for ArrowUp and ArrowDown
			const handleKeyDown = (e) => {
				if (e.key === 'ArrowDown') {
					if (currentIndex.value < reels.value.length - 1) {
						currentIndex.value++;
					}
				} else if (e.key === 'ArrowUp') {
					if (currentIndex.value > 0) {
						currentIndex.value--;
					}
				}
			};

			// Double Tap
			const onDoubleTap = (e, index) => {
				const rect = e.target.getBoundingClientRect();
				const x = e.clientX - rect.left;
				const y = e.clientY - rect.top;
				
				const heartId = Date.now();
				doubleTapHearts.value.push({ id: heartId, slideIndex: index, x, y });

				if (reels.value[index] && !reels.value[index].is_liked) {
					reels.value[index].is_liked = true;
					reels.value[index].likes_count++;
					
					// Fire reaction API to record engagement
					if (reels.value[index].hash_id) {
						colibriAPI().userTimeline().with({
							unified_id: 'like',
							post_id: reels.value[index].id
						}).sendTo('post/reaction/add').catch(err => console.error(err));
					}
				}

				setTimeout(() => {
					doubleTapHearts.value = doubleTapHearts.value.filter(h => h.id !== heartId);
				}, 900);
			};

			const toggleLike = (index) => {
				if (!reels.value[index]) return;
				reels.value[index].is_liked = !reels.value[index].is_liked;
				reels.value[index].likes_count += reels.value[index].is_liked ? 1 : -1;
				
				if (reels.value[index].hash_id) {
					colibriAPI().userTimeline().with({
						unified_id: reels.value[index].is_liked ? 'like' : 'none',
						post_id: reels.value[index].id
					}).sendTo('post/reaction/add').catch(err => console.error(err));
				}
			};

			const openComments = () => {
				commentsOpen.value = true;
			};

			const openGifting = (index) => {
				giftingOpen.value = true;
			};

			const shareReel = (index) => {
				if (!reels.value[index]) return;
				const shareUrl = reels.value[index].hash_id 
					? `${window.location.origin}/publication/${reels.value[index].hash_id}`
					: `${window.location.origin}/fliks`;
				navigator.clipboard.writeText(shareUrl);
				toastSuccess('Link copied to clipboard! Share with your friends.');
			};

			onMounted(() => {
				window.addEventListener('keydown', handleKeyDown);
				loadFliks();
			});

			onUnmounted(() => {
				window.removeEventListener('keydown', handleKeyDown);
			});

			return {
				currentIndex,
				reels,
				commentsOpen,
				giftingOpen,
				doubleTapHearts,
				videoRefs,
				isLoading,
				onDragStart,
				onDragMove,
				onDragEnd,
				onTouchStart,
				onTouchMove,
				onTouchEnd,
				onDoubleTap,
				toggleLike,
				openComments,
				openGifting,
				shareReel,
				togglePlay
			};
		},
		components: {
			CommentsSheet,
			SendGiftSheet
		}
	});
</script>

<style scoped>
	.animate-spin-slow {
		animation: spin 8s linear infinite;
	}
	.animate-bounce-slow {
		animation: bounce 2s infinite;
	}
	.animate-ping-once {
		animation: ping 0.5s ease-out 1;
	}
	.animate-fade-in {
		animation: fadeIn 0.4s ease-out forwards;
	}
	@keyframes spin {
		from { transform: rotate(0deg); }
		to { transform: rotate(360deg); }
	}
	@keyframes bounce {
		0%, 100% { transform: translateY(0); }
		50% { transform: translateY(-4px); }
	}
	@keyframes ping {
		0% { transform: scale(0.8); opacity: 0; }
		50% { transform: scale(1.1); opacity: 0.9; }
		100% { transform: scale(1); opacity: 1; }
	}
	@keyframes fadeIn {
		from { opacity: 0; }
		to { opacity: 1; }
	}
	@keyframes heartPop {
		0% { opacity: 0; transform: scale(0.3) rotate(-15deg); }
		45% { opacity: 1; transform: scale(1.1) rotate(5deg); }
		75% { opacity: 1; transform: scale(1) rotate(0deg); }
		100% { opacity: 0; transform: scale(1.4) translateY(-30px); }
	}
	.animate-heart-pop {
		animation: heartPop 0.9s cubic-bezier(0.175, 0.885, 0.32, 1.275) forwards;
	}
	.animate-marquee {
		display: inline-block;
		animation: marquee 12s linear infinite;
		padding-left: 20%;
	}
	@keyframes marquee {
		0% { transform: translate3d(0, 0, 0); }
		100% { transform: translate3d(-100%, 0, 0); }
	}
</style>
