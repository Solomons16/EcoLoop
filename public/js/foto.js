/**
 * EcoLoop - foto.js
 * Foto de evidencia SIN vista previa: solo se muestra el nombre del archivo.
 * - "Abrir cámara": en móvil abre el input nativo con capture="environment";
 *   en PC usa getUserMedia (webcam) y captura un JPEG desde un <canvas>.
 * - "Abrir galería": elige imágenes guardadas (celular y PC).
 * - El archivo resultante se comprime en canvas (máx. 1600px, JPEG 0.85)
 *   y se asigna al input principal #foto mediante DataTransfer.
 */
document.addEventListener('DOMContentLoaded', () => {
    const inputFoto = document.getElementById('foto');
    if (!inputFoto) { return; }

    const inputCamara = document.getElementById('foto-camara-input');
    const inputGaleria = document.getElementById('foto-galeria-input');
    const btnCamara = document.getElementById('btn-abrir-camara');
    const btnGaleria = document.getElementById('btn-abrir-galeria');
    const camaraBox = document.getElementById('camara-pc-box');
    const video = document.getElementById('camara-pc-video');
    const btnCapturar = document.getElementById('btn-capturar-pc');
    const btnCerrarCamara = document.getElementById('btn-cerrar-camara');
    const estado = document.getElementById('foto-estado');
    const nombreEl = document.getElementById('foto-nombre');
    const btnQuitar = document.getElementById('foto-quitar');

    let stream = null;
    const esMovil = /Android|iPhone|iPad|iPod|Mobile/i.test(navigator.userAgent)
        || ('ontouchstart' in window && window.innerWidth < 900);

    // Comprime una imagen File en canvas (máx. 1600px, JPEG 0.85) y devuelve un nuevo File
    function comprimirImagen(file, maxAncho = 1600, calidad = 0.85) {
        if (!file.type.startsWith('image/')) { return Promise.resolve(file); }
        return new Promise((resolve) => {
            const reader = new FileReader();
            reader.onload = (e) => {
                const img = new Image();
                img.onload = () => {
                    let w = img.width;
                    let h = img.height;
                    if (w > maxAncho || h > maxAncho) {
                        if (w >= h) {
                            h = Math.round((h * maxAncho) / w);
                            w = maxAncho;
                        } else {
                            w = Math.round((w * maxAncho) / h);
                            h = maxAncho;
                        }
                    }
                    const canvas = document.createElement('canvas');
                    canvas.width = w;
                    canvas.height = h;
                    canvas.getContext('2d').drawImage(img, 0, 0, w, h);
                    canvas.toBlob((blob) => {
                        if (!blob) { resolve(file); return; }
                        const nombre = (file.name || 'foto.jpg').replace(/\.[^.]+$/, '.jpg');
                        resolve(new File([blob], nombre, { type: 'image/jpeg' }));
                    }, 'image/jpeg', calidad);
                };
                img.onerror = () => resolve(file);
                img.src = e.target.result;
            };
            reader.onerror = () => resolve(file);
            reader.readAsDataURL(file);
        });
    }

    // Asigna el archivo al input principal #foto (DataTransfer) y muestra solo su nombre
    async function asignarFoto(file) {
        const optimizado = await comprimirImagen(file);
        try {
            if (window.DataTransfer) {
                const dt = new DataTransfer();
                dt.items.add(optimizado);
                inputFoto.files = dt.files;
            }
        } catch (_) {
            // Navegadores antiguos conservan el original
        }
        if (nombreEl) { nombreEl.textContent = optimizado.name; }
        if (estado) { estado.style.display = 'flex'; }
    }

    function cerrarCamara() {
        if (stream) { stream.getTracks().forEach((t) => t.stop()); stream = null; }
        if (video) { video.srcObject = null; }
        if (camaraBox) { camaraBox.hidden = true; }
    }

    // "Abrir cámara": cámara nativa en móvil; webcam + canvas en PC
    if (btnCamara) {
        btnCamara.addEventListener('click', async () => {
            if (esMovil && inputCamara) { inputCamara.click(); return; }
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                if (inputCamara) { inputCamara.click(); }
                return;
            }
            try {
                stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
                if (video) { video.srcObject = stream; }
                if (camaraBox) { camaraBox.hidden = false; }
            } catch (_) {
                if (inputCamara) { inputCamara.click(); } // fallback si la webcam se deniega
            }
        });
    }

    // Capturar foto desde la webcam (PC) como JPEG en canvas
    if (btnCapturar && video) {
        btnCapturar.addEventListener('click', () => {
            const vw = video.videoWidth || 1600;
            const vh = video.videoHeight || 1200;
            const scale = Math.min(1, 1600 / Math.max(vw, vh));
            const canvas = document.createElement('canvas');
            canvas.width = Math.round(vw * scale);
            canvas.height = Math.round(vh * scale);
            canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);
            canvas.toBlob((blob) => {
                if (!blob) { return; }
                asignarFoto(new File([blob], 'camara-' + Date.now() + '.jpg', { type: 'image/jpeg' }));
                cerrarCamara();
            }, 'image/jpeg', 0.85);
        });
    }

    if (btnCerrarCamara) { btnCerrarCamara.addEventListener('click', cerrarCamara); }

    // Cámara nativa (móvil) y galería (móvil/PC): comprimir y asignar al input principal
    if (inputCamara) {
        inputCamara.addEventListener('change', () => {
            const f = inputCamara.files && inputCamara.files[0];
            if (f) { asignarFoto(f); }
        });
    }
    // "Abrir galería" (botón propio, igual que "Abrir cámara")
    if (btnGaleria && inputGaleria) {
        btnGaleria.addEventListener('click', () => { inputGaleria.click(); });
    }

    if (inputGaleria) {
        inputGaleria.addEventListener('change', () => {
            const f = inputGaleria.files && inputGaleria.files[0];
            if (f) { asignarFoto(f); }
        });
    }

    if (btnQuitar) {
        btnQuitar.addEventListener('click', () => {
            inputFoto.value = '';
            if (inputCamara) { inputCamara.value = ''; }
            if (inputGaleria) { inputGaleria.value = ''; }
            if (nombreEl) { nombreEl.textContent = ''; }
            if (estado) { estado.style.display = 'none'; }
            cerrarCamara();
        });
    }
});
