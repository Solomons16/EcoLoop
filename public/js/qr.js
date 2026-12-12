/**
 * EcoLoop - qr.js
 * Genera los códigos QR por zona (librería local qrcode-generator), permite
 * descargar cada QR como PNG de alta calidad y previsualizar/imprimir UNA
 * etiqueta limpia (QR + EcoLoop + nombre de la zona + mensaje) en 1 sola página.
 */
document.addEventListener('DOMContentLoaded', () => {
    if (typeof qrcode === 'undefined') { return; }

    const slug = (texto) => texto
        .toLowerCase()
        .normalize('NFD').replace(/[̀-ͯ]/g, '')
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '');

    /** Dibuja el QR en un contexto de canvas cuadrado de `size` px con margen (zona quiet) */
    const dibujarQR = (ctx, qr, size, margenModulos = 4, color = '#03130a') => {
        const n = qr.getModuleCount();
        const tile = size / (n + margenModulos * 2);
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, size, size);
        ctx.fillStyle = color;
        for (let fila = 0; fila < n; fila++) {
            for (let col = 0; col < n; col++) {
                if (qr.isDark(fila, col)) {
                    ctx.fillRect(
                        Math.floor((col + margenModulos) * tile),
                        Math.floor((fila + margenModulos) * tile),
                        Math.ceil(tile),
                        Math.ceil(tile)
                    );
                }
            }
        }
    };

    /** Devuelve un canvas cuadrado de alta resolución (px) con el QR dibujado */
    const qrCanvasAlta = (qr, px) => {
        const c = document.createElement('canvas');
        c.width = px;
        c.height = px;
        dibujarQR(c.getContext('2d'), qr, px);
        return c;
    };

    /** Envuelve texto largo en varias líneas dentro de un ancho máximo */
    const envolverTexto = (ctx, texto, maxAncho) => {
        const palabras = texto.split(/\s+/);
        const lineas = [];
        let actual = '';
        for (const p of palabras) {
            const prueba = actual ? actual + ' ' + p : p;
            if (ctx.measureText(prueba).width > maxAncho && actual) {
                lineas.push(actual);
                actual = p;
            } else {
                actual = prueba;
            }
        }
        if (actual) { lineas.push(actual); }
        return lineas;
    };

    document.querySelectorAll('.qr-card').forEach((card) => {
        const url = card.dataset.url || '';
        const nombre = card.dataset.nombre || ('Zona ' + card.dataset.id);
        const dependencia = card.dataset.dependencia || '';

        const qr = qrcode(0, 'M'); // tipo automático, corrección de error media
        qr.addData(url);
        qr.make();

        // Vista en pantalla
        const canvas = card.querySelector('.qr-canvas');
        if (canvas) {
            dibujarQR(canvas.getContext('2d'), qr, canvas.width);
        }

        // --- Descarga PNG de alta calidad con el nombre de la zona integrado ---
        const btnDescargar = card.querySelector('.btn-descargar-qr');
        if (btnDescargar) {
            btnDescargar.addEventListener('click', () => {
                const W = 1400;
                const pad = 110;
                const qrSize = W - pad * 2;
                const labelAlto = 340;
                const c = document.createElement('canvas');
                c.width = W;
                c.height = qrSize + pad * 2 + labelAlto;
                const ctx = c.getContext('2d');
                ctx.fillStyle = '#ffffff';
                ctx.fillRect(0, 0, c.width, c.height);
                ctx.strokeStyle = '#bbf7d0';
                ctx.lineWidth = 8;
                ctx.strokeRect(14, 14, c.width - 28, c.height - 28);
                ctx.drawImage(qrCanvasAlta(qr, qrSize), pad, pad);
                let y = pad + qrSize + 95;
                ctx.textAlign = 'center';
                ctx.fillStyle = '#0a3d24';
                ctx.font = '700 64px Sora, Inter, sans-serif';
                const lineas = envolverTexto(ctx, nombre.toUpperCase(), W - pad * 2);
                lineas.slice(0, 2).forEach((l) => {
                    ctx.fillText(l, W / 2, y);
                    y += 74;
                });
                if (dependencia) {
                    ctx.font = '500 40px Inter, sans-serif';
                    ctx.fillStyle = '#334155';
                    ctx.fillText(dependencia, W / 2, y);
                    y += 52;
                }
                ctx.font = '500 34px Inter, sans-serif';
                ctx.fillStyle = '#64748b';
                ctx.fillText('Escanee para registrar la recolección · EcoLoop', W / 2, y + 10);
                const a = document.createElement('a');
                a.download = 'QR_Zona_' + (slug(nombre) || card.dataset.id) + '.png';
                a.href = c.toDataURL('image/png');
                a.click();
            });
        }

        // --- Un solo clic imprime directo: genera la etiqueta y abre el diálogo (1 página) ---
        const btnImprimir = card.querySelector('.btn-imprimir-qr');
        if (btnImprimir) {
            btnImprimir.addEventListener('click', () => {
                document.querySelectorAll('.qr-print').forEach((n) => n.remove());

                const hoja = document.createElement('div');
                hoja.className = 'qr-print';

                // Recuadro de la etiqueta: QR + EcoLoop + nombre de la zona + mensaje
                const etiqueta = document.createElement('div');
                etiqueta.className = 'qr-etiqueta';

                // Canvas directo: el QR siempre está listo al imprimir (sin esperar carga de img)
                const img = qrCanvasAlta(qr, 1000);
                etiqueta.appendChild(img);

                const marca = document.createElement('div');
                marca.className = 'qr-print-marca';
                marca.innerHTML = '<i class="ph-fill ph-leaf"></i> EcoLoop';
                etiqueta.appendChild(marca);

                const titulo = document.createElement('div');
                titulo.className = 'qr-print-nombre';
                titulo.textContent = nombre;
                etiqueta.appendChild(titulo);

                const sub = document.createElement('div');
                sub.className = 'qr-print-sub';
                sub.textContent = (dependencia ? dependencia + ' · ' : '') + 'Escanee para registrar la recolección';
                etiqueta.appendChild(sub);

                hoja.appendChild(etiqueta);
                document.body.appendChild(hoja);
                window.addEventListener('afterprint', () => hoja.remove(), { once: true });
                window.print();
            });
        }
    });
});
