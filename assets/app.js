/**
 * Client-Side Enhancements (assets/app.js)
 * Note: All security, validation, and authorization checks are enforced on the PHP server.
 */

(function () {
    'use strict';

    // 1. Mobile Navigation Toggle
    var navToggle = document.querySelector('[data-nav-toggle]');
    var primaryNav = document.getElementById('primary-nav');

    if (navToggle && primaryNav) {
        navToggle.addEventListener('click', function () {
            var isOpen = primaryNav.classList.toggle('is-open');
            navToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });
    }

    // 2. Dismissible Flash Notifications
    var dismissButtons = document.querySelectorAll('[data-dismiss-alert]');
    dismissButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            var alertBox = btn.closest('.alert');
            if (alertBox) {
                alertBox.remove();
            }
        });
    });

    // 3. Delete Post Confirmation
    var deleteForms = document.querySelectorAll('[data-confirm-delete]');
    deleteForms.forEach(function (form) {
        form.addEventListener('submit', function (event) {
            var message = form.getAttribute('data-confirm-delete') || 'Are you sure you want to delete this post?';
            if (!window.confirm(message)) {
                event.preventDefault();
            }
        });
    });

    // 4. Live Character Counters on Post Form
    var countedFields = document.querySelectorAll('[data-char-count]');
    countedFields.forEach(function (field) {
        var targetId = field.getAttribute('data-char-count');
        var counter = targetId ? document.getElementById(targetId) : null;
        if (!counter) {
            return;
        }

        var maxLen = field.getAttribute('maxlength');
        var updateCounter = function () {
            var len = field.value.length;
            counter.textContent = maxLen ? len + ' / ' + maxLen : len + ' chars';
        };

        field.addEventListener('input', updateCounter);
        updateCounter();
    });
})();
