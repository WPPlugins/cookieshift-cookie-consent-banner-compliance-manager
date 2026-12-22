(function (w) {
  w.google = w.google || {};
  w.google.maps = w.google.maps || {};
  w.google.maps.Map = function (el, opts) {
    this.el = el;
    this.opts = opts || {};
    if (el && el.appendChild) {
      var n = el.ownerDocument.createElement("div");
      n.className = "gm-style";
      n.textContent = "fake-map";
      el.appendChild(n);
    }
  };
  w.google.maps.LatLng = function (lat, lng) {
    this.lat = function () { return Number(lat); };
    this.lng = function () { return Number(lng); };
  };
  w.google.maps.Marker = function () {};
  w.google.maps.event = { trigger: function () {} };
  w.__fakeMapsApiLoads = (w.__fakeMapsApiLoads || 0) + 1;
})(window);
