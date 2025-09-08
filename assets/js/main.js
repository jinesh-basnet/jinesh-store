// Main JavaScript file for common functionality

// Mobile Menu Toggle
document.addEventListener('DOMContentLoaded', () => {
    const mobileMenuToggle = document.querySelector('.mobile-menu-toggle');
    const mobileMenu = document.querySelector('.mobile-menu');
    
    if (mobileMenuToggle && mobileMenu) {
        mobileMenuToggle.addEventListener('click', () => {
            mobileMenu.classList.toggle('show');
            mobileMenuToggle.classList.toggle('active');
        });
    }
    
    // Close mobile menu when clicking outside
    document.addEventListener('click', (e) => {
        if (mobileMenu && mobileMenu.classList.contains('show') && 
            !e.target.closest('.mobile-menu') && 
            !e.target.closest('.mobile-menu-toggle')) {
            mobileMenu.classList.remove('show');
            mobileMenuToggle.classList.remove('active');
        }
    });
});

// User Menu Toggle
document.addEventListener('DOMContentLoaded', () => {
    const userMenuToggle = document.querySelector('.user-menu-toggle');
    const userDropdown = document.querySelector('.user-dropdown');
    
    if (userMenuToggle && userDropdown) {
        userMenuToggle.addEventListener('click', (e) => {
            e.stopPropagation();
            userDropdown.classList.toggle('show');
            userMenuToggle.classList.toggle('active');
        });
        
        // Close dropdown when clicking outside
        document.addEventListener('click', (e) => {
            if (userDropdown.classList.contains('show') && 
                !e.target.closest('.user-menu')) {
                userDropdown.classList.remove('show');
                userMenuToggle.classList.remove('active');
            }
        });
    }
});

// Alert Messages
document.addEventListener('DOMContentLoaded', () => {
    const alerts = document.querySelectorAll('.alert');
    
    alerts.forEach(alert => {
        const closeBtn = alert.querySelector('.alert-close');
        if (closeBtn) {
            closeBtn.addEventListener('click', () => {
                alert.classList.add('fade-out');
                setTimeout(() => alert.remove(), 300);
            });
        }
        
        // Auto-hide success messages after 5 seconds
        if (alert.classList.contains('alert-success')) {
            setTimeout(() => {
                alert.classList.add('fade-out');
                setTimeout(() => alert.remove(), 300);
            }, 5000);
        }
    });
});

// Form Validation
document.addEventListener('DOMContentLoaded', () => {
    const forms = document.querySelectorAll('form[data-validate]');
    
    forms.forEach(form => {
        form.addEventListener('submit', (e) => {
            let isValid = true;
            const requiredFields = form.querySelectorAll('[required]');
            
            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    isValid = false;
                    field.classList.add('error');
                    
                    // Add error message if not exists
                    let errorMsg = field.nextElementSibling;
                    if (!errorMsg || !errorMsg.classList.contains('error-message')) {
                        errorMsg = document.createElement('div');
                        errorMsg.className = 'error-message';
                        errorMsg.textContent = 'This field is required';
                        field.parentNode.insertBefore(errorMsg, field.nextSibling);
                    }
                } else {
                    field.classList.remove('error');
                    const errorMsg = field.nextElementSibling;
                    if (errorMsg && errorMsg.classList.contains('error-message')) {
                        errorMsg.remove();
                    }
                }
            });
            
            if (!isValid) {
                e.preventDefault();
            }
        });
        
        // Remove error state on input
        form.querySelectorAll('input, textarea, select').forEach(field => {
            field.addEventListener('input', () => {
                field.classList.remove('error');
                const errorMsg = field.nextElementSibling;
                if (errorMsg && errorMsg.classList.contains('error-message')) {
                    errorMsg.remove();
                }
            });
        });
    });
});

