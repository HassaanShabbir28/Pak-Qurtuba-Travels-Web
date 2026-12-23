/**
 * Global namespace for the site scripts.
 * The build concatenates every file listed in scripts/build.mjs (JS_FILES) into
 * one classic script, so pages also work when opened directly from disk (file://),
 * where browsers block ES modules.
 *
 *   PQ.dom          small DOM helpers
 *   PQ.data         static data (chatbot script, map)
 *   PQ.components   initialisers; <el data-module="name"> calls PQ.components[name](el)
 */
window.PQ = window.PQ || { dom: {}, data: {}, components: {} };

/**
 * Site root URL, worked out from this script's own location
 * (…/assets/build/site.js). Used to build internal links in JS so they work
 * from file:// as well as from a server.
 */
(function () {
  var s = document.currentScript;
  var src = s && s.src ? s.src : '';
  window.PQ.root = src ? src.replace(/assets\/build\/site\.js(\?.*)?$/, '') : './';
  window.PQ.url = function (path) {
    var parts = String(path).split('#');
    var page = parts[0] || 'index';
    var href = window.PQ.root + page + '.html';
    return parts.length > 1 ? href + '#' + parts[1] : href;
  };
})();
