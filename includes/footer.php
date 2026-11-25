<?php
/**
 * Footer Component
 * Sistem Informasi Terpadu Pengelolaan Food Court UTM
 */
?>
        </main>
        
        <footer class="px-6 py-4 bg-white border-t border-slate-200 text-xs text-slate-500 flex flex-col sm:flex-row justify-between items-center gap-2">
            <div>
                &copy; <?= APP_YEAR ?> <strong><?= APP_NAME ?></strong> - Universitas Trunodjoyo Madura.
            </div>
            <div class="text-slate-400">
                Capstone Project &bull; Dosen Pengampu: Dr. Yeni Kustiyahningsih, S.Kom., M.Kom.
            </div>
        </footer>
    </div>
</div>

<!-- Lenis Smooth Scroll JS -->
<script src="https://cdn.jsdelivr.net/npm/lenis@1.1.18/dist/lenis.min.js"></script>
<!-- Core JS -->
<script>
    // Inisialisasi Lenis Smooth Scroll
    let appLenis = null;
    (function initLenisScroll() {
        const prefersReducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (typeof Lenis !== 'undefined' && !prefersReducedMotion) {
            appLenis = new Lenis({
                duration: 1.05,
                easing: (t) => Math.min(1, 1.001 - Math.pow(2, -10 * t)),
                smoothWheel: true,
                touchMultiplier: 1.5
            });

            function raf(time) {
                appLenis.raf(time);
                requestAnimationFrame(raf);
            }
            requestAnimationFrame(raf);
        }

        // Lindungi scroll horizontal tabel & konten modal agar tidak bentrok dengan Lenis
        document.querySelectorAll('.overflow-x-auto, .overflow-y-auto, [id*="Modal"], [id*="modal"]').forEach((el) => {
            el.setAttribute('data-lenis-prevent', '');
        });
    })();

    // Responsive Sidebar Toggle + Stagger Motion
    const sidebar = document.getElementById('appSidebar');
    const overlay = document.getElementById('sidebarOverlay');
    const toggleBtn = document.getElementById('sidebarToggle');

    function closeMobileSidebar() {
        if (!sidebar || !overlay) return;
        sidebar.classList.remove('show');
        overlay.classList.add('hidden');
        if (appLenis) appLenis.start();
    }

    if (toggleBtn && sidebar && overlay) {
        toggleBtn.addEventListener('click', () => {
            const willOpen = !sidebar.classList.contains('show');
            sidebar.classList.toggle('show');
            overlay.classList.toggle('hidden');

            if (willOpen) {
                if (appLenis) appLenis.stop();
                // Replay animasi item sidebar saat drawer dibuka di HP/Tab
                sidebar.querySelectorAll('.nav-link-custom').forEach((link) => {
                    link.style.animation = 'none';
                    void link.offsetWidth;
                    link.style.animation = '';
                });
            } else if (appLenis) {
                appLenis.start();
            }
        });
    }

    if (overlay) {
        overlay.addEventListener('click', closeMobileSidebar);
    }

    // Modal Helper functions + Activity Pop-In Motion
    function openModal(id) {
        const modal = document.getElementById(id);
        if (modal) {
            modal.classList.remove('hidden');
            modal.setAttribute('data-lenis-prevent', '');
            const panel = modal.firstElementChild;
            if (panel) {
                panel.classList.remove('modal-animate-panel');
                void panel.offsetWidth;
                panel.classList.add('modal-animate-panel');
            }
            document.body.classList.add('overflow-hidden');
            if (appLenis) appLenis.stop();
        }
    }

    function closeModal(id) {
        const modal = document.getElementById(id);
        if (modal) {
            modal.classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
            if (appLenis) appLenis.start();
        }
    }

    // Activity Reveal Observer untuk kartu, banner & bagian halaman
    (function initActivityReveal() {
        const targets = document.querySelectorAll('main .custom-card, main > div.bg-\\[\\#13325b\\], main .motion-reveal');
        if (!targets.length) return;

        targets.forEach((el, idx) => {
            el.classList.add('motion-reveal');
            el.style.transitionDelay = `${Math.min(idx * 45, 270)}ms`;
        });

        if ('IntersectionObserver' in window) {
            const observer = new IntersectionObserver((entries, obs) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        obs.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.06, rootMargin: '0px 0px -20px 0px' });

            targets.forEach((el) => observer.observe(el));
        } else {
            targets.forEach((el) => el.classList.add('is-visible'));
        }
    })();

    function toggleNotifDropdown() {
        const dd = document.getElementById('notifDropdown');
        if (dd) dd.classList.toggle('hidden');
    }

    document.addEventListener('click', function(e) {
        const wrapper = document.getElementById('notifWrapper');
        const dd = document.getElementById('notifDropdown');
        if (wrapper && dd && !wrapper.contains(e.target)) {
            dd.classList.add('hidden');
        }
    });

    // Helper cetak dokumen resmi / struk thermal
    function printSection(elementId) {
        if (window.__isPrinting) return;
        const el = document.getElementById(elementId);
        if (!el) return;

        // Cetak Struk Kasir dalam iframe terisolasi khusus ukuran kertas thermal (58mm / 80mm, bukan A4/HVS)
        if (elementId === 'thermalReceipt') {
            window.__isPrinting = true;
            const sizeSelect = document.getElementById('thermalPaperSize');
            const paperMm = sizeSelect ? sizeSelect.value : '58mm';
            const contentWidth = paperMm === '80mm' ? '74mm' : '54mm';

            const oldFrame = document.getElementById('thermalPrintFrame');
            if (oldFrame) oldFrame.remove();

            const iframe = document.createElement('iframe');
            iframe.id = 'thermalPrintFrame';
            iframe.style.position = 'fixed';
            iframe.style.right = '0';
            iframe.style.bottom = '0';
            iframe.style.width = '0';
            iframe.style.height = '0';
            iframe.style.border = '0';
            document.body.appendChild(iframe);

            const doc = iframe.contentWindow.document;
            doc.open();
            doc.write(`<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Struk Kasir</title>
<style>
  @page {
    size: ${paperMm} auto;
    margin: 1.5mm;
  }
  * {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
  }
  html, body {
    width: ${contentWidth};
    margin: 0 auto;
    background: #ffffff;
    color: #000000;
    font-family: 'Courier New', Courier, monospace;
    font-size: ${paperMm === '80mm' ? '11.5px' : '10px'};
    line-height: 1.35;
  }
  .thermal-receipt {
    width: 100%;
    padding: 2mm 0;
    break-inside: avoid;
    page-break-inside: avoid;
  }
  img {
    display: block;
    margin: 0 auto 4px auto;
    width: ${paperMm === '80mm' ? '48px' : '38px'};
    height: ${paperMm === '80mm' ? '48px' : '38px'};
    object-fit: contain;
  }
  h2 {
    font-size: ${paperMm === '80mm' ? '14px' : '12px'};
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 2px;
  }
  .text-center { text-align: center; }
  .font-bold, .font-extrabold { font-weight: 700; }
  .uppercase { text-transform: uppercase; }
  .hidden { display: none !important; }
  .flex { display: flex; }
  .justify-between { justify-content: space-between; gap: 6px; }
  .border-b { border-bottom: 1px dashed #000000; }
  .border-t { border-top: 1px dashed #000000; }
  .pb-3 { padding-bottom: 6px; }
  .pt-1 { padding-top: 3px; }
  .pt-4 { padding-top: 8px; }
  .py-2 { padding-top: 5px; padding-bottom: 5px; }
  .mb-2 { margin-bottom: 5px; }
  .mb-3 { margin-bottom: 6px; }
  .mt-3 { margin-top: 6px; }
  .space-y-1 > * + * { margin-top: 2px; }
  #strukAntrian {
    font-size: ${paperMm === '80mm' ? '26px' : '22px'};
    font-weight: 800;
    letter-spacing: 2px;
    line-height: 1.1;
    margin-top: 2px;
  }
  .text-sm { font-size: ${paperMm === '80mm' ? '13px' : '11.5px'}; }
  .text-\\[11px\\] { font-size: ${paperMm === '80mm' ? '11px' : '9.5px'}; }
  .text-\\[10px\\] { font-size: ${paperMm === '80mm' ? '10px' : '9px'}; }
</style>
</head>
<body>
  <div class="thermal-receipt">${el.innerHTML}</div>
</body>
</html>`);
            doc.close();

            const triggerPrint = () => {
                const win = iframe.contentWindow;
                const cleanupFrame = () => {
                    window.__isPrinting = false;
                    if (iframe && iframe.parentNode) iframe.parentNode.removeChild(iframe);
                    win.removeEventListener('afterprint', cleanupFrame);
                };
                win.addEventListener('afterprint', cleanupFrame);
                win.focus();
                win.print();
                setTimeout(() => { window.__isPrinting = false; }, 1500);
            };

            const imgs = doc.querySelectorAll('img');
            if (imgs.length > 0 && !imgs[0].complete) {
                imgs[0].onload = triggerPrint;
                imgs[0].onerror = triggerPrint;
            } else {
                setTimeout(triggerPrint, 120);
            }
            return;
        }

        window.__isPrinting = true;

        let mount = document.getElementById('printMount');
        if (mount) mount.remove();

        mount = document.createElement('div');
        mount.id = 'printMount';
        mount.innerHTML = el.innerHTML;
        document.body.appendChild(mount);
        document.body.classList.add('print-section-only');

        const cleanup = () => {
            window.__isPrinting = false;
            document.body.classList.remove('print-section-only');
            if (mount && mount.parentNode) mount.parentNode.removeChild(mount);
            window.removeEventListener('afterprint', cleanup);
        };
        window.addEventListener('afterprint', cleanup);
        window.print();
    }
</script>
</body>
</html>
