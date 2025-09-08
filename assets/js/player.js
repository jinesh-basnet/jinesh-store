// Audio Player
class AudioPlayer {
    constructor() {
        // Audio element
        this.audio = document.getElementById('audio');
        
        // Player elements
        this.playPauseBtn = document.getElementById('playPause');
        this.prevBtn = document.getElementById('prevTrack');
        this.nextBtn = document.getElementById('nextTrack');
        this.progressSlider = document.getElementById('progressSlider');
        this.progress = document.getElementById('progress');
        this.currentTimeEl = document.getElementById('currentTime');
        this.durationEl = document.getElementById('duration');
        this.volumeBtn = document.getElementById('volumeBtn');
        this.volumeSlider = document.getElementById('volumeSlider');
        this.playlistBtn = document.getElementById('playlistBtn');
        this.playlistPanel = document.getElementById('playlistPanel');
        this.closePlaylistBtn = document.getElementById('closePlaylist');
        this.repeatBtn = document.getElementById('repeatBtn');
        this.shuffleBtn = document.getElementById('shuffleBtn');
        this.playlistTracks = document.getElementById('playlistTracks');
        
        // Player state
        this.isPlaying = false;
        this.currentTrack = 0;
        this.playlist = [];
        this.isRepeat = false;
        this.isShuffle = false;
        
        // Initialize
        this.init();
    }
    
    init() {
        // Event listeners
        this.playPauseBtn.addEventListener('click', () => this.togglePlay());
        this.prevBtn.addEventListener('click', () => this.prevTrack());
        this.nextBtn.addEventListener('click', () => this.nextTrack());
        this.audio.addEventListener('timeupdate', () => this.updateProgress());
        this.audio.addEventListener('ended', () => this.handleTrackEnd());
        this.progressSlider.addEventListener('input', (e) => this.setProgress(e));
        this.volumeSlider.addEventListener('input', () => this.setVolume());
        this.volumeBtn.addEventListener('click', () => this.toggleMute());
        this.playlistBtn.addEventListener('click', () => this.togglePlaylist());
        this.closePlaylistBtn.addEventListener('click', () => this.togglePlaylist());
        this.repeatBtn.addEventListener('click', () => this.toggleRepeat());
        this.shuffleBtn.addEventListener('click', () => this.toggleShuffle());
        
        // Keyboard controls
        document.addEventListener('keydown', (e) => this.handleKeyboard(e));
        
        // Load playlist from localStorage if exists
        const savedPlaylist = localStorage.getItem('playlist');
        if (savedPlaylist) {
            this.playlist = JSON.parse(savedPlaylist);
            this.renderPlaylist();
        }
    }
    
    // Play/Pause
    togglePlay() {
        if (this.isPlaying) {
            this.audio.pause();
            this.playPauseBtn.innerHTML = '<i class="fas fa-play"></i>';
        } else {
            this.audio.play();
            this.playPauseBtn.innerHTML = '<i class="fas fa-pause"></i>';
        }
        this.isPlaying = !this.isPlaying;
    }
    
    // Update Progress
    updateProgress() {
        const { duration, currentTime } = this.audio;
        const progressPercent = (currentTime / duration) * 100;
        this.progress.style.width = `${progressPercent}%`;
        this.progressSlider.value = progressPercent;
        
        // Update time displays
        this.currentTimeEl.textContent = this.formatTime(currentTime);
        this.durationEl.textContent = this.formatTime(duration);
    }
    
    // Set Progress
    setProgress(e) {
        const width = this.progressSlider.clientWidth;
        const clickX = e.offsetX;
        const duration = this.audio.duration;
        this.audio.currentTime = (clickX / width) * duration;
    }
    
    // Format Time
    formatTime(seconds) {
        const minutes = Math.floor(seconds / 60);
        const secs = Math.floor(seconds % 60);
        return `${minutes}:${secs.toString().padStart(2, '0')}`;
    }
    
    // Set Volume
    setVolume() {
        const volume = this.volumeSlider.value / 100;
        this.audio.volume = volume;
        
        // Update volume icon
        if (volume === 0) {
            this.volumeBtn.innerHTML = '<i class="fas fa-volume-mute"></i>';
        } else if (volume < 0.5) {
            this.volumeBtn.innerHTML = '<i class="fas fa-volume-down"></i>';
        } else {
            this.volumeBtn.innerHTML = '<i class="fas fa-volume-up"></i>';
        }
        
        // Save volume preference
        localStorage.setItem('volume', volume);
    }
    
    // Toggle Mute
    toggleMute() {
        if (this.audio.volume > 0) {
            this.audio.volume = 0;
            this.volumeSlider.value = 0;
            this.volumeBtn.innerHTML = '<i class="fas fa-volume-mute"></i>';
        } else {
            const savedVolume = localStorage.getItem('volume') || 1;
            this.audio.volume = savedVolume;
            this.volumeSlider.value = savedVolume * 100;
            this.volumeBtn.innerHTML = '<i class="fas fa-volume-up"></i>';
        }
    }
    
    // Load Track
    loadTrack(track) {
        const { title, artist, cover, file } = track;
        
        document.getElementById('playerTitle').textContent = title;
        document.getElementById('playerArtist').textContent = artist;
        document.getElementById('playerCover').src = cover;
        this.audio.src = file;
        
        // Reset progress
        this.progress.style.width = '0%';
        this.progressSlider.value = 0;
        this.currentTimeEl.textContent = '0:00';
        this.durationEl.textContent = '0:00';
        
        // Play track
        this.audio.load();
        this.audio.play();
        this.isPlaying = true;
        this.playPauseBtn.innerHTML = '<i class="fas fa-pause"></i>';
        
        // Update active track in playlist
        this.updateActiveTrack();
    }
    
