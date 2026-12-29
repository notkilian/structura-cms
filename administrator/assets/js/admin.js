/**
 * Structura CMS – JavaScript für den Administrationsbereich
 *
 * Reines Vanilla-JavaScript ohne Abhängigkeiten:
 * - Mobile-Navigation (Seitenleiste ein-/ausklappen)
 * - Schließen von Flash-Hinweisen
 * - Automatische Slug-Vorschau beim Erstellen eines Beitrags oder einer Kategorie
 */
(function () {
    'use strict';

    var body = document.body;
    var toggle = document.getElementById('sidebar-toggle');
    var sidebar = document.getElementById('admin-sidebar');
    var overlay = document.getElementById('sidebar-overlay');
    var labelOpen = toggle ? (toggle.getAttribute('data-label-open') || 'Navigation öffnen') : '';
    var labelClose = toggle ? (toggle.getAttribute('data-label-close') || 'Navigation schließen') : '';

    function setSidebar(open) {
        if (!toggle || !overlay) {
            return;
        }
        body.classList.toggle('sidebar-open', open);
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        toggle.setAttribute('aria-label', open ? labelClose : labelOpen);
        overlay.hidden = !open;
    }

    if (toggle && sidebar && overlay) {
        toggle.addEventListener('click', function () {
            setSidebar(!body.classList.contains('sidebar-open'));
        });

        overlay.addEventListener('click', function () {
            setSidebar(false);
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && body.classList.contains('sidebar-open')) {
                setSidebar(false);
                toggle.focus();
            }
        });

        sidebar.addEventListener('click', function (event) {
            var link = event.target.closest ? event.target.closest('a.nav-item') : null;
            if (link && window.matchMedia('(max-width: 1180px)').matches) {
                setSidebar(false);
            }
        });
    }

    // Sprachmenü schließen (Klick außerhalb oder Escape)
    var langSwitches = document.querySelectorAll('.lang-switch');
    if (langSwitches.length > 0) {
        document.addEventListener('click', function (event) {
            Array.prototype.forEach.call(langSwitches, function (details) {
                if (details.open && !details.contains(event.target)) {
                    details.open = false;
                }
            });
        });

        document.addEventListener('keydown', function (event) {
            if (event.key !== 'Escape') {
                return;
            }
            Array.prototype.forEach.call(langSwitches, function (details) {
                if (details.open) {
                    details.open = false;
                    var summary = details.querySelector('summary');
                    if (summary) {
                        summary.focus();
                    }
                }
            });
        });
    }

    // Flash-Hinweise schließen
    var dismissButtons = document.querySelectorAll('[data-dismiss-alert]');
    Array.prototype.forEach.call(dismissButtons, function (button) {
        button.addEventListener('click', function () {
            var alertBox = button.closest('.alert');
            if (alertBox) {
                alertBox.remove();
            }
        });
    });

    // Slug automatisch aus dem Titel bzw. Namen vorschlagen (nur beim Erstellen)
    var slugForms = document.querySelectorAll('form[data-slug-autofill]');
    Array.prototype.forEach.call(slugForms, function (form) {
        var titleInput = form.querySelector('[data-slug-source]') || form.querySelector('#post-title');
        var slugInput = form.querySelector('[data-slug-target]') || form.querySelector('#post-slug');
        var maxLength = parseInt(form.getAttribute('data-slug-max') || '200', 10);
        if (!(maxLength > 0)) {
            maxLength = 200;
        }

        if (titleInput && slugInput) {
            var slugEdited = slugInput.value.trim() !== '';
            var replacements = {
                'ä': 'ae', 'ö': 'oe', 'ü': 'ue', 'ß': 'ss',
                'æ': 'ae', 'œ': 'oe', 'ø': 'o', 'å': 'a', 'ł': 'l'
            };

            var makeSlug = function (value) {
                var text = value.toLowerCase().replace(/[äöüßæœøå]/g, function (character) {
                    return replacements[character] || character;
                });
                try {
                    text = text.normalize('NFD').replace(/[\u0300-\u036f]/g, '');
                } catch (error) {
                    // Ältere Browser ohne String.normalize nutzen nur die Ersetzungstabelle.
                }
                return text
                    .replace(/[^a-z0-9]+/g, '-')
                    .replace(/^-+|-+$/g, '')
                    .slice(0, maxLength)
                    .replace(/-+$/g, '');
            };

            slugInput.addEventListener('input', function () {
                slugEdited = slugInput.value.trim() !== '';
            });

            titleInput.addEventListener('input', function () {
                if (!slugEdited) {
                    slugInput.value = makeSlug(titleInput.value);
                }
            });
        }
    });

    // Logo-Vorschau in den Einstellungen aktualisieren
    var logoSelects = document.querySelectorAll('[data-logo-select]');
    Array.prototype.forEach.call(logoSelects, function (select) {
        var scope = select.form || document;
        var preview = scope.querySelector('[data-logo-preview]');
        var image = scope.querySelector('[data-logo-preview-image]');
        if (!preview || !image) {
            return;
        }

        select.addEventListener('change', function () {
            var option = select.options[select.selectedIndex];
            var url = option ? (option.getAttribute('data-logo-url') || '') : '';
            if (url) {
                image.src = url;
                preview.hidden = false;
            } else {
                image.removeAttribute('src');
                preview.hidden = true;
            }
        });
    });
})();
