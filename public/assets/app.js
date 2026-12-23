'use strict';

const menu = document.querySelector('.menu');
if (menu) {
    const nav = document.getElementById(menu.getAttribute('aria-controls'));
    const toggle = open => {
        menu.setAttribute('aria-expanded', String(open));
        nav.classList.toggle('open', open);
    };
    menu.addEventListener('click', () => toggle(!nav.classList.contains('open')));
    nav.addEventListener('click', () => toggle(false));
    document.addEventListener('keydown', e => {
        if (e.key === 'Escape') toggle(false);
    });
}

const slides = document.querySelectorAll('.slides img');
let current = 0;
document.querySelectorAll('[data-move]').forEach(button => {
    button.addEventListener('click', () => {
        slides[current].classList.remove('active');
        current = (current + Number(button.dataset.move) + slides.length) % slides.length;
        slides[current].classList.add('active');
        document.getElementById('slide-count').textContent = String(current + 1).padStart(2, '0');
    });
});

const gps = document.querySelector('#gps');
gps?.addEventListener('click', () => {
    const msg = document.querySelector('#gps-msg');
    if (!window.isSecureContext || !navigator.geolocation) {
        msg.textContent = 'GPS non disponibile. Apri il sito in HTTPS o scrivi le coordinate.';
        return;
    }
    gps.disabled = true;
    msg.textContent = 'Ricerca posizione…';
    navigator.geolocation.getCurrentPosition(({coords}) => {
        document.querySelector('[name=latitude]').value = coords.latitude.toFixed(7);
        document.querySelector('[name=longitude]').value = coords.longitude.toFixed(7);
        msg.textContent = 'Posizione acquisita · precisione circa ' + Math.round(coords.accuracy) + ' m';
        gps.disabled = false;
    }, () => {
        msg.textContent = 'Posizione non disponibile. Verifica i permessi o inserisci le coordinate.';
        gps.disabled = false;
    }, {enableHighAccuracy: true, timeout: 15000});
});

const items = document.querySelector('#items');
if (items) {
    const template = items.lastElementChild.cloneNode(true);
    let next = items.children.length;
    document.querySelector('#add-item').addEventListener('click', () => {
        const row = template.cloneNode(true);
        const [check, input] = row.querySelectorAll('input');
        check.name = 'done[' + next + ']';
        input.name = 'items[' + next + ']';
        next++;
        items.appendChild(row);
        input.focus();
    });
    items.addEventListener('click', e => e.target.closest('.remove')?.closest('.item').remove());
}

// Riduce le immagini grandi prima dell'invio. Il server valida comunque il file.
async function optimize(file) {
    if (file.size < 1200000 || !/^image\/(jpeg|png|webp)$/.test(file.type)) return file;
    const image = await createImageBitmap(file);
    const scale = Math.min(1, 2400 / Math.max(image.width, image.height));
    const canvas = document.createElement('canvas');
    canvas.width = Math.round(image.width * scale);
    canvas.height = Math.round(image.height * scale);
    canvas.getContext('2d').drawImage(image, 0, 0, canvas.width, canvas.height);
    image.close();
    const blob = await new Promise(resolve => canvas.toBlob(resolve, 'image/jpeg', 0.88));
    return blob && blob.size < file.size ? new File([blob], 'foto.jpg', {type:blob.type}) : file;
}

const editor = document.querySelector('.editor');
if (editor) {
    let pending = 0;
    const submit = editor.querySelector('.savebar button');
    for (const field of editor.querySelectorAll('input[type=file]')) {
        field.addEventListener('change', async () => {
            const files = field.files;
            if (files.length > 5) {
                field.value = '';
                alert('Scegli al massimo cinque immagini alla volta.');
                return;
            }
            pending++;
            submit.disabled = true;
            try {
                const transfer = new DataTransfer();
                for (const file of files) transfer.items.add(await optimize(file));
                if (field.files === files) field.files = transfer.files;
            } catch {
                // Il caricamento originale resta disponibile anche senza Canvas o DataTransfer.
            } finally {
                pending--;
                submit.disabled = pending > 0;
            }
        });
    }
}