    // Next Track
    nextTrack() {
        if (this.isShuffle) {
            this.currentTrack = Math.floor(Math.random() * this.playlist.length);
        } else {
            this.currentTrack = (this.currentTrack + 1) % this.playlist.length;
        }
        this.loadTrack(this.playlist[this.currentTrack]);
    }
    
    // Previous Track
    prevTrack() {
        if (this.isShuffle) {
            this.currentTrack = Math.floor(Math.random() * this.playlist.length);
        } else {
            this.currentTrack = (this.currentTrack - 1 + this.playlist.length) % this.playlist.length;
        }
        this.loadTrack(this.playlist[this.currentTrack]);
    }
    
    // Handle Track End
    handleTrackEnd() {
        if (this.isRepeat) {
            this.audio.play();
        } else {
            this.nextTrack();
        }
    }
    
    // Toggle Repeat
    toggleRepeat() {
        this.isRepeat = !this.isRepeat;
        this.audio.loop = this.isRepeat;
        this.repeatBtn.classList.toggle('active', this.isRepeat);
    }
    
    // Toggle Shuffle
    toggleShuffle() {
        this.isShuffle = !this.isShuffle;
        this.shuffleBtn.classList.toggle('active', this.isShuffle);
    }
    
    // Toggle Playlist Panel
    togglePlaylist() {
        this.playlistPanel.classList.toggle('show');
    }
    
    // Handle Keyboard Controls
    handleKeyboard(e) {
        if (e.code === 'Space' && !e.target.matches('input, textarea')) {
            e.preventDefault();
            this.togglePlay();
        } else if (e.code === 'ArrowLeft') {
            this.prevTrack();
        } else if (e.code === 'ArrowRight') {
            this.nextTrack();
        }
    }
    
    // Add Track to Playlist
    addTrack(track) {
        // Check if track already exists
        const exists = this.playlist.some(t => t.id === track.id);
        if (!exists) {
            this.playlist.push(track);
            this.savePlaylist();
            this.renderPlaylist();
            
            // If this is the first track, play it
            if (this.playlist.length === 1) {
                this.loadTrack(track);
            }
        }
    }
    
    // Remove Track from Playlist
    removeTrack(trackId) {
        const index = this.playlist.findIndex(t => t.id === trackId);
        if (index !== -1) {
            this.playlist.splice(index, 1);
            this.savePlaylist();
            this.renderPlaylist();
            
            // If we removed the current track, play the next one
            if (index === this.currentTrack && this.playlist.length > 0) {
                this.currentTrack = Math.min(index, this.playlist.length - 1);
                this.loadTrack(this.playlist[this.currentTrack]);
            } else if (this.playlist.length === 0) {
                this.resetPlayer();
            }
        }
    }
    
    // Save Playlist to localStorage
    savePlaylist() {
        localStorage.setItem('playlist', JSON.stringify(this.playlist));
    }
    
    // Render Playlist
    renderPlaylist() {
        this.playlistTracks.innerHTML = this.playlist.map((track, index) => `
            <div class="playlist-track ${index === this.currentTrack ? 'active' : ''}" data-id="${track.id}">
                <img src="${track.cover}" alt="${track.title}" class="track-cover">
                <div class="track-info">
                    <h4>${track.title}</h4>
                    <p>${track.artist}</p>
                </div>
                <button class="remove-track" title="Remove from playlist">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        `).join('');
        
        // Add event listeners to playlist tracks
        this.playlistTracks.querySelectorAll('.playlist-track').forEach(track => {
            track.addEventListener('click', (e) => {
                if (!e.target.closest('.remove-track')) {
                    const trackId = track.dataset.id;
                    const index = this.playlist.findIndex(t => t.id === trackId);
                    if (index !== -1) {
                        this.currentTrack = index;
                        this.loadTrack(this.playlist[index]);
                    }
                }
            });
        });
        
        // Add event listeners to remove buttons
        this.playlistTracks.querySelectorAll('.remove-track').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                const trackId = btn.closest('.playlist-track').dataset.id;
                this.removeTrack(trackId);
            });
        });
    }
    
    // Update Active Track in Playlist
    updateActiveTrack() {
        this.playlistTracks.querySelectorAll('.playlist-track').forEach((track, index) => {
            track.classList.toggle('active', index === this.currentTrack);
        });
    }
    
    // Reset Player
    resetPlayer() {
        document.getElementById('playerTitle').textContent = 'No track selected';
        document.getElementById('playerArtist').textContent = '-';
        document.getElementById('playerCover').src = '';
        this.audio.src = '';
        this.progress.style.width = '0%';
        this.progressSlider.value = 0;
        this.currentTimeEl.textContent = '0:00';
        this.durationEl.textContent = '0:00';
        this.isPlaying = false;
        this.playPauseBtn.innerHTML = '<i class="fas fa-play"></i>';
    }
    
    // Initialize Player with Tracks
    initPlayer(tracks) {
        this.playlist = tracks;
        this.savePlaylist();
        this.renderPlaylist();
        if (this.playlist.length > 0) {
            this.loadTrack(this.playlist[0]);
        }
    }
}

// Initialize player when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    window.player = new AudioPlayer();
    
    // Load volume preference
    const savedVolume = localStorage.getItem('volume');
    if (savedVolume !== null) {
        window.player.audio.volume = savedVolume;
        window.player.volumeSlider.value = savedVolume * 100;
        window.player.setVolume();
    }
}); 