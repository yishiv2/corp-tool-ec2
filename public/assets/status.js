'use strict';
// 5 秒ごとに状態の API を呼ぶ。返事が来てから次を予約する（setTimeout をつなぐ。setInterval は使わない）
const INTERVAL_MS = 5000;
const MAX_WAIT_MS = 20 * 60 * 1000;
const MAX_ERRORS = 3;
const LABELS = { queued: '待ち', processing: '処理中', completed: '完了', failed: '失敗' };

const jobId = document.currentScript.dataset.job;
const el = (id) => document.getElementById(id);

// 値は textContent で書く（innerHTML は使わない）
function render(s) {
  el('state').textContent = LABELS[s.status] || s.status;
  el('elapsed').textContent = String(s.elapsed_sec);
  el('original-name').textContent = s.original_name;
}

function show(message, opts = {}) {
  const m = el('message');
  m.textContent = message;
  m.className = 'error';
  if (opts.linkToUpload) el('to-upload').hidden = false;
}

async function poll(startedAt, errors = 0) {
  if (Date.now() - startedAt > MAX_WAIT_MS) {
    return show('時間がかかっています。画面を再読み込みしてください');
  }
  try {
    const res = await fetch(`api/status.php?job=${encodeURIComponent(jobId)}`, { cache: 'no-store' });
    if (res.status === 404) return show('このジョブは見つかりません', { linkToUpload: true });
    if (res.status === 400 || res.status === 500) {
      return show('エラーが起きました。アップロードからやり直してください', { linkToUpload: true });
    }
    if (!res.ok) throw new Error(`HTTP ${res.status}`);
    const s = await res.json();
    render(s);
    if (s.status === 'completed') {
      location.href = `download.php?job=${encodeURIComponent(jobId)}`;
      return;
    }
    if (s.status === 'failed') return show(s.message, { linkToUpload: true });
    errors = 0;
  } catch (e) {
    if (++errors >= MAX_ERRORS) return show('サーバーにつながりません。画面を再読み込みしてください');
  }
  setTimeout(() => poll(startedAt, errors), INTERVAL_MS);
}

poll(Date.now());
