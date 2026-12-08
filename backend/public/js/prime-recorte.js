/* Recorte com arrastar e zoom para qualquer <input type="file" data-recorte="proporção:largura">. */
(() => {
  const css = `.rc{position:fixed;inset:0;z-index:9999;background:#000c;display:flex;align-items:center;justify-content:center;padding:16px}
.rc>div{background:#fff;color:#1c1530;border-radius:18px;padding:16px;width:min(440px,100%)}
.rc b{display:block;margin-bottom:4px}.rc p{margin:0 0 12px;font-size:13px;color:#6b647c}
.rc canvas{width:100%;display:block;border-radius:12px;touch-action:none;cursor:grab;background:#eee}
.rc input{width:100%;margin:14px 0;accent-color:#7022e8}
.rc footer{display:flex;gap:10px}.rc button{flex:1;border:0;border-radius:12px;padding:12px;font:inherit;font-weight:600;cursor:pointer;background:#eee9f7;color:#1c1530}
.rc button[data-ok]{background:#7022e8;color:#fff}`;

  function carregar(arquivo) {
    return new Promise((ok, falha) => {
      const url = URL.createObjectURL(arquivo);
      const img = new Image();
      img.onload = () => { URL.revokeObjectURL(url); ok(img); };
      img.onerror = () => { URL.revokeObjectURL(url); falha(new Error('imagem inválida')); };
      img.src = url;
    });
  }

  function recortar(img, proporcao, largura) {
    return new Promise((resolver) => {
      if (!document.getElementById('rc-css')) {
        const s = document.createElement('style'); s.id = 'rc-css'; s.textContent = css; document.head.appendChild(s);
      }
      const W = largura;
      const H = Math.round(largura / proporcao);
      const tela = document.createElement('div');
      tela.className = 'rc';
      tela.innerHTML = `<div role="dialog" aria-modal="true" aria-label="Ajustar imagem"><b>Ajustar imagem</b><p>Arraste para posicionar. Use a barra ou dois dedos para o zoom.</p>
<canvas width="${W}" height="${H}"></canvas><input type="range" min="1" max="4" step="0.01" value="1" aria-label="Zoom">
<footer><button type="button" data-nao>Cancelar</button><button type="button" data-ok>Usar foto</button></footer></div>`;
      document.body.appendChild(tela);

      const quadro = tela.querySelector('canvas');
      const ctx = quadro.getContext('2d');
      const barra = tela.querySelector('input');
      const base = Math.max(W / img.width, H / img.height);
      let zoom = 1; let x = 0; let y = 0;

      const desenhar = () => {
        const w = img.width * base * zoom;
        const h = img.height * base * zoom;
        const mx = (w - W) / 2; const my = (h - H) / 2;
        x = Math.min(mx, Math.max(-mx, x));
        y = Math.min(my, Math.max(-my, y));
        ctx.fillStyle = '#fff';
        ctx.fillRect(0, 0, W, H);
        ctx.drawImage(img, x - mx, y - my, w, h);
      };
      const darZoom = (v) => { zoom = Math.min(4, Math.max(1, v)); barra.value = zoom; desenhar(); };

      const dedos = new Map();
      const distancia = () => { const [a, b] = [...dedos.values()]; return Math.hypot(a.x - b.x, a.y - b.y); };
      quadro.onpointerdown = (e) => { quadro.setPointerCapture(e.pointerId); dedos.set(e.pointerId, { x: e.clientX, y: e.clientY }); };
      quadro.onpointermove = (e) => {
        const antes = dedos.get(e.pointerId);
        if (!antes) return;
        const separacao = dedos.size === 2 ? distancia() : 0;
        dedos.set(e.pointerId, { x: e.clientX, y: e.clientY });
        if (separacao) { darZoom(zoom * (distancia() / separacao)); return; }
        const escala = W / quadro.clientWidth;
        x += (e.clientX - antes.x) * escala;
        y += (e.clientY - antes.y) * escala;
        desenhar();
      };
      quadro.onpointerup = quadro.onpointercancel = (e) => dedos.delete(e.pointerId);
      quadro.onwheel = (e) => { e.preventDefault(); darZoom(zoom * (e.deltaY < 0 ? 1.08 : 0.92)); };
      barra.oninput = () => darZoom(Number(barra.value));

      const fechar = (r) => { tela.remove(); resolver(r); };
      tela.querySelector('[data-nao]').onclick = () => fechar(null);
      tela.querySelector('[data-ok]').onclick = () => quadro.toBlob(fechar, 'image/jpeg', 0.88);
      desenhar();
    });
  }

  const prontos = new WeakSet();
  // Captura antes dos outros ouvintes e só libera o change com o arquivo já recortado.
  window.addEventListener('change', async (e) => {
    const campo = e.target;
    if (!campo.matches?.('input[type=file][data-recorte]') || prontos.delete(campo) || !campo.files[0]) return;
    e.stopImmediatePropagation();
    const [proporcao, largura] = campo.dataset.recorte.split(':').map(Number);
    const img = await carregar(campo.files[0]).catch(() => null);
    const blob = img ? await recortar(img, proporcao, largura) : null;
    if (!blob) { campo.value = ''; return; }
    const lista = new DataTransfer();
    lista.items.add(new File([blob], 'foto.jpg', { type: 'image/jpeg' }));
    campo.files = lista.files;
    prontos.add(campo);
    campo.dispatchEvent(new Event('change', { bubbles: true }));
  }, true);
})();
