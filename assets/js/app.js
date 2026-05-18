/**
 * TeleBoost — Main Application JavaScript
 * Premium Telegram Services SaaS Platform
 */

// ═══════════════════════════════════════════════════════════════
// Navigation
// ═══════════════════════════════════════════════════════════════

function toggleMobileMenu() {
    const menu = document.getElementById('mobile-menu');
    const btn = document.getElementById('mobile-menu-btn');
    menu.classList.toggle('hidden');
    const icon = btn.querySelector('i');
    icon.classList.toggle('fa-bars');
    icon.classList.toggle('fa-times');
}

function toggleUserMenu() {
    document.getElementById('user-menu').classList.toggle('hidden');
}

// Close menus on outside click
document.addEventListener('click', (e) => {
    const userMenu = document.getElementById('user-menu');
    if (userMenu && !e.target.closest('#user-menu') && !e.target.closest('[onclick*="toggleUserMenu"]')) {
        userMenu.classList.add('hidden');
    }
});

// Navbar scroll effect
let lastScroll = 0;
window.addEventListener('scroll', () => {
    const nav = document.getElementById('main-nav');
    if (!nav) return;
    const currentScroll = window.pageYOffset;
    if (currentScroll > 50) {
        nav.classList.add('shadow-2xl');
    } else {
        nav.classList.remove('shadow-2xl');
    }
    lastScroll = currentScroll;
});

// ═══════════════════════════════════════════════════════════════
// Particle Background
// ═══════════════════════════════════════════════════════════════

function initParticles() {
    const canvas = document.getElementById('particles-canvas');
    if (!canvas) return;
    const ctx = canvas.getContext('2d');
    let particles = [];
    const particleCount = window.innerWidth < 768 ? 30 : 60;

    function resize() {
        canvas.width = window.innerWidth;
        canvas.height = window.innerHeight;
    }
    resize();
    window.addEventListener('resize', resize);

    class Particle {
        constructor() {
            this.reset();
        }
        reset() {
            this.x = Math.random() * canvas.width;
            this.y = Math.random() * canvas.height;
            this.size = Math.random() * 2 + 0.5;
            this.speedX = (Math.random() - 0.5) * 0.5;
            this.speedY = (Math.random() - 0.5) * 0.5;
            this.opacity = Math.random() * 0.5 + 0.1;
            this.color = Math.random() > 0.5 ? '99,102,241' : '168,85,247';
        }
        update() {
            this.x += this.speedX;
            this.y += this.speedY;
            if (this.x < 0 || this.x > canvas.width) this.speedX *= -1;
            if (this.y < 0 || this.y > canvas.height) this.speedY *= -1;
        }
        draw() {
            ctx.beginPath();
            ctx.arc(this.x, this.y, this.size, 0, Math.PI * 2);
            ctx.fillStyle = `rgba(${this.color},${this.opacity})`;
            ctx.fill();
        }
    }

    for (let i = 0; i < particleCount; i++) {
        particles.push(new Particle());
    }

    function connectParticles() {
        for (let i = 0; i < particles.length; i++) {
            for (let j = i + 1; j < particles.length; j++) {
                const dx = particles[i].x - particles[j].x;
                const dy = particles[i].y - particles[j].y;
                const dist = Math.sqrt(dx * dx + dy * dy);
                if (dist < 150) {
                    ctx.beginPath();
                    ctx.strokeStyle = `rgba(99,102,241,${0.08 * (1 - dist / 150)})`;
                    ctx.lineWidth = 0.5;
                    ctx.moveTo(particles[i].x, particles[i].y);
                    ctx.lineTo(particles[j].x, particles[j].y);
                    ctx.stroke();
                }
            }
        }
    }

    function animate() {
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        particles.forEach(p => { p.update(); p.draw(); });
        connectParticles();
        requestAnimationFrame(animate);
    }
    animate();
}

// ═══════════════════════════════════════════════════════════════
// Three.js Background
// ═══════════════════════════════════════════════════════════════

