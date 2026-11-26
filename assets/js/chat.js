/* COUCH chat client: sends messages to api.php and renders answers.
   Works for a single chat and for compare mode (one column per system). */
(function () {
  'use strict';
  var dataEl = document.getElementById('couch-data');
  if (!dataEl) { return; }
  var cfg = JSON.parse(dataEl.textContent);
  var form = document.getElementById('composer');
  var input = document.getElementById('msg');
  var endBtn = document.getElementById('end-btn');
  var endedNote = document.getElementById('ended-note');
  var columns = Array.prototype.slice.call(document.querySelectorAll('.chat-col'));
  var busy = 0;

  function el(tag, cls, text) {
    var n = document.createElement(tag);
    if (cls) { n.className = cls; }
    if (text !== undefined) { n.textContent = text; }
    return n;
  }

  function scrollDown(col) {
    var box = col.querySelector('.messages');
    box.scrollTop = box.scrollHeight;
    if (columns.length === 1) { window.scrollTo(0, document.body.scrollHeight); }
  }

  function addMessage(col, role, text, notice) {
    var label = role === 'user' ? cfg.i18n.you : cfg.labels[col.dataset.conv];
    var wrap = el('div', 'msg msg-' + role);
    wrap.appendChild(el('span', 'who', label));
    wrap.appendChild(el('div', 'bubble', text));
    if (notice) { wrap.appendChild(el('div', 'safety-notice', notice)); }
    col.querySelector('.messages').appendChild(wrap);
    scrollDown(col);
    return wrap;
  }

  function post(payload) {
    payload.csrf = cfg.csrf;
    return fetch(cfg.api, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    }).then(function (r) {
      return r.json().catch(function () { return { ok: false, error: cfg.i18n.error, retry: true }; });
    }, function () {
      return { ok: false, error: cfg.i18n.error, retry: true };
    });
  }

  function setBusy(delta) {
    busy += delta;
    var disabled = busy > 0;
    form.querySelector('button[type=submit]').disabled = disabled;
    input.disabled = disabled;
    if (!disabled) { input.focus(); }
  }

  function showEnded(text) {
    form.hidden = true;
    endedNote.hidden = false;
    if (text) { endedNote.firstChild.textContent = text + ' '; }
  }

  function sendTo(col, text, typing, attempt) {
    attempt = attempt || 0;
    if (!typing) {
      typing = el('div', 'msg msg-assistant typing');
      typing.appendChild(el('span', 'who', cfg.labels[col.dataset.conv]));
      typing.appendChild(el('div', 'bubble', cfg.i18n.typing));
      col.querySelector('.messages').appendChild(typing);
      scrollDown(col);
      setBusy(1);
    }
    return post({ action: 'send', c: col.dataset.conv, text: text }).then(function (res) {
      // Sent too quickly: wait the remaining seconds and send again automatically.
      if (!res.ok && res.retry_after && attempt < 3) {
        setTimeout(function () { sendTo(col, text, typing, attempt + 1); }, (res.retry_after + 0.3) * 1000);
        return;
      }
      typing.remove();
      if (res.ok) {
        addMessage(col, 'assistant', res.reply.text, res.reply.notice);
        var pr = col.querySelector('.exercise-progress');
        if (pr) {
          pr.textContent = res.progress || '';
          pr.hidden = !res.progress;
        }
        if (res.ended) { showEnded(res.ended_text); }
      } else {
        var err = el('div', 'msg msg-error');
        err.appendChild(el('div', 'bubble', res.error || cfg.i18n.error));
        if (res.retry) {
          var b = el('button', 'btn btn-small', cfg.i18n.retry);
          b.type = 'button';
          b.addEventListener('click', function () { err.remove(); sendTo(col, text); });
          err.appendChild(b);
        }
        if (res.ended) { showEnded(); }
        col.querySelector('.messages').appendChild(err);
        scrollDown(col);
      }
      setBusy(-1);
    });
  }

  form.addEventListener('submit', function (ev) {
    ev.preventDefault();
    var text = input.value.trim();
    if (!text || busy > 0) { return; }
    input.value = '';
    columns.forEach(function (col) {
      addMessage(col, 'user', text);
      sendTo(col, text);
    });
  });

  input.addEventListener('keydown', function (ev) {
    if (ev.key === 'Enter' && !ev.shiftKey && !ev.isComposing) {
      ev.preventDefault();
      form.requestSubmit ? form.requestSubmit() : form.dispatchEvent(new Event('submit', { cancelable: true }));
    }
  });

  endBtn.addEventListener('click', function () {
    Promise.all(columns.map(function (col) {
      return post({ action: 'end', c: col.dataset.conv });
    })).then(function () { showEnded(); });
  });

  columns.forEach(scrollDown);
  if (!form.hidden) { input.focus(); }
})();
