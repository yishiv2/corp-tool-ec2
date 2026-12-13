'use strict';
// 5 秒ごとに状態の API を呼ぶ。返事が来てから次を予約する（setTimeout をつなぐ。setInterval は使わない）
const INTERVAL_MS = 5000;
const MAX_WAIT_MS = 20 * 60 * 1000;
const MAX_ERRORS = 3;
const LABELS = { queued: '準備しています', processing: '処理しています', completed: '完了しました', failed: '失敗しました' };

const jobId = document.currentScript.dataset.job;
const el = (id) => document.getElementById(id);

// 値は textContent で書く（innerHTML は使わない）
function render(s) {
  el('state').textContent = LABELS[s.status] || s.status;
  el('progress').dataset.state = s.status;
  el('original-name').textContent = s.original_name;
}

// 確認をやめるとき。くるくるを止め、理由を出す
function show(message, opts = {}) {
  const p = el('progress');
  if (p.dataset.state !== 'failed') {
    p.dataset.state = 'stopped';
    el('state').textContent = '確認を止めました';
  }
  el('message').textContent = message;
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