function initThreeBackground() {
    const container = document.getElementById('three-bg');
    if (!container || typeof THREE === 'undefined') return;

    const scene = new THREE.Scene();
    const camera = new THREE.PerspectiveCamera(75, window.innerWidth / window.innerHeight, 0.1, 1000);
    const renderer = new THREE.WebGLRenderer({ alpha: true, antialias: true });
    renderer.setSize(window.innerWidth, window.innerHeight);
    renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
    container.appendChild(renderer.domElement);

    // Floating geometric shapes
    const shapes = [];
    const geometries = [
        new THREE.IcosahedronGeometry(0.5, 0),
        new THREE.OctahedronGeometry(0.4, 0),
        new THREE.TetrahedronGeometry(0.4, 0),
        new THREE.TorusGeometry(0.3, 0.1, 8, 16),
    ];

    for (let i = 0; i < 12; i++) {
        const geo = geometries[i % geometries.length];
        const mat = new THREE.MeshBasicMaterial({
            color: i % 2 === 0 ? 0x6366f1 : 0x8b5cf6,
            wireframe: true,
            transparent: true,
            opacity: 0.08,
        });
        const mesh = new THREE.Mesh(geo, mat);
        mesh.position.set(
            (Math.random() - 0.5) * 20,
            (Math.random() - 0.5) * 20,
            (Math.random() - 0.5) * 10 - 5
        );
        mesh.rotation.set(Math.random() * Math.PI, Math.random() * Math.PI, 0);
        mesh.userData = {
            rotSpeed: { x: (Math.random() - 0.5) * 0.005, y: (Math.random() - 0.5) * 0.005 },
            floatSpeed: Math.random() * 0.002 + 0.001,
            floatOffset: Math.random() * Math.PI * 2,
        };
        shapes.push(mesh);
        scene.add(mesh);
    }

    camera.position.z = 8;

    let mouseX = 0, mouseY = 0;
    document.addEventListener('mousemove', (e) => {
        mouseX = (e.clientX / window.innerWidth - 0.5) * 2;
        mouseY = (e.clientY / window.innerHeight - 0.5) * 2;
    });

    function animate() {
        requestAnimationFrame(animate);
        shapes.forEach(s => {
            s.rotation.x += s.userData.rotSpeed.x;
            s.rotation.y += s.userData.rotSpeed.y;
            s.position.y += Math.sin(Date.now() * s.userData.floatSpeed + s.userData.floatOffset) * 0.002;
        });
        camera.position.x += (mouseX * 0.3 - camera.position.x) * 0.02;
        camera.position.y += (-mouseY * 0.3 - camera.position.y) * 0.02;
        camera.lookAt(scene.position);
        renderer.render(scene, camera);
    }
    animate();

    window.addEventListener('resize', () => {
        camera.aspect = window.innerWidth / window.innerHeight;
        camera.updateProjectionMatrix();
        renderer.setSize(window.innerWidth, window.innerHeight);
    });
}

// ═══════════════════════════════════════════════════════════════
// GSAP Scroll Animations
// ═══════════════════════════════════════════════════════════════

