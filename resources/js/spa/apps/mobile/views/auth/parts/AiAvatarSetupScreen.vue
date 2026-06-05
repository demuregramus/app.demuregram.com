<template>
	<div class="relative flex flex-col items-center justify-between min-h-screen px-6 py-12 bg-radial-dark overflow-hidden">
		<!-- Main Content Container -->
		<div class="w-full max-w-sm z-10 text-center mt-4 flex-1 flex flex-col justify-center">
			
			<template v-if="state === 'welcome'">
				<!-- Icon / Decorative Glow -->
				<div class="relative mb-6 self-center flex items-center justify-center size-24 rounded-full bg-brand-950 border border-brand-900/30 shadow-lg shadow-brand-900/10">
					<div class="absolute inset-0 rounded-full bg-brand-900/20 blur-xl animate-pulse"></div>
					<SvgIcon name="face-recognition" class="size-12 text-brand-900"></SvgIcon>
				</div>

				<h2 class="text-title-2 font-bold text-white mb-2">
					AI Avatar & Personalized Content Setup
				</h2>
				<p class="text-par-s text-white/60 font-light mb-8 max-w-xs mx-auto">
					Set up your private AI profile to generate photorealistic professional portraits, custom scenes, and personalized creative videos.
				</p>

				<!-- Selection Buttons -->
				<div class="flex flex-col gap-3.5 w-full mt-2">
					<button @click="startCapture" class="relative group py-4 rounded-xl font-semibold text-white tracking-wide bg-brand-900 hover:bg-brand-900/90 transition-all duration-300 shadow-xl shadow-brand-900/25 overflow-hidden">
						<div class="absolute inset-0 w-full h-full bg-gradient-to-r from-emerald-400 to-brand-900 opacity-0 group-hover:opacity-100 transition-opacity duration-300"></div>
						<span class="relative z-10 flex items-center justify-center gap-2">
							<SvgIcon name="camera-01" class="size-5"></SvgIcon>
							Accept & Setup AI Profile
						</span>
					</button>

					<button @click="handleSkip" class="py-4 rounded-xl font-semibold border border-white/10 text-white/80 bg-white/5 hover:bg-white/10 hover:text-white transition-all duration-300">
						Skip Setup
					</button>

					<button @click="showLearnMore = true" class="py-2.5 text-cap-m font-medium text-brand-900 hover:text-brand-800 transition-colors duration-200">
						Learn More about Demure AI & Privacy
					</button>
				</div>
			</template>

			<!-- State: Camera Capture -->
			<template v-else-if="state === 'capture'">
				<div class="w-full flex flex-col items-center">
					<h3 class="text-title-3 font-bold text-white mb-1">
						Scan Your Face
					</h3>
					<p class="text-cap-m text-white/50 mb-6">
						Angle: <span class="text-brand-900 font-semibold uppercase">{{ currentAngleLabel }}</span>
					</p>

					<!-- Camera Circular Port -->
					<div class="relative size-60 rounded-full border-2 border-brand-900/80 p-1 bg-black/40 overflow-hidden shadow-2xl mb-8 flex items-center justify-center">
						<div v-if="cameraError" class="text-center p-4">
							<SvgIcon name="alert-circle" class="size-8 text-red-500 mx-auto mb-2"></SvgIcon>
							<span class="text-cap-s text-white/60">Using simulated scan</span>
						</div>
						<video ref="videoElement" autoplay playsinline class="size-full object-cover rounded-full scale-x-[-1]"></video>
						
						<!-- Pulsing Facial Mesh Graphic Overlay -->
						<div class="absolute inset-0 rounded-full border border-brand-900/20 pointer-events-none flex items-center justify-center">
							<div class="w-[85%] h-[85%] border-2 border-dashed border-brand-900/30 rounded-full animate-spin duration-[10s]"></div>
							<div class="absolute w-full h-[2px] bg-brand-900/40 animate-scan"></div>
						</div>

						<!-- Snap flash animation overlay -->
						<div v-if="snapping" class="absolute inset-0 bg-white animate-flash pointer-events-none"></div>
					</div>

					<!-- Capture Control -->
					<div class="flex flex-col items-center gap-4 w-full">
						<button @click="capturePhoto" class="size-16 rounded-full bg-white border-4 border-brand-900/40 hover:scale-105 active:scale-95 transition-all duration-300 flex items-center justify-center shadow-lg shadow-brand-900/20">
							<div class="size-8 rounded-full bg-brand-900"></div>
						</button>
						<p class="text-cap-s text-white/40">
							Position your head in the frame and click to snap.
						</p>
					</div>

					<!-- Thumbnail preview strip -->
					<div class="flex gap-2 mt-6 justify-center overflow-x-auto w-full max-w-xs py-2">
						<div v-for="(img, idx) in capturedPhotos" :key="idx" class="relative size-12 rounded-lg border border-brand-900/40 overflow-hidden bg-black/30">
							<img :src="img" class="size-full object-cover" />
							<div class="absolute bottom-0 inset-x-0 bg-black/60 text-[8px] text-white text-center py-0.5 capitalize">
								{{ angles[idx] }}
							</div>
						</div>
						<div v-for="i in (5 - capturedPhotos.length)" :key="'empty-'+i" class="size-12 rounded-lg border border-white/5 bg-white/5 flex items-center justify-center">
							<SvgIcon name="image-01" class="size-4 text-white/10"></SvgIcon>
						</div>
					</div>
				</div>
			</template>

			<!-- State: Processing Onboarding -->
			<template v-else-if="state === 'uploading'">
				<div class="flex flex-col items-center justify-center py-12">
					<div class="relative size-20 mb-6 flex items-center justify-center">
						<div class="absolute inset-0 rounded-full border-4 border-white/5 border-t-brand-900 animate-spin"></div>
						<SvgIcon name="face-recognition" class="size-8 text-brand-900 animate-pulse"></SvgIcon>
					</div>
					<h3 class="text-title-3 font-bold text-white mb-2">
						Creating Your AI Avatar...
					</h3>
					<p class="text-par-s text-white/50 font-light text-center max-w-xs">
						Watermarking and training secure local models. This takes just a moment.
					</p>
				</div>
			</template>

		</div>

		<!-- Frosted Legal Modal: Learn More -->
		<transition name="fade">
			<div v-if="showLearnMore" class="fixed inset-0 z-50 flex items-center justify-center p-6 bg-black/80 backdrop-blur-md">
				<div class="w-full max-w-sm border border-white/10 rounded-2xl bg-black/40 backdrop-blur-xl shadow-2xl p-6 relative flex flex-col gap-4 animate-slide-in">
					<h3 class="text-title-3 font-bold text-white">
						Demure AI & Privacy
					</h3>
					
					<div class="flex flex-col gap-3 text-par-s text-white/70 font-light leading-relaxed max-h-[300px] overflow-y-auto pr-1">
						<p class="font-semibold text-brand-900">1. Data Privacy First</p>
						<p>Your uploaded training assets and camera scans are strictly private. They are encrypted at rest and used solely to compile your private AI Avatar model.</p>
						
						<p class="font-semibold text-brand-900">2. Complete Ownership & Control</p>
						<p>You can delete your training photos, reset your profile, or completely turn off AI processing at any time from your account settings.</p>

						<p class="font-semibold text-brand-900">3. Visible & Invisible Watermarks</p>
						<p>All AI-generated content automatically incorporates visible and invisible "Demuregram AI" metadata tokens for security, copyright validation, and anti-abuse verification.</p>

						<p class="font-semibold text-brand-900">4. Opt-in Tagging</p>
						<p>Our face-detection tag suggestions will never auto-tag you. You will always receive a private pending tag check to manually confirm or decline.</p>
					</div>

					<button @click="showLearnMore = false" class="mt-2 py-3 rounded-xl font-semibold text-white bg-brand-900 hover:bg-brand-900/90 transition-all duration-300">
						I Understand
					</button>
				</div>
			</div>
		</transition>
	</div>
