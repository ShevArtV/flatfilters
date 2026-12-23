function sendAjax(e, t, o, r, n = {}, i = "POST") {
  n.rows_wrapper && n.rows_wrapper.classList.add("loading"), r = r || { "X-Requested-With": "XMLHttpRequest" }, fetch(o, { method: i, headers: r, body: e }).then((e2) => e2.json()).then((e2) => t(e2, n)).catch(() => {
    n.rows_wrapper && n.rows_wrapper.classList.remove("loading"), n.onError && n.onError();
  });
}
function showNotify(e, t = "success", o = 2e3) {
  if ("undefined" != typeof Swal) {
    const r = Swal.mixin({ toast: true, position: "top", showConfirmButton: false, timer: o });
    r.fire({ icon: t, titleText: e });
  }
}
function confirmModal(o, t, r) {
  if (r) for (let t2 in r) {
    let e = o.querySelectorAll(t2);
    e.length && e.forEach((e2) => e2.innerHTML = r[t2]);
  }
  for (var n in t) {
    let e = o.querySelector('[name="' + n + '"]');
    e && (e.value = t[n]);
  }
}
function success(e, t, o, r) {
  t && t.classList.remove("loading"), o && o.forEach((e2) => {
    let t2 = bootstrap.Modal.getInstance(e2);
    t2 && t2.hide();
  }), e.object && (e.object.html && (t.innerHTML = e.object.html), e.object.id && document.querySelector(r + e.object.id) && document.querySelector(r + e.object.id).remove());
}
function formatPrice(e, t, o) {
  return e = numberFormat(e, t[0], t[1], t[2]), e = o && 0 < t[0] ? (e = e.replace(/(0+)$/, "")).replace(/[^0-9]$/, "") : e;
}
function numberFormat(e, t, o, r) {
  var n, i;
  return isNaN(t = Math.abs(t)) && (t = 2), null == o && (o = ","), null == r && (r = "."), 3 < (i = (n = parseInt(e = (+e || 0).toFixed(t)) + "").length) ? i %= 3 : i = 0, (i ? n.substring(0, i) + r : "") + n.substring(i).replace(/(\d{3})(?=\d)/g, "$1" + r) + (t ? o + Math.abs(e - n).toFixed(t).replace(/-/, "0").slice(2) : "");
}
export { sendAjax, showNotify, confirmModal, success, formatPrice, numberFormat };