// Infinite Scroll
document.addEventListener('DOMContentLoaded', () => {
    const infiniteScrollContainers = document.querySelectorAll('[data-infinite-scroll]');
    
    infiniteScrollContainers.forEach(container => {
        const loadMoreBtn = container.querySelector('.load-more');
        const itemsContainer = container.querySelector('.items-container');
        let page = 1;
        let isLoading = false;
        
        if (loadMoreBtn && itemsContainer) {
            loadMoreBtn.addEventListener('click', async () => {
                if (isLoading) return;
                
                isLoading = true;
                loadMoreBtn.classList.add('loading');
                loadMoreBtn.disabled = true;
                
                try {
                    const response = await fetch(`${loadMoreBtn.dataset.url}?page=${page + 1}`);
                    const data = await response.json();
                    
                    if (data.items && data.items.length > 0) {
                        itemsContainer.insertAdjacentHTML('beforeend', data.items);
                        page++;
                        
                        if (!data.hasMore) {
                            loadMoreBtn.style.display = 'none';
                        }
                    } else {
                        loadMoreBtn.style.display = 'none';
                    }
                } catch (error) {
                    console.error('Error loading more items:', error);
                } finally {
                    isLoading = false;
                    loadMoreBtn.classList.remove('loading');
                    loadMoreBtn.disabled = false;
                }
            });
        }
    });
});

// Lazy Loading Images
document.addEventListener('DOMContentLoaded', () => {
    const lazyImages = document.querySelectorAll('img[data-src]');
    
    if ('IntersectionObserver' in window) {
        const imageObserver = new IntersectionObserver((entries, observer) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const img = entry.target;
                    img.src = img.dataset.src;
                    img.removeAttribute('data-src');
                    imageObserver.unobserve(img);
                }
            });
        });
        
        lazyImages.forEach(img => imageObserver.observe(img));
    } else {
        // Fallback for browsers that don't support IntersectionObserver
        lazyImages.forEach(img => {
            img.src = img.dataset.src;
            img.removeAttribute('data-src');
        });
    }
});

// Smooth Scroll
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });
});

// Track Preview
document.addEventListener('DOMContentLoaded', () => {
    const previewButtons = document.querySelectorAll('[data-preview]');
    
    previewButtons.forEach(button => {
        button.addEventListener('click', async (e) => {
            e.preventDefault();
            
            const trackId = button.dataset.preview;
            const player = window.player;
            
            if (player) {
                try {
                    const response = await fetch(`${button.dataset.url}?id=${trackId}`);
                    const track = await response.json();
                    
                    if (track) {
                        player.addTrack(track);
                    }
                } catch (error) {
                    console.error('Error loading track preview:', error);
                }
            }
        });
    });
});

// Add to Cart
document.addEventListener('DOMContentLoaded', () => {
    const addToCartButtons = document.querySelectorAll('[data-add-to-cart]');
    
    addToCartButtons.forEach(button => {
        button.addEventListener('click', async (e) => {
            e.preventDefault();
            
            if (button.classList.contains('loading')) return;
            
            button.classList.add('loading');
            button.disabled = true;
            
            try {
                const response = await fetch(button.dataset.url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({
                        track_id: button.dataset.addToCart,
                        csrf_token: document.querySelector('meta[name="csrf-token"]').content
                    })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    // Show success message
                    const alert = document.createElement('div');
                    alert.className = 'alert alert-success';
                    alert.innerHTML = `
                        <i class="fas fa-check-circle"></i>
                        ${data.message}
                        <button class="alert-close">&times;</button>
                    `;
                    document.querySelector('.main').insertBefore(alert, document.querySelector('.main').firstChild);
                    
                    // Update cart count
                    const cartCount = document.querySelector('.cart-count');
                    if (cartCount) {
                        cartCount.textContent = data.cart_count;
                    }
                    
                    // Update button state
                    button.classList.add('added');
                    button.innerHTML = '<i class="fas fa-check"></i> Added to Cart';
                    
                    setTimeout(() => {
                        button.classList.remove('added');
                        button.innerHTML = '<i class="fas fa-shopping-cart"></i> Add to Cart';
                    }, 2000);
                } else {
                    throw new Error(data.message);
                }
            } catch (error) {
                // Show error message
                const alert = document.createElement('div');
                alert.className = 'alert alert-danger';
                alert.innerHTML = `
                    <i class="fas fa-exclamation-circle"></i>
                    ${error.message}
                    <button class="alert-close">&times;</button>
                `;
                document.querySelector('.main').insertBefore(alert, document.querySelector('.main').firstChild);
            } finally {
                button.classList.remove('loading');
                button.disabled = false;
            }
        });
    });
});

