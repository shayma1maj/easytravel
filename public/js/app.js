/* ===== Forum Agence de Voyage - JavaScript ===== */

document.addEventListener('DOMContentLoaded', function () {

    // ===== DARK/LIGHT THEME TOGGLE =====
    const themeToggle = document.getElementById('themeToggle');
    const themeIcon = document.getElementById('themeIcon');
    const html = document.documentElement;

    // Load saved theme
    const savedTheme = localStorage.getItem('theme') || 'light';
    html.setAttribute('data-theme', savedTheme);
    updateThemeIcon(savedTheme);

    if (themeToggle) {
        themeToggle.addEventListener('click', function () {
            const current = html.getAttribute('data-theme');
            const next = current === 'light' ? 'dark' : 'light';

            // Smooth fade transition
            document.body.style.opacity = '0.95';
            setTimeout(() => {
                html.setAttribute('data-theme', next);
                localStorage.setItem('theme', next);
                updateThemeIcon(next);
                document.body.style.opacity = '1';
            }, 150);
        });
    }

    function updateThemeIcon(theme) {
        if (themeIcon) {
            themeIcon.className = theme === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
        }
    }

    // ===== LIKE BUTTON (AJAX) =====
    document.querySelectorAll('.like-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const postId = this.dataset.postId;
            const countSpan = this.querySelector('.likes-count');

            fetch('/forum/post/' + postId + '/like', {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                },
            })
                .then(function (res) { return res.json(); })
                .then(function (data) {
                    if (countSpan) {
                        countSpan.textContent = '(' + data.likes + ')';
                    }
                    btn.classList.add('liked');
                    // Pulse animation
                    var icon = btn.querySelector('i');
                    if (icon) {
                        icon.style.color = '#e74c3c';
                    }
                })
                .catch(function (err) { console.error('Like error:', err); });
        });
    });

    // ===== REACTION BUTTONS (AJAX) =====
    document.querySelectorAll('.react-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const postId = this.dataset.postId;
            const reactionType = this.dataset.reaction;

            const formData = new FormData();
            formData.append('reaction_type', reactionType);

            fetch('/forum/post/' + postId + '/react', {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                },
            })
                .then(function (res) { return res.json(); })
                .then(function (data) {
                    if (data.action === 'removed') {
                        btn.classList.remove('active', 'btn-primary', 'text-white');
                    } else {
                        // Remove active from siblings
                        const parent = btn.closest('.card-body, .d-flex');
                        if (parent) {
                            parent.querySelectorAll('.react-btn').forEach(function (b) {
                                b.classList.remove('active', 'btn-primary', 'text-white');
                            });
                        }
                        btn.classList.add('active', 'btn-primary', 'text-white');
                    }

                    // Update reaction summary if present
                    const card = btn.closest('.post-card, .card');
                    if (card && data.counts) {
                        const summary = card.querySelector('.reaction-summary');
                        if (summary) {
                            var html = '';
                            var types = { '❤️': "J'adore", '😂': 'Haha', '😮': 'Wow', '😢': 'Triste', '✈️': 'Voyage' };
                            for (var emoji in data.counts) {
                                html += '<span class="me-1" title="' + (types[emoji] || emoji) + '">' + emoji + ' ' + data.counts[emoji] + '</span>';
                            }
                            if (!html) html = '<small class="text-muted">Aucune réaction</small>';
                            summary.innerHTML = html;
                        }
                    }
                })
                .catch(function (err) { console.error('Reaction error:', err); });
        });
    });

    // ===== TOGGLE COMMENTS SECTION =====
    document.querySelectorAll('.toggle-comments').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const targetId = this.dataset.target;
            const section = document.getElementById(targetId);
            if (section) {
                const isVisible = section.style.display !== 'none';
                section.style.display = isVisible ? 'none' : 'block';
                if (!isVisible) {
                    // Focus the comment input
                    const input = section.querySelector('input[type="text"]');
                    if (input) input.focus();
                }
            }
        });
    });

    // ===== AI SUGGESTION =====
    const aiSuggestBtn = document.getElementById('aiSuggestBtn');
    const aiPrompt = document.getElementById('aiPrompt');
    const aiResult = document.getElementById('aiResult');

    if (aiSuggestBtn) {
        aiSuggestBtn.addEventListener('click', function () {
            const prompt = aiPrompt ? aiPrompt.value.trim() : '';
            if (!prompt) {
                if (aiResult) aiResult.innerHTML = '<div class="alert alert-warning py-1 small">Entrez un thème de voyage</div>';
                return;
            }

            if (aiResult) aiResult.innerHTML = '<div class="text-center"><i class="fas fa-spinner fa-spin"></i> Réflexion...</div>';

            const formData = new FormData();
            formData.append('prompt', prompt);
            formData.append('type', 'destination');

            fetch('/ai/suggest', {
                method: 'POST',
                body: formData,
            })
                .then(function (res) { return res.json(); })
                .then(function (data) {
                    if (aiResult) {
                        // Convert markdown bold to HTML
                        var text = data.suggestion || 'Aucune suggestion disponible.';
                        text = text.replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>');
                        text = text.replace(/\n/g, '<br>');
                        aiResult.innerHTML = '<div class="alert alert-info py-2 small">' + text + '</div>';
                    }
                })
                .catch(function () {
                    if (aiResult) aiResult.innerHTML = '<div class="alert alert-danger py-1 small">Erreur de connexion</div>';
                });
        });

        if (aiPrompt) {
            aiPrompt.addEventListener('keypress', function (e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    aiSuggestBtn.click();
                }
            });
        }
    }

    // AI Suggest for post description
    document.querySelectorAll('.ai-suggest-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const type = this.dataset.type || 'description';
            const form = this.closest('form');
            const textarea = form ? form.querySelector('textarea') : null;

            if (!textarea) return;

            const prompt = textarea.value.trim() || 'voyage aventure';

            this.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>...';
            this.disabled = true;

            var self = this;
            var formData = new FormData();
            formData.append('prompt', prompt);
            formData.append('type', type);

            fetch('/ai/suggest', {
                method: 'POST',
                body: formData,
            })
                .then(function (res) { return res.json(); })
                .then(function (data) {
                    if (data.suggestion && textarea) {
                        textarea.value = data.suggestion;
                    }
                    self.innerHTML = '<i class="fas fa-magic me-1"></i>Suggestion IA';
                    self.disabled = false;
                })
                .catch(function () {
                    self.innerHTML = '<i class="fas fa-magic me-1"></i>Suggestion IA';
                    self.disabled = false;
                });
        });
    });

    // ===== AUTO-DISMISS FLASH MESSAGES =====
    document.querySelectorAll('.alert-dismissible').forEach(function (alert) {
        setTimeout(function () {
            var bsAlert = bootstrap.Alert.getOrCreateInstance(alert);
            bsAlert.close();
        }, 5000);
    });

    // ===== ENABLE TOOLTIPS =====
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.forEach(function (el) {
        new bootstrap.Tooltip(el);
    });
});
