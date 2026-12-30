/* global window, document, $, ADMIN_PATH */
(function (window, document, $) {
  'use strict';
  function getQueryParam(search, name) {
    var params = new URLSearchParams(String(search || '').replace(/^\?/, ''));
    return params.has(name) ? params.get(name) : null;
  }
  function versionParts(value) {
    var parts = String(value || '').match(/\d+/g);
    return parts ? parts.map(function (part) { return parseInt(part, 10) || 0; }) : [];
  }
  function compareVersions(left, right) {
    var a = versionParts(left), b = versionParts(right), length = Math.max(a.length, b.length);
    for (var i = 0; i < length; i++) {
      var av = typeof a[i] === 'undefined' ? 0 : a[i];
      var bv = typeof b[i] === 'undefined' ? 0 : b[i];
      if (av > bv) return 1;
      if (av < bv) return -1;
    }
    return 0;
  }
  function escapeHtml(value) {
    return String(value).replace(/[&<>"']/g, function (c) {
      switch (c) {
        case '&': return '&amp;';
        case '<': return '&lt;';
        case '>': return '&gt;';
        case '"': return '&quot;';
        default: return '&#39;';
      }
    });
  }
  function updateTable(latest, current, content, packageName) {
    var available = compareVersions(latest, current) > 0;
    var body = available
      ? '<a class="j-iframe" title="点击进入升级" data-href="' + escapeHtml(ADMIN_PATH + '/admin/update/step1.html?file=' + encodeURIComponent(packageName)) + '"><strong>【点击进入在线升级】</strong></a>' +
        '<p><a target="_blank" rel="noopener noreferrer" href="https://github.com/magicblack/maccms_down/raw/master/maccms10_update.zip">【下载离线升级包线路1】</a></p>' +
        '<p><a target="_blank" rel="noopener noreferrer" href="https://cdn.jsdelivr.net/gh/magicblack/maccms_down@master/maccms10_update.zip">【下载离线升级包线路2】</a></p><div>' + content + '</div>'
      : '<strong>当前是最新版本！</strong>';
    return '<table class="tbinfo pleft layui-table"><thead><tr><th>更新提示【' + escapeHtml(latest) + '】</th></tr></thead><tbody><tr><td>' + body + '</td></tr></tbody></table>';
  }
  function frameworkNotice(version) {
    if (!version || compareVersions(version, '5.0.24') >= 0) return '';
    return '<table class="tbinfo pleft layui-table"><thead><tr><th>ThinkPHP框架更新提示</th></tr></thead><tbody><tr><td><strong>当前框架版本低于 5.0.24，请先在测试环境评估框架升级包与本项目补丁的兼容性。</strong></td></tr></tbody></table>';
  }
  var latestVersion = '2024.1000.4044';
  var updateContent = [
    '<strong>v2024.1000.4044 更新内容：</strong>',
    '1，优化重名检测卡顿问题。',
    '2，入库重复规则移除名称必选和新增豆瓣 ID。',
    '3，修正帐号无法登出问题。',
    '4，其他细节优化。'
  ].join('<br>');
  var params = window.location.search;
  var scripts = document.getElementsByTagName('script');
  for (var i = 0; i < scripts.length; i++) {
    var src = scripts[i].src || '';
    if (src.indexOf('update.maccms.la/') !== -1 && src.indexOf('?') !== -1) {
      params = src.substring(src.indexOf('?'));
      break;
    }
  }
  var currentVersion = getQueryParam(params, 'v') || '';
  var thinkVersion = getQueryParam(params, 'tp') || '';
  if ($ && typeof $.fn !== 'undefined') {
    var html = updateTable(latestVersion, currentVersion, updateContent, 'maccms10_update') + frameworkNotice(thinkVersion);
    var target = $('table:last');
    if (!target.length) target = $('body');
    target.after(html);
  }
  window.MacCmsUpdateNotice = {getQueryParam:getQueryParam, compareVersions:compareVersions, updateTable:updateTable, frameworkNotice:frameworkNotice};
}(window, document, window.jQuery));