// Like/Unlike Track
document.addEventListener('DOMContentLoaded', () => {
    const likeButtons = document.querySelectorAll('[data-like]');
    
    likeButtons.forEach(button => {
        button.addEventListener('click', async (e) => {
            e.preventDefault();
            
            if (!is_logged_in) {
                window.location.href = '/login.php';
                return;
            }
            
            if (button.classList.contains('loading')) return;
            
            button.classList.add('loading');
            
            try {
                const response = await fetch(button.dataset.url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({
                        track_id: button.dataset.like,
                        csrf_token: document.querySelector('meta[name="csrf-token"]').content
                    })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    button.classList.toggle('liked', data.liked);
                    button.querySelector('.like-count').textContent = data.likes_count;
                } else {
                    throw new Error(data.message);
                }
            } catch (error) {
                console.error('Error liking/unliking track:', error);
            } finally {
                button.classList.remove('loading');
            }
        });
    });
});

// Follow/Unfollow Artist
document.addEventListener('DOMContentLoaded', () => {
    const followButtons = document.querySelectorAll('[data-follow]');
    
    followButtons.forEach(button => {
        button.addEventListener('click', async (e) => {
            e.preventDefault();
            
            if (!is_logged_in) {
                window.location.href = '/login.php';
                return;
            }
            
            if (button.classList.contains('loading')) return;
            
            button.classList.add('loading');
            
            try {
                const response = await fetch(button.dataset.url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({
                        artist_id: button.dataset.follow,
                        csrf_token: document.querySelector('meta[name="csrf-token"]').content
                    })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    button.classList.toggle('following', data.following);
                    button.textContent = data.following ? 'Following' : 'Follow';
                    button.querySelector('.followers-count').textContent = data.followers_count;
                } else {
                    throw new Error(data.message);
                }
            } catch (error) {
                console.error('Error following/unfollowing artist:', error);
            } finally {
                button.classList.remove('loading');
            }
        });
    });
});

// Search Autocomplete
document.addEventListener('DOMContentLoaded', () => {
    const searchInput = document.querySelector('.search-form input[name="q"]');
    const searchResults = document.createElement('div');
    searchResults.className = 'search-results';
    let searchTimeout;
    
    if (searchInput) {
        searchInput.parentNode.appendChild(searchResults);
        
        searchInput.addEventListener('input', (e) => {
            const query = e.target.value.trim();
            
            clearTimeout(searchTimeout);
            
            if (query.length < 2) {
                searchResults.style.display = 'none';
                return;
            }
            
            searchTimeout = setTimeout(async () => {
                try {
                    const response = await fetch(`/search.php?q=${encodeURIComponent(query)}&ajax=1`);
                    const data = await response.json();
                    
                    if (data.results && data.results.length > 0) {
                        searchResults.innerHTML = data.results.map(result => `
                            <a href="${result.url}" class="search-result">
                                <img src="${result.image}" alt="${result.title}" class="result-image">
                                <div class="result-info">
                                    <h4>${result.title}</h4>
                                    <p>${result.subtitle}</p>
                                </div>
                            </a>
                        `).join('');
                        searchResults.style.display = 'block';
                    } else {
                        searchResults.innerHTML = '<div class="no-results">No results found</div>';
                        searchResults.style.display = 'block';
                    }
                } catch (error) {
                    console.error('Error fetching search results:', error);
                }
            }, 300);
        });
        
        // Close search results when clicking outside
        document.addEventListener('click', (e) => {
            if (!e.target.closest('.search-form')) {
                searchResults.style.display = 'none';
            }
        });
    }
});

// Theme Switcher
document.addEventListener('DOMContentLoaded', () => {
    const themeToggle = document.querySelector('.theme-toggle');
    const prefersDarkScheme = window.matchMedia('(prefers-color-scheme: dark)');
    
    // Get saved theme preference
    const savedTheme = localStorage.getItem('theme');
    
    // Set initial theme
    if (savedTheme) {
        document.documentElement.setAttribute('data-theme', savedTheme);
    } else if (prefersDarkScheme.matches) {
        document.documentElement.setAttribute('data-theme', 'dark');
    }
    
    if (themeToggle) {
        themeToggle.addEventListener('click', () => {
            const currentTheme = document.documentElement.getAttribute('data-theme');
            const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
            
            document.documentElement.setAttribute('data-theme', newTheme);
            localStorage.setItem('theme', newTheme);
            
            themeToggle.innerHTML = newTheme === 'dark' ? 
                '<i class="fas fa-sun"></i>' : 
                '<i class="fas fa-moon"></i>';
        });
        
        // Set initial icon
        const currentTheme = document.documentElement.getAttribute('data-theme');
        themeToggle.innerHTML = currentTheme === 'dark' ? 
            '<i class="fas fa-sun"></i>' : 
            '<i class="fas fa-moon"></i>';
    }
}); 