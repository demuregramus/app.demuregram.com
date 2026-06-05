@extends('adminLayout::index')

@section('pageContent')
	<div class="mb-6">
		<x-page-title titleText="🎥 FFmpeg & FFprobe Bundler System"></x-page-title>
		<x-page-desc>
			Manage the portable bundled FFmpeg and FFprobe system. This ensures instant compatibility across shared hosting (cPanel), VPS, and localhost without manual software installation.
		</x-page-desc>
	</div>

	<x-sided-content>
		<x-slot:sideContent>
			<x-card class="mb-4">
				<div class="p-5">
					<h4 class="text-par-l font-bold mb-2 text-lab-pr2 flex items-center gap-2">
						<span>🛡️ Portability Status</span>
					</h4>
					<p class="text-par-s text-lab-sc mb-4 leading-relaxed">
						Demure uses a **bundled binary system** modeled after enterprise-grade video solutions like PlayTube. It guarantees out-of-the-box video processing immediately after upload.
					</p>
					
					<div class="p-4 bg-fill-qt rounded-xl border border-border-default mb-4">
						<div class="flex items-center justify-between mb-2">
							<span class="text-par-s text-lab-sc font-medium">Bundled Binaries</span>
							@if ($bundledExists)
								<span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-500/10 text-emerald-500 border border-emerald-500/20">Active</span>
							@else
								<span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-red-500/10 text-red-500 border border-red-500/20">Missing</span>
							@endif
						</div>
						<div class="flex items-center justify-between">
							<span class="text-par-s text-lab-sc font-medium">Auto-permissions</span>
							<span class="text-xs font-mono text-lab-pr2">chmod 0755</span>
						</div>
					</div>

					<div class="p-3.5 bg-emerald-500/5 rounded-xl border border-emerald-500/10">
						<p class="text-par-xs text-emerald-500 leading-relaxed font-medium mb-0">
							💡 On Linux/Unix platforms, the system automatically runs `chmod +x` on the bundled binaries during the boot phase so no manual terminal work is ever needed.
						</p>
					</div>
				</div>
			</x-card>
		</x-slot:sideContent>

		<div class="flex flex-col gap-6">
			<!-- Binary Configuration Cards -->
			<x-card>
				<div class="p-6">
					<div class="flex items-center justify-between mb-4 border-b border-border-default pb-4">
						<h3 class="text-par-xl font-bold text-lab-pr mb-0">🛠️ Active Binary Configuration</h3>
						@if ($isUsingBundled)
							<span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-500/10 text-emerald-500 border border-emerald-500/20 flex items-center gap-1.5">
								<span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
								Using Bundled Version
							</span>
						@else
							<span class="px-3 py-1 rounded-full text-xs font-bold bg-amber-500/10 text-amber-500 border border-amber-500/20">
								Using Custom System Fallback
							</span>
						@endif
					</div>

					<div class="grid grid-cols-1 md:grid-cols-2 gap-6">
						<!-- FFmpeg Config -->
						<div class="p-5 bg-fill-qt rounded-xl border border-border-default">
							<div class="flex items-center justify-between mb-3">
								<span class="text-par-l font-bold text-lab-pr2">FFmpeg Binary</span>
								@if ($ffmpegExists)
									<span class="text-xs text-emerald-500 font-bold flex items-center gap-1">🟢 Found & Accessible</span>
								@else
									<span class="text-xs text-red-500 font-bold flex items-center gap-1">🔴 Missing / Unreadable</span>
								@endif
							</div>
							<div class="mb-4">
								<label class="text-par-xs font-mono text-lab-sc block mb-1">BINARY PATH</label>
								<div class="p-3 bg-fill-bg rounded-lg border border-border-default font-mono text-par-xs text-lab-pr2 select-all truncate">
									{{ $ffmpegPath }}
								</div>
							</div>
							<div>
								<label class="text-par-xs font-mono text-lab-sc block mb-1">DETECTED VERSION INFO</label>
								<div class="p-3 bg-fill-bg rounded-lg border border-border-default font-mono text-par-xs text-lab-sc max-h-24 overflow-y-auto leading-relaxed whitespace-pre-wrap">
									{{ $ffmpegVersion }}
								</div>
							</div>
						</div>

						<!-- FFprobe Config -->
						<div class="p-5 bg-fill-qt rounded-xl border border-border-default">
							<div class="flex items-center justify-between mb-3">
								<span class="text-par-l font-bold text-lab-pr2">FFprobe Binary</span>
								@if ($ffprobeExists)
									<span class="text-xs text-emerald-500 font-bold flex items-center gap-1">🟢 Found & Accessible</span>
								@else
									<span class="text-xs text-red-500 font-bold flex items-center gap-1">🔴 Missing / Unreadable</span>
								@endif
							</div>
							<div class="mb-4">
								<label class="text-par-xs font-mono text-lab-sc block mb-1">BINARY PATH</label>
								<div class="p-3 bg-fill-bg rounded-lg border border-border-default font-mono text-par-xs text-lab-pr2 select-all truncate">
									{{ $ffprobePath }}
								</div>
							</div>
							<div>
								<label class="text-par-xs font-mono text-lab-sc block mb-1">DETECTED VERSION INFO</label>
								<div class="p-3 bg-fill-bg rounded-lg border border-border-default font-mono text-par-xs text-lab-sc max-h-24 overflow-y-auto leading-relaxed whitespace-pre-wrap">
									{{ $ffprobeVersion }}
								</div>
							</div>
						</div>
					</div>

					<div class="mt-6 p-4 bg-fill-qt rounded-xl border border-border-default flex items-start gap-3">
						<span class="text-par-l">📁</span>
						<div>
							<h4 class="text-par-s font-semibold text-lab-pr2 mb-0.5">Bundled Storage Directory</h4>
							<p class="text-par-xs text-lab-sc mb-2 leading-relaxed">
								You can find or update the physical binaries directly under your project's repository space.
							</p>
							<div class="p-2 bg-fill-bg rounded border border-border-default font-mono text-par-xs text-lab-pr2 select-all">
								{{ base_path('storage/ffmpeg/') }}
							</div>
						</div>
					</div>
				</div>
			</x-card>

			<!-- Verification Testing Section -->
			<x-card>
				<div class="p-6">
					<h3 class="text-par-xl font-bold text-lab-pr mb-2">⚡ Live Transcoding Verification Test</h3>
					<p class="text-par-s text-lab-sc mb-6">
						Upload any small MP4, WebM, or AVI video (recommended under 5MB) to trigger a synchronous test conversion. The system will load the video, probe its meta properties using FFprobe, transcode it using FFmpeg with compression, verify output files, and display execution results in real-time.
					</p>

					@if ($errors->any())
						<div class="mb-6 p-4 bg-red-500/5 rounded-xl border border-red-500/15">
							<h4 class="text-par-s font-bold text-red-500 mb-1">❌ Test Failed</h4>
							<ul class="list-disc list-inside text-par-xs text-red-400 leading-relaxed mb-0">
								@foreach ($errors->all() as $error)
									<li>{{ $error }}</li>
								@endforeach
							</ul>
						</div>
					@endif

					<form action="{{ route('admin.storage.ffmpeg.test') }}" method="POST" enctype="multipart/form-data">
						@csrf
						<div class="flex flex-col md:flex-row items-stretch gap-4">
							<div class="flex-1">
								<div class="relative flex items-center justify-center w-full min-h-[120px] border-2 border-dashed border-border-default hover:border-emerald-500/40 rounded-xl bg-fill-qt cursor-pointer transition-all p-4 group">
									<input type="file" name="test_video" id="test_video" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer" accept="video/mp4,video/quicktime,video/x-msvideo,video/webm" onchange="updateFileName(this)">
									<div class="text-center">
										<p class="text-par-s font-medium text-lab-pr2 group-hover:text-emerald-500 transition-colors mb-0.5" id="file_label_title">
											Drag and drop or select a test video file
										</p>
										<p class="text-par-xs text-lab-sc mb-0" id="file_label_subtitle">
											Supports MP4, MOV, AVI, WEBM up to 20MB
										</p>
									</div>
								</div>
							</div>
							<div class="flex items-center">
								<button type="submit" class="w-full md:w-auto px-6 py-4 rounded-xl bg-emerald-500 hover:bg-emerald-600 active:scale-[0.98] transition-all text-white text-par-s font-bold shadow-lg shadow-emerald-500/10 hover:shadow-emerald-500/20 flex items-center justify-center gap-2">
									<span>🚀 Run Encoding Test</span>
								</button>
							</div>
						</div>
					</form>
				</div>
			</x-card>
		</div>
	</x-sided-content>

	<script>
		function updateFileName(input) {
			const file = input.files[0];
			const title = document.getElementById('file_label_title');
			const subtitle = document.getElementById('file_label_subtitle');
			if (file) {
				title.textContent = "Selected: " + file.name;
				title.classList.add('text-emerald-500');
				subtitle.textContent = (file.size / (1024 * 1024)).toFixed(2) + " MB";
			} else {
				title.textContent = "Drag and drop or select a test video file";
				title.classList.remove('text-emerald-500');
				subtitle.textContent = "Supports MP4, MOV, AVI, WEBM up to 20MB";
			}
		}
	</script>
@endsection
