'use strict';
// ファイルをドロップで選べるようにする。送るのは今までどおりフォーム（input type=file）。
// JavaScript が動かなくても、「ファイルを選ぶ」ボタンでは選べる。
const zone = document.getElementById('drop-zone');
const input = document.getElementById('file');
const nameEl = document.getElementById('file-name');

function showName() {
  const f = input.files && input.files[0];
  nameEl.textContent = f ? `選んだファイル：${f.name}` : '';
}

['dragenter', 'dragover'].forEach((type) => {
  zone.addEventListener(type, (e) => {
    e.preventDefault();
    zone.classList.add('is-over');
  });
});
['dragleave', 'drop'].forEach((type) => {
  zone.addEventListener(type, () => zone.classList.remove('is-over'));
});
zone.addEventListener('drop', (e) => {
  e.preventDefault();
  const files = e.dataTransfer && e.dataTransfer.files;
  if (!files || files.length === 0) return;
  // 1 つだけ受け取る。input に入れ直して、送るときは今までと同じ経路を通す
  const dt = new DataTransfer();
  dt.items.add(files[0]);
  input.files = dt.files;
  showName();
});
input.addEventListener('change', showName);

// 枠の外に落としたとき、ブラウザがファイルを開いて画面が移ってしまうのを止める
['dragover', 'drop'].forEach((type) => {
  window.addEventListener(type, (e) => {
    if (!zone.contains(e.target)) e.preventDefault();
  });
});
