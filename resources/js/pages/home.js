import { initializeDealMap } from '../deal-map.js';

const $ = (selector, root = document) => root.querySelector(selector);
const $$ = (selector, root = document) => [...root.querySelectorAll(selector)];
const reduceMotion = matchMedia('(prefers-reduced-motion: reduce)').matches;

function count(root) {
    $$('.cnt', root).forEach((element) => {
        const target = Number(element.dataset.to);
        if (reduceMotion) {
            element.textContent = target.toLocaleString('id-ID');
            return;
        }

        const startedAt = performance.now();
        const animate = (now) => {
            const progress = Math.min((now - startedAt) / 1600, 1);
            element.textContent = Math.round(target * (1 - (1 - progress) ** 3)).toLocaleString('id-ID');
            if (progress < 1) requestAnimationFrame(animate);
        };
        requestAnimationFrame(animate);
    });
}

const timers = $$('.timer');
setInterval(() => timers.forEach((element) => {
    let seconds;
    if (element.dataset.end) {
        seconds = Math.max(0, Math.round(Number(element.dataset.end) - Date.now() / 1000));
    } else {
        seconds = Number(element.dataset.s);
        if (seconds > 0) element.dataset.s = --seconds;
    }

    const pad = (value) => String(value).padStart(2, '0');
    element.textContent = `⏱ ${pad(seconds / 3600 | 0)}:${pad(seconds % 3600 / 60 | 0)}:${pad(seconds % 60)}`;
}), 1000);

if (reduceMotion) {
    count(document);
    $$('.bn').forEach((element) => element.classList.add('on'));
} else {
    const observer = new IntersectionObserver((entries) => entries.forEach((entry) => {
        if (!entry.isIntersecting) return;
        entry.target.classList.add('in');
        if (entry.target.matches('.hA,.imp')) count(entry.target);
        observer.unobserve(entry.target);
    }), { threshold: 0.35 });

    $$('.story,.steps div,.map,.hA,.imp').forEach((element) => observer.observe(element));
}

const bagStory = $('#bagstory');
const stage = $('.bs-stage');
const bag = $('#bag');
const items = $$('.it');
const bubbles = $$('.bn');
const firstTitle = $('#t0');
const secondTitle = $('#t1');
const hint = $('#hint');
const clamp = (value, min, max) => Math.min(1, Math.max(0, (value - min) / (max - min)));
const ease = (value) => 1 - (1 - value) ** 3;
const mix = (start, end, amount) => Math.round(start + (end - start) * amount);
const tilt = [-10, -4, 5, 9];
const thresholds = [0.35, 0.5, 0.65, 0.8];

function updateStory() {
    const rect = bagStory.getBoundingClientRect();
    const progress = clamp(-rect.top, 0, rect.height - innerHeight);
    const colorProgress = ease(clamp(progress, 0.1, 0.3));
    stage.style.background = `rgb(${mix(24, 244, colorProgress)},${mix(39, 248, colorProgress)},${mix(30, 242, colorProgress)})`;
    stage.classList.toggle('is-light', colorProgress > 0.5);
    firstTitle.style.opacity = 1 - clamp(progress, 0.08, 0.18);
    secondTitle.style.opacity = clamp(progress, 0.16, 0.28);
    hint.style.opacity = 0.75 * (1 - clamp(progress, 0, 0.06));

    const arrival = ease(clamp(progress, 0, 0.3));
    bag.style.transform = `translateY(${(1 - arrival) * 38}vh) scale(${0.8 + 0.25 * arrival}) rotate(${Math.sin(progress * Math.PI * 6) * 2.5 * colorProgress}deg)`;
    bag.style.filter = `grayscale(${1 - colorProgress}) brightness(${0.7 + 0.3 * colorProgress})`;
    items.forEach((element, index) => {
        const amount = ease(clamp(progress, 0.15 + index * 0.07, 0.32 + index * 0.07));
        element.style.transform = `translateY(${(1 - amount) * 90}px) rotate(${tilt[index] * amount}deg)`;
    });

    let active = -1;
    bubbles.forEach((element, index) => {
        const visible = progress >= thresholds[index];
        element.classList.toggle('on', visible);
        if (visible) active = index;
    });
    bubbles.forEach((element, index) => element.classList.toggle('act', index === active));
}

let frame = 0;
const scheduleScrollUpdate = () => {
    if (frame) return;
    // Batasi pembacaan layout ke satu kali per frame saat pengguna menggulir.
    frame = requestAnimationFrame(() => {
        frame = 0;
        const page = document.documentElement;
        const scrollableHeight = Math.max(1, page.scrollHeight - innerHeight);
        $('#bar').style.width = `${(scrollY / scrollableHeight) * 100}%`;
        $('#nav').classList.toggle('sc', scrollY > 40);
        if (!reduceMotion) updateStory();
    });
};

addEventListener('scroll', scheduleScrollUpdate, { passive: true });
addEventListener('resize', scheduleScrollUpdate);
if (!reduceMotion) updateStory();

initializeDealMap($('#home-map'), JSON.parse($('#home-map-deals')?.textContent || '[]'));