function initGSAPAnimations() {
    if (typeof gsap === 'undefined' || typeof ScrollTrigger === 'undefined') return;
    gsap.registerPlugin(ScrollTrigger);

    // Fade-in-up elements
    gsap.utils.toArray('.gsap-fade-up').forEach(el => {
        gsap.fromTo(el, { y: 40, opacity: 0 }, {
            scrollTrigger: { trigger: el, start: 'top 90%', toggleActions: 'play none none none' },
            y: 0, opacity: 1, duration: 0.8, ease: 'power3.out'
        });
    });

    // Stagger children
    gsap.utils.toArray('.gsap-stagger').forEach(container => {
        const children = container.children;
        gsap.fromTo(children, { y: 30, opacity: 0 }, {
            scrollTrigger: { trigger: container, start: 'top 90%', toggleActions: 'play none none none' },
            y: 0, opacity: 1, duration: 0.6, stagger: 0.15, ease: 'power3.out'
        });
    });

    // Scale in
    gsap.utils.toArray('.gsap-scale').forEach(el => {
        gsap.fromTo(el, { scale: 0.8, opacity: 0 }, {
            scrollTrigger: { trigger: el, start: 'top 90%', toggleActions: 'play none none none' },
            scale: 1, opacity: 1, duration: 0.8, ease: 'back.out(1.7)'
        });
    });

    // Slide from left
    gsap.utils.toArray('.gsap-slide-left').forEach(el => {
        gsap.fromTo(el, { x: -60, opacity: 0 }, {
            scrollTrigger: { trigger: el, start: 'top 90%', toggleActions: 'play none none none' },
            x: 0, opacity: 1, duration: 0.8, ease: 'power3.out'
        });
    });

    // Slide from right
    gsap.utils.toArray('.gsap-slide-right').forEach(el => {
        gsap.fromTo(el, { x: 60, opacity: 0 }, {
            scrollTrigger: { trigger: el, start: 'top 90%', toggleActions: 'play none none none' },
            x: 0, opacity: 1, duration: 0.8, ease: 'power3.out'
        });
    });
}

// ═══════════════════════════════════════════════════════════════
// Animated Counters
// ═══════════════════════════════════════════════════════════════

function initCounters() {
    const counters = document.querySelectorAll('[data-counter]');
    if (!counters.length) return;

    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting && !entry.target.dataset.counted) {
                entry.target.dataset.counted = 'true';
                animateCounter(entry.target);
            }
        });
    }, { threshold: 0.5 });

    counters.forEach(el => observer.observe(el));
}

function animateCounter(el) {
    const target = parseInt(el.dataset.counter);
    const duration = 2000;
    const prefix = el.dataset.prefix || '';
    const suffix = el.dataset.suffix || '';
    let start = 0;
    const startTime = performance.now();

    function update(currentTime) {
        const elapsed = currentTime - startTime;
        const progress = Math.min(elapsed / duration, 1);
        const eased = 1 - Math.pow(1 - progress, 3);
        const current = Math.floor(eased * target);

        el.textContent = prefix + current.toLocaleString() + suffix;

        if (progress < 1) {
            requestAnimationFrame(update);
        } else {
            el.textContent = prefix + target.toLocaleString() + suffix;
        }
    }
    requestAnimationFrame(update);
}

// ═══════════════════════════════════════════════════════════════
// Service Card Mouse Tracking
// ═══════════════════════════════════════════════════════════════

function initCardTracking() {
    document.querySelectorAll('.service-card').forEach(card => {
        card.addEventListener('mousemove', (e) => {
            const rect = card.getBoundingClientRect();
            card.style.setProperty('--mouse-x', `${e.clientX - rect.left}px`);
            card.style.setProperty('--mouse-y', `${e.clientY - rect.top}px`);
        });
    });
}

// ═══════════════════════════════════════════════════════════════
// Countdown Timer
// ═══════════════════════════════════════════════════════════════

function initCountdowns() {
    document.querySelectorAll('[data-countdown]').forEach(el => {
        const targetDate = new Date(el.dataset.countdown).getTime();

        function update() {
            const now = Date.now();
            const diff = targetDate - now;

            if (diff <= 0) {
                el.innerHTML = '<span class="text-red-400 font-semibold">Expired</span>';
                return;
            }

            const days = Math.floor(diff / 86400000);
            const hours = Math.floor((diff % 86400000) / 3600000);
            const mins = Math.floor((diff % 3600000) / 60000);
            const secs = Math.floor((diff % 60000) / 1000);

            el.innerHTML = `
                <div class="countdown-box"><span class="number">${days}</span><span class="label">Days</span></div>
                <div class="countdown-box"><span class="number">${hours}</span><span class="label">Hours</span></div>
                <div class="countdown-box"><span class="number">${mins}</span><span class="label">Mins</span></div>
                <div class="countdown-box"><span class="number">${secs}</span><span class="label">Secs</span></div>
            `;
        }

        update();
        setInterval(update, 1000);
    });
}

