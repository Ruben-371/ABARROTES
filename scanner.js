/**
 * scanner.js — Lector de códigos de barras con cámara
 * Usa la librería ZXing-js (cargada desde CDN en el HTML)
 * 
 * Uso:
 *   BarcodeScanner.open(callback)  → abre modal con cámara
 *   BarcodeScanner.close()         → cierra el modal
 */

const BarcodeScanner = (() => {
  let codeReader = null;
  let active = false;
  let onResult = null;
  let selectedDeviceId = null;
  let devices = [];

  // ── Crear DOM del modal al cargar ──────────────────────────
  function buildModal() {
    if (document.getElementById('scanner-modal')) return;

    const html = `
    <div id="scanner-modal" style="
      display:none; position:fixed; inset:0; z-index:9999;
      background:rgba(0,0,0,.85);
      align-items:center; justify-content:center; flex-direction:column;
    ">
      <!-- Caja del escáner -->
      <div style="
        background:#1a2035; border-radius:16px; padding:22px;
        width:min(96vw,420px); position:relative;
      ">
        <!-- Header -->
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px">
          <div>
            <div style="color:#fff;font-size:16px;font-weight:700">Escanear código</div>
            <div style="color:rgba(255,255,255,.45);font-size:12px;margin-top:2px">
              Apunta la cámara al código de barras
            </div>
          </div>
          <button id="scanner-close" style="
            background:rgba(255,255,255,.12); border:none; border-radius:50%;
            width:32px;height:32px;color:#fff;font-size:16px;cursor:pointer;
            display:flex;align-items:center;justify-content:center;
          ">✕</button>
        </div>

        <!-- Selector de cámara -->
        <select id="scanner-cam-select" style="
          width:100%;padding:7px 10px;border-radius:8px;border:1px solid rgba(255,255,255,.15);
          background:rgba(255,255,255,.08);color:#fff;font-size:13px;margin-bottom:12px;
          display:none;
        "></select>

        <!-- Visor de cámara -->
        <div style="position:relative; border-radius:12px; overflow:hidden; background:#000; aspect-ratio:4/3;">
          <video id="scanner-video" style="width:100%;height:100%;object-fit:cover;" playsinline></video>

          <!-- Mira de escaneo -->
          <div style="
            position:absolute; inset:0; display:flex; align-items:center; justify-content:center;
            pointer-events:none;
          ">
            <div style="
              width:65%; aspect-ratio:3/1;
              border:2px solid rgba(99,255,99,.7);
              border-radius:8px;
              box-shadow:0 0 0 2000px rgba(0,0,0,.35);
              position:relative;
            ">
              <!-- Esquinas animadas -->
              <div id="scanner-line" style="
                position:absolute; left:4px; right:4px; top:50%; height:2px;
                background:linear-gradient(90deg,transparent,#4ade80,transparent);
                animation: scanline 1.6s ease-in-out infinite;
                transform:translateY(-50%);
              "></div>
            </div>
          </div>

          <!-- Estado -->
          <div id="scanner-status" style="
            position:absolute; bottom:12px; left:0; right:0; text-align:center;
          ">
            <span style="
              background:rgba(0,0,0,.6); color:#fff; font-size:12px;
              padding:4px 12px; border-radius:99px;
            ">Iniciando cámara…</span>
          </div>
        </div>

        <!-- Input manual como fallback -->
        <div style="margin-top:14px">
          <div style="color:rgba(255,255,255,.5);font-size:11px;text-align:center;margin-bottom:8px">
            ── o ingresa el código manualmente ──
          </div>
          <div style="display:flex;gap:8px">
            <input id="scanner-manual" type="text" placeholder="Código de barras…" style="
              flex:1;padding:8px 12px;border-radius:8px;
              border:1.5px solid rgba(255,255,255,.15);
              background:rgba(255,255,255,.08);color:#fff;font-size:13px;
            " onkeydown="if(event.key==='Enter'){BarcodeScanner._manualSubmit();event.preventDefault();}">
            <button onclick="BarcodeScanner._manualSubmit()" style="
              padding:8px 14px;border-radius:8px;border:none;
              background:#4f46e5;color:#fff;font-size:13px;font-weight:600;cursor:pointer;
            ">Buscar</button>
          </div>
        </div>
      </div>

      <!-- Resultado flash -->
      <div id="scanner-result-flash" style="
        display:none; margin-top:14px;
        background:#d1fae5; color:#065f46;
        padding:10px 20px; border-radius:10px;
        font-size:14px; font-weight:700;
        animation: flash-in .3s ease;
      "></div>
    </div>

    <style>
      @keyframes scanline {
        0%   { top:15%; }
        50%  { top:85%; }
        100% { top:15%; }
      }
      @keyframes flash-in {
        from { transform:scale(.9); opacity:0; }
        to   { transform:scale(1); opacity:1; }
      }
      #scanner-manual::placeholder { color:rgba(255,255,255,.3); }
      #scanner-cam-select option { background:#1a2035; }
    </style>`;

    document.body.insertAdjacentHTML('beforeend', html);
    document.getElementById('scanner-close').addEventListener('click', () => BarcodeScanner.close());
  }

  // ── Mostrar estado en el visor ──────────────────────────────
  function setStatus(msg, color = '#fff') {
    const el = document.getElementById('scanner-status');
    if (el) el.innerHTML = `<span style="background:rgba(0,0,0,.6);color:${color};font-size:12px;padding:4px 12px;border-radius:99px">${msg}</span>`;
  }

  // ── Flash de resultado ──────────────────────────────────────
  function showFlash(text) {
    const el = document.getElementById('scanner-result-flash');
    if (!el) return;
    el.textContent = '✓ Código leído: ' + text;
    el.style.display = 'block';
    setTimeout(() => { el.style.display = 'none'; }, 2000);
  }

  // ── Iniciar escaneo ──────────────────────────────────────────
  async function startScanning() {
    if (typeof ZXing === 'undefined') {
      setStatus('Librería no cargada', '#f87171');
      return;
    }

    try {
      codeReader = new ZXing.BrowserMultiFormatReader();

      // Pedir permiso manualmente primero para forzar prompt en móviles
      if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
        try {
          const stream = await navigator.mediaDevices.getUserMedia({ video: true, audio: false });
          stream.getTracks().forEach(t => t.stop());
        } catch (e) {
          console.warn("Permiso de cámara abortado o bloqueado en getUserMedia:");
        }
      }

      // Obtener cámaras disponibles usando API nativa
      const allDevices = await navigator.mediaDevices.enumerateDevices();
      devices = allDevices.filter(d => d.kind === 'videoinput');
      if (!devices.length) {
        setStatus('No se encontró cámara', '#f87171');
        return;
      }

      // Buscar si el usuario ya había elegido una cámara preferida antes
      const savedCamId = localStorage.getItem('abarrotes_cam_id');
      
      if (savedCamId && devices.find(d => d.deviceId === savedCamId)) {
        selectedDeviceId = savedCamId;
      } else {
        // En móviles intentamos usar la trasera. 
        // Si no (ej. Mac M4), usamos la 0 que suele ser FaceTime HD para evitar que el iPhone se active por accidente.
        const backCam = devices.find(d => /back|rear|trasera|environment/i.test(d.label));
        selectedDeviceId = backCam ? backCam.deviceId : devices[0].deviceId;
      }

      // Llenar selector si hay más de 1 cámara
      if (devices.length > 1) {
        const sel = document.getElementById('scanner-cam-select');
        sel.style.display = 'block';
        sel.innerHTML = devices.map(d =>
          `<option value="${d.deviceId}" ${d.deviceId===selectedDeviceId?'selected':''}>
            ${d.label || 'Cámara ' + (devices.indexOf(d)+1)}
          </option>`
        ).join('');
        sel.addEventListener('change', () => {
          selectedDeviceId = sel.value;
          localStorage.setItem('abarrotes_cam_id', selectedDeviceId);
          codeReader.reset();
          beginDecode();
        });
      }

      beginDecode();

    } catch (err) {
      console.error(err);
      if (err.name === 'NotAllowedError') {
        setStatus('Permiso de cámara denegado', '#f87171');
      } else {
        setStatus('Error al iniciar: ' + err.message, '#f87171');
      }
    }
  }

  function beginDecode() {
    setStatus('Buscando código…');
    const videoEl = document.getElementById('scanner-video');

    codeReader.decodeFromVideoDevice(selectedDeviceId, videoEl, (result, err) => {
      if (!active) return;
      if (result) {
        const code = result.getText();
        showFlash(code);
        setStatus('¡Leído!', '#4ade80');

        // Vibrar si disponible (móvil)
        if (navigator.vibrate) navigator.vibrate(100);

        // Pequeña pausa antes de cerrar para que el usuario vea el flash
        setTimeout(() => {
          BarcodeScanner.close();
          if (typeof onResult === 'function') onResult(code);
        }, 600);
      }
    });
  }

  // ── API pública ──────────────────────────────────────────────
  return {
    open(callback) {
      buildModal();
      onResult = callback;
      active = true;
      const modal = document.getElementById('scanner-modal');
      modal.style.display = 'flex';
      document.getElementById('scanner-manual').value = '';
      startScanning();
    },

    close() {
      active = false;
      const modal = document.getElementById('scanner-modal');
      if (modal) modal.style.display = 'none';
      if (codeReader) {
        try { codeReader.reset(); } catch(e) {}
        codeReader = null;
      }
    },

    _manualSubmit() {
      const val = document.getElementById('scanner-manual').value.trim();
      if (!val) return;
      BarcodeScanner.close();
      if (typeof onResult === 'function') onResult(val);
    }
  };
})();
