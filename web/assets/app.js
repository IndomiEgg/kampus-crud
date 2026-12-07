const $ = (s, r = document) => r.querySelector(s);
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const fmt = (n, d = 0) => Number(n).toLocaleString('id-ID', {minimumFractionDigits: d, maximumFractionDigits: d});
const tenang = matchMedia('(prefers-reduced-motion: reduce)').matches;
const csrf = $('meta[name=csrf]').content;
const admin = document.body.dataset.admin === '1';

function toast(msg) {
  const t = $('#toast'); if (!msg) return;
  t.textContent = msg; t.classList.remove('show'); void t.offsetWidth; t.classList.add('show');
  clearTimeout(t._h); t._h = setTimeout(() => t.classList.remove('show'), 4000);
}
toast($('#toast').dataset.msg);

function hitung(el, ke, d = 0) {                       // angka naik perlahan
  const dari = parseFloat(el.dataset.v || 0); el.dataset.v = ke;
  if (tenang || dari === ke) { el.textContent = fmt(ke, d); return; }
  const t0 = performance.now();
  const step = t => { const p = Math.min(1, (t - t0) / 800), e = 1 - Math.pow(1 - p, 3);
    el.textContent = fmt(dari + (ke - dari) * e, d); if (p < 1) requestAnimationFrame(step); };
  requestAnimationFrame(step);
}

function batang(id, rows) {
  const el = $('#' + id); if (!el) return;
  const max = Math.max(1, ...rows.map(r => r[1]));
  el.innerHTML = rows.map(([k, v]) => `<div class="bar"><span>${esc(k)}</span><i style="--w:${(v / max * 100).toFixed(1)}%"></i><b>${fmt(v)}</b></div>`).join('');
}

async function kirim(aksi, data) {
  const fd = new FormData(); fd.append('csrf', csrf);
  Object.entries(data).forEach(([k, v]) => fd.append(k, v));
  const r = await fetch('api.php?a=' + aksi, {method: 'POST', body: fd});
  const j = await r.json().catch(() => ({error: 'Server tidak merespons dengan benar.'}));
  if (!r.ok || j.error) throw new Error(j.error || 'Gagal');
  return j;
}

const tbody = $('#monitor');
if (tbody) {
  let jeda = false, sebelum = {}, statsTerakhir = '';

  function tampilStats(s) {
    const kunci = JSON.stringify(s); if (kunci === statsTerakhir) return; statsTerakhir = kunci;
    document.querySelectorAll('[data-stat]').forEach(el => {
      const k = el.dataset.stat;
      if (k === 'angkatan_rentang') el.textContent = s[k];
      else hitung(el, s[k], k === 'avg_ipk' ? 2 : 0);
    });
    document.querySelectorAll('[data-stat-plain]').forEach(el => el.textContent = fmt(s[el.dataset.statPlain]));
    $('[data-sub=mk]').textContent = fmt(s.nilai) + ' nilai tercatat';
    $('[data-sub=log_n]').textContent = 'rata-rata ' + fmt(s.log_rata, 2) + ' ms';
    batang('ch-jurusan', s.jurusan); batang('ch-angkatan', s.angkatan); batang('ch-kota', s.kota); batang('ch-ipk', s.ipk);
  }

  function tampilCek(c) {
    const n = {normal: 0, lambat: 0, down: 0};
    tbody.innerHTML = c.daftar.map(x => {
      n[x.status]++;
      const ix = !x.index ? '<small>tidak perlu index</small>'
        : `<span class="ix ${x.index_aktif ? '' : 'off'}">${esc(x.index)}</span><small>${x.index_aktif ? 'aktif' : 'dimatikan'}</small>`;
      const ex = x.explain
        ? `${x.explain.key ? 'Memakai index <b>' + esc(x.explain.key) + '</b>' : '<b>Tanpa index</b>, membaca seluruh tabel'}
           <small>type: ${esc(x.explain.type || '-')}, key: ${esc(x.explain.key || '-')}, ±${fmt(x.explain.rows)} baris diperiksa</small>`
        : `<small>${esc(x.error || 'Terhubung')}</small>`;
      const lama = sebelum[x.id], berubah = lama !== undefined && Math.abs(lama - x.ms) > Math.max(5, lama * .5);
      sebelum[x.id] = x.ms;
      const aksi = !admin ? '' : `<td>${x.toggle ? `<button class="btn sm ${x.index_aktif ? 'danger' : 'alt'}" data-api="index" data-index="${esc(x.index)}" data-val="${x.index_aktif ? 'off' : 'on'}">${x.index_aktif ? 'Matikan index' : 'Nyalakan index'}</button>` : ''}</td>`;
      return `<tr class="${berubah ? 'flash' : ''}"><td><b>${esc(x.nama)}</b><small>${esc(x.ket)}</small></td><td>${ix}</td>
        <td><span class="st ${x.status}">${{normal: 'Normal', lambat: 'Lambat', down: 'Down'}[x.status]}</span></td>
        <td class="num">${fmt(x.ms, 2)} ms</td><td class="ex">${ex}</td>${aksi}</tr>`;
    }).join('');
    hitung($('#c-normal'), n.normal); hitung($('#c-lambat'), n.lambat); hitung($('#c-down'), n.down);
    $('#last').textContent = c.waktu;
  }

  async function muat() {
    try {
      const j = await (await fetch('api.php?a=monitor', {cache: 'no-store'})).json();
      if (j.error) throw new Error(j.error);
      tampilCek(j.cek); tampilStats(j.stats);
    } catch (e) { $('#last').textContent = 'gagal memuat (' + e.message + ')'; }
  }
  muat();
  setInterval(() => { if (!jeda && !document.hidden) muat(); }, 5000);

  $('#pause').addEventListener('click', e => {
    jeda = !jeda; e.currentTarget.textContent = jeda ? 'Lanjutkan' : 'Jeda'; e.currentTarget.classList.toggle('on', jeda);
  });

  document.addEventListener('click', async e => {
    const b = e.target.closest('[data-api]'); if (!b) return;
    if (b.dataset.confirm && !confirm(b.dataset.confirm)) return;
    const asli = b.textContent; b.disabled = true; b.textContent = 'Memproses…';
    try { toast((await kirim(b.dataset.api, {val: b.dataset.val || '', index: b.dataset.index || ''})).pesan); await muat(); }
    catch (err) { toast(err.message); }
    finally { b.disabled = false; b.textContent = asli; }
  });
}