// ═══════════════════════════════════════════════════════════════
// Form Helpers
// ═══════════════════════════════════════════════════════════════

function showLoading(btn) {
    btn.disabled = true;
    btn.dataset.originalText = btn.innerHTML;
    btn.innerHTML = '<div class="spinner spinner-sm inline-block mr-2"></div><span>Processing...</span>';
}

function hideLoading(btn) {
    btn.disabled = false;
    if (btn.dataset.originalText) {
        btn.innerHTML = btn.dataset.originalText;
    }
}

function showToast(message, type = 'info') {
    const colors = {
        success: 'bg-green-500/10 border-green-500/20 text-green-400',
        error: 'bg-red-500/10 border-red-500/20 text-red-400',
        warning: 'bg-yellow-500/10 border-yellow-500/20 text-yellow-400',
        info: 'bg-blue-500/10 border-blue-500/20 text-blue-400',
    };
    const icons = {
        success: 'fa-check-circle',
        error: 'fa-exclamation-circle',
        warning: 'fa-exclamation-triangle',
        info: 'fa-info-circle',
    };

    const toast = document.createElement('div');
    toast.className = `fixed top-24 right-4 z-[60] animate-slide-up`;
    toast.innerHTML = `
        <div class="px-6 py-4 rounded-xl backdrop-blur-xl border shadow-2xl max-w-sm ${colors[type] || colors.info}">
            <div class="flex items-start space-x-3">
                <i class="fas ${icons[type] || icons.info} mt-0.5"></i>
                <p class="text-sm font-medium">${message}</p>
                <button onclick="this.closest('.fixed').remove()" class="ml-auto text-current opacity-50 hover:opacity-100"><i class="fas fa-times"></i></button>
            </div>
        </div>
    `;
    document.body.appendChild(toast);
    setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transform = 'translateX(100%)';
        toast.style.transition = 'all 0.5s ease';
        setTimeout(() => toast.remove(), 500);
    }, 5000);
}

// ═══════════════════════════════════════════════════════════════
// AJAX Helper
// ═══════════════════════════════════════════════════════════════

async function apiRequest(url, options = {}) {
    const defaults = {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
    };
    const config = { ...defaults, ...options };

    try {
        const response = await fetch(url, config);
        const data = await response.json();
        return data;
    } catch (error) {
        console.error('API Error:', error);
        return { success: false, error: 'Network error. Please try again.' };
    }
}

// ═══════════════════════════════════════════════════════════════
// Coupon Validation
// ═══════════════════════════════════════════════════════════════

async function validateCoupon(code, amount) {
    const csrfToken = document.querySelector('[name="_csrf_token"]')?.value || '';
    const result = await apiRequest('/api/validate-coupon.php', {
        body: JSON.stringify({ code, amount, _csrf_token: csrfToken })
    });
    return result;
}

// ═══════════════════════════════════════════════════════════════
// Skeleton Loading
// ═══════════════════════════════════════════════════════════════

function showSkeleton(container, count = 3) {
    let html = '';
    for (let i = 0; i < count; i++) {
        html += `
            <div class="glass p-6 mb-4">
                <div class="skeleton h-4 w-3/4 mb-3"></div>
                <div class="skeleton h-3 w-1/2 mb-2"></div>
                <div class="skeleton h-3 w-2/3"></div>
            </div>
        `;
    }
    container.innerHTML = html;
}

// ═══════════════════════════════════════════════════════════════
// Initialize Everything
// ═══════════════════════════════════════════════════════════════

document.addEventListener('DOMContentLoaded', () => {
    initParticles();
    initThreeBackground();
    initGSAPAnimations();
    initCounters();
    initCardTracking();
    initCountdowns();

    // Page enter animation
    document.querySelector('main')?.classList.add('page-enter');
});