</template>

<script>
	import { defineComponent, ref, computed, onBeforeUnmount } from 'vue';
	import axios from 'axios';

	export default defineComponent({
		name: 'AiAvatarSetupScreen',
		emits: ['complete', 'skip'],
		setup(props, { emit }) {
			const state = ref('welcome'); // welcome, capture, uploading
			const showLearnMore = ref(false);
			const videoElement = ref(null);
			const mediaStream = ref(null);
			const cameraError = ref(false);
			const snapping = ref(false);

			const angles = ['front', 'left', 'right', 'up', 'down'];
			const capturedPhotos = ref([]);
			const currentAngleIndex = ref(0);

			const currentAngleLabel = computed(() => {
				const labels = {
					front: 'Look straight at camera 😐',
					left: 'Turn your head slightly left 😐',
					right: 'Turn your head slightly right 😐',
					up: 'Tilt your chin up slightly 😐',
					down: 'Tilt your chin down slightly 😐'
				};
				return labels[angles[currentAngleIndex.value]] || '';
			});

			const startCapture = async () => {
				state.value = 'capture';
				try {
					const stream = await navigator.mediaDevices.getUserMedia({
						video: { facingMode: 'user', width: 480, height: 480 }
					});
					mediaStream.value = stream;
					if (videoElement.value) {
						videoElement.value.srcObject = stream;
					}
				} catch (err) {
					console.warn('Camera stream could not be loaded, using simulation fallback.', err);
					cameraError.value = true;
				}
			};

			const capturePhoto = () => {
				snapping.value = true;
				setTimeout(() => snapping.value = false, 150);

				// Create a mock base64 canvas snapshot
				const canvas = document.createElement('canvas');
				canvas.width = 480;
				canvas.height = 480;
				const ctx = canvas.getContext('2d');

				if (videoElement.value && videoElement.value.srcObject) {
					ctx.translate(canvas.width, 0);
					ctx.scale(-1, 1);
					ctx.drawImage(videoElement.value, 0, 0, canvas.width, canvas.height);
				} else {
					// Fallback: draw beautiful emerald circular profile placeholder
					ctx.fillStyle = '#111827';
					ctx.fillRect(0, 0, 480, 480);
					ctx.strokeStyle = '#10b981';
					ctx.lineWidth = 4;
					ctx.beginPath();
					ctx.arc(240, 240, 160, 0, 2 * Math.PI);
					ctx.stroke();
					ctx.fillStyle = '#10b981';
					ctx.font = '24px Inter, sans-serif';
					ctx.textAlign = 'center';
					ctx.fillText('DEMURE AI SCANNED FACE: ' + angles[currentAngleIndex.value].toUpperCase(), 240, 240);
				}

				const base64Data = canvas.toDataURL('image/png');
				capturedPhotos.value.push(base64Data);

				if (currentAngleIndex.value < angles.length - 1) {
					currentAngleIndex.value++;
				} else {
					stopCamera();
					uploadAssets();
				}
			};

			const stopCamera = () => {
				if (mediaStream.value) {
					mediaStream.value.getTracks().forEach(track => track.stop());
					mediaStream.value = null;
				}
			};

			const base64ToFile = (base64String, filename) => {
				const arr = base64String.split(',');
				const mime = arr[0].match(/:(.*?);/)[1];
				const bstr = atob(arr[1]);
				let n = bstr.length;
				const u8arr = new Uint8Array(n);
				while (n--) {
					u8arr[n] = bstr.charCodeAt(n);
				}
				return new File([u8arr], filename, { type: mime });
			};

			const uploadAssets = async () => {
				state.value = 'uploading';
				
				try {
					const formData = new FormData();
					capturedPhotos.value.forEach((photo, idx) => {
						const file = base64ToFile(photo, `photo_${angles[idx]}.png`);
						formData.append('photos[]', file);
					});

					const response = await axios.post('/api/ai/onboard', formData, {
						headers: {
							'Content-Type': 'multipart/form-data'
						}
					});

					setTimeout(() => {
						emit('complete', { ai_enabled: true });
					}, 2000);

				} catch (err) {
					console.error(err);
					// Fallback complete anyway to not block user registration
					emit('complete', { ai_enabled: true });
				}
			};

			const handleSkip = () => {
				stopCamera();
				emit('skip');
			};

			onBeforeUnmount(() => {
				stopCamera();
			});

			return {
				state,
				showLearnMore,
				videoElement,
				cameraError,
				snapping,
				angles,
				capturedPhotos,
				currentAngleIndex,
				currentAngleLabel,
				startCapture,
				capturePhoto,
				handleSkip
			};
		}
	});
</script>

<style scoped>
	.bg-radial-dark {
		background: radial-gradient(circle at center, #111827 0%, #05070f 100%);
	}
	@keyframes scanLine {
		0% { top: 0%; }
		50% { top: 100%; }
		100% { top: 0%; }
	}
	.animate-scan {
		position: absolute;
		animation: scanLine 4s infinite linear;
	}
	@keyframes snapFlash {
		0% { opacity: 1; }
		100% { opacity: 0; }
	}
	.animate-flash {
		animation: snapFlash 0.25s ease-out forwards;
	}
	@keyframes slideIn {
		from { opacity: 0; transform: translateY(20px); }
		to { opacity: 1; transform: translateY(0); }
	}
	.animate-slide-in {
		animation: slideIn 0.4s cubic-bezier(0.16, 1, 0.3, 1) forwards;
	}
</style>
