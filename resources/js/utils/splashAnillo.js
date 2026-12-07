import Swal from 'sweetalert2'

const RADIO = 52
const CIRCUNFERENCIA = 2 * Math.PI * RADIO

// Abre el splash con el anillo en 0%
export function abrirSplashAnillo({ titulo, texto, total }) {
  Swal.fire({
    title: titulo,
    html: `
      <style>
        .spl-ring{position:relative;width:130px;height:130px;margin:8px auto 18px}
        .spl-ring svg{transform:rotate(-90deg)}
        .spl-bg{fill:none;stroke:#e2e8f0;stroke-width:10}
        .spl-fg{fill:none;stroke:url(#spl-grad);stroke-width:10;stroke-linecap:round;transition:stroke-dashoffset .4s ease}
        .spl-orbit{position:absolute;inset:0;animation:splSpin 2.4s linear infinite}
        .spl-orbit::before{content:'';position:absolute;top:-6px;left:50%;margin-left:-6px;width:12px;height:12px;border-radius:50%;background:#0e8a4d;box-shadow:0 0 12px rgba(14,138,77,.7)}
        @keyframes splSpin{to{transform:rotate(360deg)}}
        .spl-pct{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;font-size:26px;font-weight:700;color:#0f172a;font-variant-numeric:tabular-nums}
      </style>
      <div class="spl-ring">
        <svg width="130" height="130">
          <defs>
            <linearGradient id="spl-grad" x1="0" y1="0" x2="1" y2="1">
              <stop offset="0" stop-color="#34d399"/>
              <stop offset="1" stop-color="#0e8a4d"/>
            </linearGradient>
          </defs>
          <circle class="spl-bg" cx="65" cy="65" r="${RADIO}"/>
          <circle id="spl-fg" class="spl-fg" cx="65" cy="65" r="${RADIO}"
            stroke-dasharray="${CIRCUNFERENCIA}" stroke-dashoffset="${CIRCUNFERENCIA}"/>
        </svg>
        <div class="spl-orbit"></div>
        <div id="spl-pct" class="spl-pct">0%</div>
      </div>
      <p style="font-size:13px;color:#64748b;margin:0 0 6px">
        <b id="spl-n" style="color:#0e8a4d">0</b> de ${total} ${texto}
      </p>
    `,
    showConfirmButton: false,
    allowOutsideClick: false,
    allowEscapeKey: false,
    width: 360
  })
}

// Avanza el anillo con el valor real: hechos / total
export function actualizarSplashAnillo(hechos, total) {
  const root = Swal.getHtmlContainer()
  console.log('[splash]', { hechos, total, visible: Swal.isVisible(), contenedor: !!Swal.getHtmlContainer() })
  if (!root || !total) return
  
  const fg = root.querySelector('#spl-fg')
  const pct = root.querySelector('#spl-pct')
  const n = root.querySelector('#spl-n')
  const proporcion = Math.min(hechos / total, 1)

  // Atributo en lugar de style: acepta números sin unidad en todos los navegadores
  if (fg) fg.setAttribute('stroke-dashoffset', CIRCUNFERENCIA * (1 - proporcion))
  if (pct) pct.textContent = Math.round(proporcion * 100) + '%'
  if (n) n.textContent = hechos
}

// Mantiene el 100% visible un momento antes de cerrar
export async function cerrarSplashAnillo() {
  await new Promise(resolve => setTimeout(resolve, 1200))
  Swal.close()
}