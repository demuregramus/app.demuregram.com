<template>
  <div class="fixed inset-0 z-50 bg-black/90 backdrop-blur-xl flex flex-col md:flex-row text-white overflow-hidden animate-fade-in font-sans">
    
    <!-- Left/Top Side: Live Video Player and AR Overlay Canvas -->
    <div class="flex-1 relative flex items-center justify-center p-4 border-b md:border-b-0 md:border-r border-white/10 bg-black/40 min-h-[350px]">
      <div class="absolute top-4 left-4 z-10 flex items-center gap-2">
        <span class="bg-[#10b981]/20 text-[#10b981] text-xs font-bold uppercase tracking-wider px-2.5 py-1 rounded-full border border-[#10b981]/30 shadow-lg shadow-[#10b981]/10 flex items-center gap-1.5">
          <span class="w-2 h-2 rounded-full bg-[#10b981] animate-pulse"></span>
          Fliks Studio
        </span>
      </div>

      <!-- Close Studio Button -->
      <button @click="$emit('close')" class="absolute top-4 right-4 z-10 p-2.5 rounded-full bg-white/10 hover:bg-white/20 transition-all active:scale-95 border border-white/10 flex items-center justify-center shadow-lg">
        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
        </svg>
      </button>

      <!-- Video Wrapper Container -->
      <div class="relative w-full max-w-[420px] aspect-[9/16] rounded-2xl overflow-hidden border border-white/20 shadow-2xl bg-black" ref="playerContainer">
        <!-- Live Video Element with Reactive CSS Filters applied -->
        <video 
          ref="videoPlayer"
          :src="videoUrl"
          class="w-full h-full object-cover transition-all duration-300"
          :style="videoFilterStyle"
          @timeupdate="onPlayheadTimeUpdate"
          @loadedmetadata="onVideoLoaded"
          loop
          muted
          playsinline
        ></video>

        <!-- Snapchat-Style Draggable Interactive AR Stickers Overlay -->
        <div class="absolute inset-0 pointer-events-none select-none">
          <div 
            v-for="(st, idx) in activeStickers" 
            :key="idx"
            class="absolute pointer-events-auto cursor-grab active:cursor-grabbing border transition-all duration-100"
            :class="selectedStickerIdx === idx ? 'border-[#10b981] bg-[#10b981]/5 shadow-lg shadow-[#10b981]/25' : 'border-transparent'"
            :style="{
              left: st.x + '%',
              top: st.y + '%',
              transform: `translate(-50%, -50%) rotate(${st.rotation}deg) scale(${st.scale})`,
              fontSize: st.size + 'px'
            }"
            @mousedown="startDrag($event, idx)"
            @touchstart="startDrag($event, idx)"
            @click.stop="selectedStickerIdx = idx"
          >
            <!-- Sticker Graphic -->
            <span class="select-none block transform active:scale-105 transition-transform duration-200">{{ st.emoji }}</span>

            <!-- Individual Sticker Action Controls (Visible only when selected) -->
            <div v-if="selectedStickerIdx === idx" class="absolute -top-7 left-1/2 -translate-x-1/2 flex gap-1.5 bg-black/80 backdrop-blur-md px-2 py-1 rounded-full border border-white/10 shadow-xl scale-75 pointer-events-auto">
              <button @click.stop="adjustStickerScale(idx, 0.15)" class="p-1 text-white hover:text-[#10b981] transition" title="Scale Up">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
              </button>
              <button @click.stop="adjustStickerScale(idx, -0.15)" class="p-1 text-white hover:text-[#10b981] transition" title="Scale Down">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14"/></svg>
              </button>
              <button @click.stop="rotateSticker(idx)" class="p-1 text-white hover:text-[#10b981] transition" title="Rotate">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 1121.21 6H16" /></svg>
              </button>
              <button @click.stop="removeSticker(idx)" class="p-1 text-red-500 hover:text-red-400 transition" title="Delete">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
              </button>
            </div>
          </div>
        </div>

        <!-- Custom Video Playhead controls inside player overlay -->
        <div class="absolute bottom-4 left-4 right-4 z-10 flex items-center justify-between bg-black/40 backdrop-blur-md py-1.5 px-3 rounded-full border border-white/5 pointer-events-auto">
          <button @click="togglePlay" class="text-white hover:text-[#10b981] transition active:scale-95 flex items-center justify-center p-1">
            <svg v-if="isPlaying" xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M6 19h4V5H6v14zm8-14v14h4V5h-4z"/></svg>
            <svg v-else xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
          </button>
          <span class="text-[10px] text-white/80 font-mono font-medium tracking-wide">
            {{ formatTime(currentTime) }} / {{ formatTime(videoDuration) }}
          </span>
          <div class="flex items-center gap-1.5">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 text-white/50" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.536 8.464a5 5 0 010 7.072m2.828-9.9a9 9 0 010 12.728M5.586 15H4a1 1 0 01-1-1v-4a1 1 0 011-1h1.586l4.707-4.707C10.923 3.663 12 4.109 12 5v14c0 .891-1.077 1.337-1.707.707L5.586 15z" /></svg>
            <span class="text-[10px] text-[#10b981] font-bold uppercase tracking-wider">Preview Loop</span>
          </div>
        </div>
      </div>
    </div>

    <!-- Right/Bottom Side: Editor Tools Workspace -->
    <div class="w-full md:w-[480px] lg:w-[540px] flex flex-col bg-[#0b0f19] h-full max-h-[60%] md:max-h-full overflow-hidden">
      
      <!-- Studio Header / Title -->
      <div class="p-5 border-b border-white/5 flex items-center justify-between shrink-0">
        <h2 class="text-lg font-bold tracking-tight flex items-center gap-2 text-white">
          <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-[#10b981]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
          </svg>
          Fliks Creative Studio
        </h2>
        <span class="text-xs text-white/40 font-mono">Build v2.1</span>
      </div>

      <!-- Tab Selection Menu -->
      <div class="flex border-b border-white/5 shrink-0 px-3 py-1 bg-black/20">
        <button 
          v-for="tab in ['music', 'filters', 'stickers', 'trim']" 
          :key="tab"
          @click="activeTab = tab"
          class="flex-1 py-3 text-xs font-semibold uppercase tracking-wider border-b-2 transition-all duration-300 flex items-center justify-center gap-1.5"
          :class="activeTab === tab ? 'border-[#10b981] text-[#10b981]' : 'border-transparent text-white/55 hover:text-white'"
        >
          <span v-if="tab === 'music'">🎵 Audio</span>
          <span v-if="tab === 'filters'">🎭 Effects</span>
          <span v-if="tab === 'stickers'">🕶️ Stickers</span>
          <span v-if="tab === 'trim'">✂️ Trim</span>
        </button>
      </div>

      <!-- Tab Content Area -->
      <div class="flex-1 overflow-y-auto p-5 space-y-6">
        
        <!-- Tab: Licensed Music System -->
        <div v-if="activeTab === 'music'" class="space-y-4 animate-fade-in">
          <div class="flex items-center justify-between">
            <h3 class="text-sm font-bold text-white/90">Add Licensed Audio Background</h3>
            <span class="text-[11px] text-white/40">100% Royalty-Free</span>
          </div>

          <!-- Music Search Bar -->
          <div class="relative">
            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-white/40" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
            </span>
            <input 
              v-model="musicSearchQuery"
              type="text" 
              placeholder="Search licensed tracks, creators, lofi..." 
              class="w-full bg-white/5 border border-white/10 rounded-xl py-2.5 pl-10 pr-4 text-sm text-white focus:outline-none focus:border-[#10b981]/50 placeholder:text-white/30 transition-all"
            />
          </div>

          <!-- Mood Filter Tags -->
          <div class="flex flex-wrap gap-1.5">
            <button 
              v-for="mood in ['All', 'Chill', 'Happy', 'Energetic', 'Calm', 'Focused']" 
              :key="mood"
              @click="selectedMood = mood"
              class="px-3 py-1 rounded-full text-[11px] font-medium transition active:scale-95 border"
              :class="selectedMood === mood ? 'bg-[#10b981]/20 border-[#10b981] text-[#10b981]' : 'bg-white/5 border-white/5 text-white/60 hover:border-white/10'"
            >
              {{ mood }}
            </button>
          </div>

          <!-- Songs List Grid -->
          <div class="space-y-2.5 max-h-[300px] overflow-y-auto pr-1">
            <!-- No Custom audio option -->
            <div 
              @click="selectSong(null)"
              class="flex items-center justify-between p-3 rounded-xl border cursor-pointer transition-all bg-black/10"
              :class="!selectedSongId ? 'border-[#10b981] shadow-md shadow-[#10b981]/5' : 'border-white/5 hover:border-white/10'"
            >
              <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-lg bg-white/5 flex items-center justify-center text-white/50 border border-white/10">
                  🚫
                </div>
                <div class="flex flex-col text-left">
                  <span class="text-sm font-bold text-white/90">Original Audio Only</span>
                  <span class="text-xs text-white/40">No additional music track</span>
                </div>
              </div>
              <div v-if="!selectedSongId" class="w-5 h-5 rounded-full bg-[#10b981] flex items-center justify-center">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 text-black" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M20 6L9 17l-5-5"/></svg>
              </div>
            </div>

            <!-- Loader -->
            <div v-if="loadingSongs" class="py-12 flex items-center justify-center gap-2.5 text-white/55 text-sm">
              <svg class="animate-spin h-5 w-5 text-[#10b981]" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.001 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
              Retrieving licensed library...
            </div>

            <!-- Song Card list -->
            <div 
              v-for="song in filteredSongs" 
              :key="song.id"
              class="flex items-center justify-between p-3 rounded-xl border cursor-pointer transition-all duration-300"
              :class="selectedSongId === song.id ? 'border-[#10b981] bg-[#10b981]/5 shadow-lg shadow-[#10b981]/5' : 'bg-white/5 border-white/5 hover:border-white/10'"
              @click="selectSong(song.id)"
            >
              <div class="flex items-center gap-3">
                <!-- Cover Image & Play/Pause Preview btn -->
                <div class="relative w-11 h-11 rounded-lg overflow-hidden border border-white/10 shrink-0 group">
                  <img :src="song.cover_url" class="w-full h-full object-cover">
                  <div @click.stop="previewAudio(song)" class="absolute inset-0 bg-black/60 flex items-center justify-center opacity-100 group-hover:opacity-100 transition-opacity">
                    <button class="text-white hover:text-[#10b981] transition transform active:scale-90">
                      <!-- Playing state icon -->
                      <svg v-if="previewAudioPlaying && currentPreviewSongId === song.id" class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M6 19h4V5H6v14zm8-14v14h4V5h-4z"/></svg>
                      <!-- Paused state icon -->
                      <svg v-else class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                    </button>
                  </div>
                </div>

                <div class="flex flex-col text-left">
                  <div class="flex items-center gap-1.5">
                    <span class="text-sm font-bold text-white/95 truncate max-w-[150px] md:max-w-[200px]">{{ song.title }}</span>
                    <!-- Waveform Animation if preview is active -->
                    <div v-if="previewAudioPlaying && currentPreviewSongId === song.id" class="flex gap-[1.5px] h-3 items-end shrink-0">
                      <span class="w-[2px] bg-[#10b981] rounded-full animate-wave-1"></span>
                      <span class="w-[2px] bg-[#10b981] rounded-full animate-wave-2"></span>
                      <span class="w-[2px] bg-[#10b981] rounded-full animate-wave-3"></span>
                    </div>
                  </div>
                  <span class="text-xs text-white/50 truncate">{{ song.artist }}</span>
                  <div class="flex items-center gap-1.5 mt-0.5">
                    <span class="text-[9px] bg-white/10 text-white/70 px-1.5 py-0.5 rounded uppercase font-bold">{{ song.genre }}</span>
                    <span class="text-[9px] bg-[#10b981]/15 text-[#10b981] px-1.5 py-0.5 rounded uppercase font-bold">{{ song.mood }}</span>
                  </div>
                </div>
              </div>

              <!-- Selection Ring/Indicator -->
              <div class="flex items-center gap-2">
                <span class="text-[10px] text-white/30 font-mono">{{ formatTime(song.duration) }}</span>
                <div 
                  class="w-5 h-5 rounded-full flex items-center justify-center border transition-all"
                  :class="selectedSongId === song.id ? 'bg-[#10b981] border-[#10b981] text-black' : 'border-white/20'"
                >
                  <svg v-if="selectedSongId === song.id" xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5"><path d="M20 6L9 17l-5-5"/></svg>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Tab: Snapchat AR Filters -->
        <div v-if="activeTab === 'filters'" class="space-y-4 animate-fade-in">
          <div class="flex items-center justify-between">
            <h3 class="text-sm font-bold text-white/90">Select Cinematic AR Color Filter</h3>
            <span class="text-[11px] text-white/40">GPU Acceleration Active</span>
          </div>

          <div class="grid grid-cols-2 gap-3">
            <div 
              v-for="filter in filtersList" 
              :key="filter.id"
              @click="filterType = filter.id"
              class="p-4 rounded-2xl border cursor-pointer flex flex-col justify-between transition-all duration-300 relative overflow-hidden"
              :class="filterType === filter.id ? 'border-[#10b981] bg-[#10b981]/5 text-white' : 'bg-white/5 border-white/5 hover:border-white/10 text-white/75'"
            >
              <!-- Small color dot preview -->
              <div class="w-7 h-7 rounded-xl border border-white/10 flex items-center justify-center shadow-lg" :style="{ background: filter.color }">
                <span class="text-xs">🎬</span>
              </div>
              <div class="mt-4">
                <h4 class="text-sm font-bold">{{ filter.name }}</h4>
                <p class="text-[10px] text-white/40 mt-0.5">{{ filter.desc }}</p>
              </div>

              <!-- Sparkle details -->
              <div v-if="filterType === filter.id" class="absolute -right-2 -bottom-2 opacity-15 text-4xl">✨</div>
            </div>
          </div>
        </div>

        <!-- Tab: Interactive AR Stickers -->
        <div v-if="activeTab === 'stickers'" class="space-y-4 animate-fade-in">
          <div class="flex items-center justify-between">
            <h3 class="text-sm font-bold text-white/90">Add Interactive AR Face / Screen Stickers</h3>
            <span class="text-[11px] text-[#10b981] font-semibold">Touch Draggable</span>
          </div>

          <!-- Stickers Choices -->
          <div class="grid grid-cols-4 gap-3">
            <div 
              v-for="st in stickersCatalog" 
              :key="st.emoji"
              @click="addSticker(st)"
              class="p-4 rounded-xl bg-white/5 border border-white/5 hover:border-white/10 active:scale-95 transition-all text-center cursor-pointer flex flex-col items-center justify-center group"
            >
              <span class="text-3xl filter drop-shadow-md group-hover:scale-110 transition-transform duration-200">{{ st.emoji }}</span>
              <span class="text-[9px] text-white/50 font-medium tracking-tight mt-1.5 leading-none">{{ st.label }}</span>
            </div>
          </div>

          <div v-if="activeStickers.length > 0" class="pt-4 border-t border-white/5 flex items-center justify-between">
            <span class="text-xs text-white/50">{{ activeStickers.length }} active stickers on canvas</span>
            <button @click="clearAllStickers" class="text-xs font-semibold text-red-400 hover:text-red-300 transition">Clear All</button>
          </div>
        </div>

        <!-- Tab: Video Timeline Trimming Slider -->
        <div v-if="activeTab === 'trim'" class="space-y-5 animate-fade-in">
          <div class="flex items-center justify-between">
            <h3 class="text-sm font-bold text-white/90">Trim Flik Length</h3>
            <span class="text-[11px] text-white/40">Adjust Start / End Range</span>
          </div>

          <!-- Custom Slider Controls -->
          <div class="bg-black/30 p-4 rounded-2xl border border-white/5 space-y-4">
            <!-- Start Time slider -->
            <div class="space-y-1.5">
              <div class="flex justify-between text-xs">
                <span class="text-white/60">Trim Start:</span>
                <span class="font-mono text-[#10b981] font-bold">{{ formatTime(trimStart) }}</span>
              </div>
              <input 
                type="range" 
                min="0" 
                :max="videoDuration" 
                step="0.1" 
                v-model.number="trimStart" 
                @input="onTrimStartInput"
                class="w-full accent-[#10b981]"
              />
            </div>

            <!-- End Time slider -->
            <div class="space-y-1.5">
              <div class="flex justify-between text-xs">
                <span class="text-white/60">Trim End:</span>
                <span class="font-mono text-[#10b981] font-bold">{{ formatTime(trimEnd) }}</span>
              </div>
              <input 
                type="range" 
                min="0" 
                :max="videoDuration" 
                step="0.1" 
                v-model.number="trimEnd" 
                @input="onTrimEndInput"
                class="w-full accent-[#10b981]"
              />
            </div>

            <!-- Selected duration indicator -->
            <div class="pt-3 border-t border-white/5 flex items-center justify-between text-xs text-white/50">
              <span>Final Clip Duration:</span>
              <span class="font-mono font-bold text-white">{{ formatTime(Math.max(0, trimEnd - trimStart)) }}</span>
            </div>
          </div>
        </div>

      </div>

      <!-- Action Footer -->
      <div class="p-5 border-t border-white/5 bg-black/40 flex items-center gap-3 shrink-0">
        <button 
          @click="$emit('close')" 
          class="flex-1 py-3 rounded-xl border border-white/10 hover:bg-white/5 font-semibold text-sm text-white/80 active:scale-95 transition-all"
        >
          Cancel
        </button>
        <button 
          @click="saveEdits" 
          class="flex-1 py-3 rounded-xl bg-[#10b981] hover:bg-[#059669] font-bold text-sm text-black active:scale-95 transition-all shadow-lg shadow-[#10b981]/20 flex items-center justify-center gap-1.5"
        >
          <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7" /></svg>
          Apply Changes
        </button>
      </div>

    </div>
  </div>
</template>

<script>
import { defineComponent, ref, computed, onMounted, onUnmounted, watch } from 'vue';
import { AxiosAuth } from '@/kernel/services/axios/index.js';

export default defineComponent({
  props: {
    videoUrl: {
      type: String,
      required: true
    },
    initialEdits: {
      type: Object,
      default: () => ({})
    }
  },
  emits: ['save', 'close'],
  setup(props, { emit }) {
    const videoPlayer = ref(null);
    const playerContainer = ref(null);
    
    // Core edit params state
    const trimStart = ref(0);
    const trimEnd = ref(0);
    const selectedSongId = ref(null);
    const filterType = ref('normal');
    const activeStickers = ref([]);

    // Other player states
    const isPlaying = ref(false);
    const videoDuration = ref(0);
    const currentTime = ref(0);

    // Tab state
    const activeTab = ref('music');
    const selectedMood = ref('All');
    const musicSearchQuery = ref('');

    // Audio licensed items state
    const songs = ref([]);
    const loadingSongs = ref(false);

    // Audio auditioning state
    const previewAudioPlaying = ref(false);
    const currentPreviewSongId = ref(null);
    const audioPreviewPlayer = ref(null);

    // Draggable state for stickers
    const selectedStickerIdx = ref(null);
    const draggingIdx = ref(null);
    const dragOffset = ref({ x: 0, y: 0 });

    const filtersList = [
      { id: 'normal', name: 'Original Look', desc: 'No color adjustments.', color: 'transparent' },
      { id: 'emerald', name: 'Emerald', desc: 'Sleek luxury green shade.', color: 'linear-gradient(135deg, #059669, #10b981)' },
      { id: 'cyberpunk', name: 'Neon Cyber', desc: 'Electric high-contrast pink/blue.', color: 'linear-gradient(135deg, #ec4899, #3b82f6)' },
      { id: 'vintage', name: 'Warm VHS', desc: 'Nostalgic warm sepia analog tint.', color: 'linear-gradient(135deg, #d97706, #b45309)' },
      { id: 'noir', name: 'Noir Noir', desc: 'Deep high contrast luxury grayscale.', color: 'linear-gradient(135deg, #374151, #111827)' }
    ];

    const stickersCatalog = [
      { emoji: '🕶️', label: 'Demure Shades' },
      { emoji: '👑', label: 'Golden Crown' },
      { emoji: '✨', label: 'Magic Stars' },
      { emoji: '🐱', label: 'Cat Ears' },
      { emoji: '💎', label: 'Emerald Diamond' },
      { emoji: '🔥', label: 'Hot Flik' },
      { emoji: '💡', label: 'Mindful Idea' },
      { emoji: '🌿', label: 'Vibe Check' }
    ];

    // Compute video styles dynamically for real-time CSS filter overlays
    const videoFilterStyle = computed(() => {
      switch (filterType.value) {
        case 'emerald':
          return { filter: 'sepia(0.2) hue-rotate(100deg) saturate(1.4) contrast(1.1)' };
        case 'cyberpunk':
          return { filter: 'hue-rotate(-50deg) saturate(1.8) contrast(1.3)' };
        case 'vintage':
          return { filter: 'sepia(0.5) contrast(0.9) saturate(0.8)' };
        case 'noir':
          return { filter: 'grayscale(1) contrast(1.2)' };
        default:
          return {};
      }
    });

    // Load licensed audio library
    const fetchLicensedAudio = async () => {
      loadingSongs.value = true;
      try {
        const response = await AxiosAuth.get('music/songs');
        if (response.data && response.data.data) {
          songs.value = response.data.data;
        }
      } catch (err) {
        console.error('Failed to load licensed music catalog:', err);
      } finally {
        loadingSongs.value = false;
      }
    };

    // Filter licensed catalog by search and mood
    const filteredSongs = computed(() => {
      return songs.value.filter(song => {
        const matchesSearch = song.title.toLowerCase().includes(musicSearchQuery.value.toLowerCase()) || 
                              song.artist.toLowerCase().includes(musicSearchQuery.value.toLowerCase());
        const matchesMood = selectedMood.value === 'All' || song.mood === selectedMood.value;
        return matchesSearch && matchesMood;
      });
    });

    onMounted(() => {
      fetchLicensedAudio();
      
      // Initialize with previous edits if they exist
      if (props.initialEdits) {
        const edits = props.initialEdits;
        if (edits.trim_start !== undefined) trimStart.value = edits.trim_start;
        if (edits.trim_end !== undefined) trimEnd.value = edits.trim_end;
        if (edits.song_id !== undefined) selectedSongId.value = edits.song_id;
        if (edits.filter_type !== undefined) filterType.value = edits.filter_type;
        if (edits.stickers !== undefined) activeStickers.value = Array.isArray(edits.stickers) ? edits.stickers : [];
      }

      // Add mouse/touch movement listeners to document for sticker drag handling
      document.addEventListener('mousemove', onGlobalDragMove);
      document.addEventListener('mouseup', endDrag);
      document.addEventListener('touchmove', onGlobalDragMove, { passive: false });
      document.addEventListener('touchend', endDrag);
    });

    onUnmounted(() => {
      document.removeEventListener('mousemove', onGlobalDragMove);
      document.removeEventListener('mouseup', endDrag);
      document.removeEventListener('touchmove', onGlobalDragMove);
      document.removeEventListener('touchend', endDrag);

      // Stop any audio audition pre-playheads
      if (audioPreviewPlayer.value) {
        audioPreviewPlayer.value.pause();
        audioPreviewPlayer.value = null;
      }
    });

    // Video Lifecycle Events
    const onVideoLoaded = () => {
      if (videoPlayer.value) {
        videoDuration.value = videoPlayer.value.duration || 0;
        
        // Only set trimEnd if it wasn't initialized previously
        if (!trimEnd.value || trimEnd.value > videoDuration.value) {
          trimEnd.value = videoDuration.value;
        }

        // Start playing instantly in muted preview loop mode
        videoPlayer.value.currentTime = trimStart.value;
        videoPlayer.value.play();
        isPlaying.value = true;
      }
    };

    const onPlayheadTimeUpdate = () => {
      if (videoPlayer.value) {
        currentTime.value = videoPlayer.value.currentTime;

        // Force loop within trim bounds
        if (currentTime.value < trimStart.value) {
          videoPlayer.value.currentTime = trimStart.value;
        }
        if (currentTime.value >= trimEnd.value) {
          videoPlayer.value.currentTime = trimStart.value;
        }
      }
    };

    const togglePlay = () => {
      if (videoPlayer.value) {
        if (isPlaying.value) {
          videoPlayer.value.pause();
          isPlaying.value = false;
        } else {
          videoPlayer.value.play();
          isPlaying.value = true;
        }
      }
    };

    // Trim Slider Actions
    const onTrimStartInput = () => {
      if (trimStart.value >= trimEnd.value - 0.5) {
        trimStart.value = Math.max(0, trimEnd.value - 0.5);
      }
      if (videoPlayer.value) {
        videoPlayer.value.currentTime = trimStart.value;
      }
    };

    const onTrimEndInput = () => {
      if (trimEnd.value <= trimStart.value + 0.5) {
        trimEnd.value = Math.min(videoDuration.value, trimStart.value + 0.5);
      }
      if (videoPlayer.value) {
        videoPlayer.value.currentTime = trimStart.value;
      }
    };

    // Audition Music preview
    const previewAudio = (song) => {
      // If clicking already playing song, toggle it off
      if (currentPreviewSongId.value === song.id && previewAudioPlaying.value) {
        if (audioPreviewPlayer.value) {
          audioPreviewPlayer.value.pause();
        }
        previewAudioPlaying.value = false;
        return;
      }

      // Stop previous
      if (audioPreviewPlayer.value) {
        audioPreviewPlayer.value.pause();
      }

      // Play new
      currentPreviewSongId.value = song.id;
      previewAudioPlaying.value = true;

      audioPreviewPlayer.value = new Audio(song.audio_url);
      audioPreviewPlayer.value.volume = 0.8;
      audioPreviewPlayer.value.play().catch(err => {
        console.error('Audio play blocked:', err);
        previewAudioPlaying.value = false;
      });

      audioPreviewPlayer.value.onended = () => {
        previewAudioPlaying.value = false;
      };
    };

    const selectSong = (songId) => {
      selectedSongId.value = songId;
    };

    // Interactive AR Sticker functions
    const addSticker = (stickerTemplate) => {
      activeStickers.value.push({
        emoji: stickerTemplate.emoji,
        x: 50, // center default x percentage
        y: 50, // center default y percentage
        scale: 1.0,
        rotation: 0,
        size: 54 // Base px font size
      });
      selectedStickerIdx.value = activeStickers.value.length - 1;
    };

    const removeSticker = (idx) => {
      activeStickers.value.splice(idx, 1);
      selectedStickerIdx.value = null;
    };

    const adjustStickerScale = (idx, amount) => {
      const st = activeStickers.value[idx];
      if (st) {
        st.scale = Math.max(0.4, Math.min(4.0, st.scale + amount));
      }
    };

    const rotateSticker = (idx) => {
      const st = activeStickers.value[idx];
      if (st) {
        st.rotation = (st.rotation + 45) % 360;
      }
    };

    const clearAllStickers = () => {
      activeStickers.value = [];
      selectedStickerIdx.value = null;
    };

    // Drag, Drop, Pinch logic for stickers relative to container bounds
    const startDrag = (event, idx) => {
      // Allow pointer interaction inside video bounds
      selectedStickerIdx.value = idx;
      draggingIdx.value = idx;
      
      const clientX = event.touches ? event.touches[0].clientX : event.clientX;
      const clientY = event.touches ? event.touches[0].clientY : event.clientY;

      if (playerContainer.value) {
        const rect = playerContainer.value.getBoundingClientRect();
        const st = activeStickers.value[idx];
        
        // Calculate offset from current sticker center point in pixels
        const stickerXpx = rect.left + (st.x / 100) * rect.width;
        const stickerYpx = rect.top + (st.y / 100) * rect.height;

        dragOffset.value = {
          x: clientX - stickerXpx,
          y: clientY - stickerYpx
        };
      }
    };

    const onGlobalDragMove = (event) => {
      if (draggingIdx.value === null) return;
      
      // Prevent mobile bounce scroll during sticker drag
      if (event.cancelable) event.preventDefault();

      const clientX = event.touches ? event.touches[0].clientX : event.clientX;
      const clientY = event.touches ? event.touches[0].clientY : event.clientY;

      if (playerContainer.value) {
        const rect = playerContainer.value.getBoundingClientRect();
        
        // Desired pixel position on screen relative to canvas
        const targetXpx = clientX - rect.left - dragOffset.value.x;
        const targetYpx = clientY - rect.top - dragOffset.value.y;

        // Convert back to percentage bounds [0, 100]
        const pctX = Math.max(0, Math.min(100, (targetXpx / rect.width) * 100));
        const pctY = Math.max(0, Math.min(100, (targetYpx / rect.height) * 100));

        const st = activeStickers.value[draggingIdx.value];
        if (st) {
          st.x = Math.round(pctX * 100) / 100;
          st.y = Math.round(pctY * 100) / 100;
        }
      }
    };

    const endDrag = () => {
      draggingIdx.value = null;
    };

    // Save Action Trigger
    const saveEdits = () => {
      // Emit full structure back to editor component
      emit('save', {
        trim_start: trimStart.value,
        trim_end: trimEnd.value,
        song_id: selectedSongId.value,
        filter_type: filterType.value,
        stickers: activeStickers.value
      });
      emit('close');
    };

    // Helpers
    const formatTime = (seconds) => {
      if (!seconds || isNaN(seconds)) return '0:00';
      const m = Math.floor(seconds / 60);
      const s = Math.floor(seconds % 60).toString().padStart(2, '0');
      return `${m}:${s}`;
    };

    return {
      videoPlayer,
      playerContainer,
      trimStart,
      trimEnd,
      selectedSongId,
      filterType,
      activeStickers,
      isPlaying,
      videoDuration,
      currentTime,
      activeTab,
      selectedMood,
      musicSearchQuery,
      loadingSongs,
      filteredSongs,
      previewAudioPlaying,
      currentPreviewSongId,
      selectedStickerIdx,
      filtersList,
      stickersCatalog,
      videoFilterStyle,
      onVideoLoaded,
      onPlayheadTimeUpdate,
      togglePlay,
      onTrimStartInput,
      onTrimEndInput,
      previewAudio,
      selectSong,
      addSticker,
      removeSticker,
      adjustStickerScale,
      rotateSticker,
      clearAllStickers,
      startDrag,
      saveEdits,
      formatTime
    };
  }
});
</script>

<style scoped>
/* Waveform Micro-animations */
@keyframes wave {
  0%, 100% { height: 4px; }
  50% { height: 12px; }
}
.animate-wave-1 { animation: wave 0.8s ease-in-out infinite; }
.animate-wave-2 { animation: wave 0.8s ease-in-out infinite 0.2s; }
.animate-wave-3 { animation: wave 0.8s ease-in-out infinite 0.4s; }

/* Custom slider thumb styles */
input[type="range"] {
  -webkit-appearance: none;
  background: rgba(255, 255, 255, 0.1);
  height: 6px;
  border-radius: 9999px;
  outline: none;
}
input[type="range"]::-webkit-slider-thumb {
  -webkit-appearance: none;
  width: 16px;
  height: 16px;
  border-radius: 9999px;
  background: #10b981;
  cursor: pointer;
  box-shadow: 0 0 8px rgba(16, 185, 129, 0.5);
  transition: transform 0.1s;
}
input[type="range"]::-webkit-slider-thumb:active {
  transform: scale(1.25);
}

.animate-fade-in {
  animation: fadeIn 0.25s cubic-bezier(0.16, 1, 0.3, 1) forwards;
}
@keyframes fadeIn {
  from { opacity: 0; transform: scale(0.98); }
  to { opacity: 1; transform: scale(1); }
}
</style>
