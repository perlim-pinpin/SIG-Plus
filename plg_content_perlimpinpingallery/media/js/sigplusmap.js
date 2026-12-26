/**@license
* @file
* @brief     sigplus: map of the photos that have GPS coordinates (EXIF), uses Leaflet
* @package   Perlimpinpin Gallery (plg_content_perlimpinpingallery)
* @version   2.0.0
* @author    perlimpinpin.fr
* @copyright (C) 2026 perlimpinpin.fr
* @license   GNU General Public License version 3 or later; see LICENSE.txt and https://www.gnu.org/licenses/gpl-3.0.html
* @link      https://github.com/perlim-pinpin/Perlimpinpin-Gallery
* @link      https://www.perlimpinpin.fr/software/perlimpinpin-gallery
**/

/**
* sigplus: map of the photos that have GPS coordinates (EXIF). Uses Leaflet.
* Photos that are close to each other at the current zoom level are grouped under one icon showing their number.
*/
function __sigplusMap(id, photos) {
	'use strict';
	var el = document.getElementById(id + '_map');
	if (!el || !window.L || !photos || !photos.length) {
		return;
	}
	var map = L.map(el, { scrollWheelZoom: false });
	L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
		maxZoom: 19,
		attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
	}).addTo(map);

	var layer = L.layerGroup().addTo(map);
	var bounds = L.latLngBounds(photos.map(function (p) { return [p.lat, p.lon]; }));
	var MAXZOOM = 15;
	var THUMB = 200;

	function esc(t) {
		return String(t).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; });
	}

	// open the photo in the gallery lightbox when the gallery shows it, else in a new window
	function openPhoto(full, evt) {
		var links = document.querySelectorAll('#' + id + ' a.sigplus-image');
		for (var i = 0; i < links.length; i++) {
			if (links[i].getAttribute('href') === full) {
				evt.preventDefault();
				links[i].click();
				return;
			}
		}
	}

	function popupHtml(group) {
		var n = group.length, html = '';
		if (n === 1) {
			var p = group[0];
			return '<a href="' + esc(p.full) + '" data-full="' + esc(p.full) + '" target="_blank" rel="noopener" style="display:block">'
				+ '<img src="' + esc(p.thumb) + '" alt="' + esc(p.title) + '" style="width:' + THUMB + 'px!important;max-width:none!important;height:auto!important;display:block!important;margin:0!important;border:0!important"></a>'
				+ (p.title ? '<div style="margin-top:4px;font-size:.9em;max-width:' + THUMB + 'px">' + esc(p.title) + '</div>' : '');
		}
		var cols = Math.min(4, n);
		html = '<div style="display:grid!important;grid-template-columns:repeat(' + cols + ',80px)!important;gap:4px!important;width:' + (cols * 80 + (cols - 1) * 4) + 'px!important">';
		group.forEach(function (p) {
			html += '<a href="' + esc(p.full) + '" data-full="' + esc(p.full) + '" target="_blank" rel="noopener" style="display:block!important;width:80px!important;height:60px!important;overflow:hidden!important">'
				+ '<img src="' + esc(p.thumb) + '" alt="' + esc(p.title) + '" title="' + esc(p.title) + '" style="width:80px!important;height:60px!important;max-width:none!important;object-fit:cover!important;display:block!important;margin:0!important;border:0!important"></a>';
		});
		return html + '</div>';
	}

	function show(group, latlng) {
		var n = group.length;
		var popup = L.popup({
			minWidth: n === 1 ? THUMB : Math.min(4, n) * 84 - 4,
			maxWidth: 400, maxHeight: 320, className: 'sigplus-mappop'
		}).setLatLng(latlng).setContent(popupHtml(group)).openOn(map);
		var node = popup.getElement();
		if (node) {
			node.addEventListener('click', function (e) {
				var a = e.target.closest ? e.target.closest('a[data-full]') : null;
				if (a) {
					openPhoto(a.getAttribute('data-full'), e);
				}
			});
		}
	}

	function draw() {
		layer.clearLayers();
		var zoom = map.getZoom(), limit = 36, clusters = [];
		photos.forEach(function (p) {
			var pt = map.project([p.lat, p.lon], zoom), hit = null;
			for (var i = 0; i < clusters.length; i++) {
				var dx = clusters[i].x - pt.x, dy = clusters[i].y - pt.y;
				if (dx * dx + dy * dy < limit * limit) { hit = clusters[i]; break; }
			}
			if (hit) {
				hit.items.push(p);
				hit.lat = (hit.lat * (hit.items.length - 1) + p.lat) / hit.items.length;
				hit.lon = (hit.lon * (hit.items.length - 1) + p.lon) / hit.items.length;
			} else {
				clusters.push({ x: pt.x, y: pt.y, lat: p.lat, lon: p.lon, items: [p] });
			}
		});
		clusters.forEach(function (c) {
			var n = c.items.length;
			var icon = L.divIcon({
				className: 'sigplus-map-pin',
				html: '<span>' + (n > 1 ? n : '&#9679;') + '</span>',
				iconSize: [28, 28], iconAnchor: [14, 14]
			});
			L.marker([c.lat, c.lon], { icon: icon, keyboard: true, title: n + '' }).addTo(layer).on('click', function () {
				var b = L.latLngBounds(c.items.map(function (p) { return [p.lat, p.lon]; }));
				if (n > 1 && map.getZoom() < MAXZOOM && b.getSouthWest().distanceTo(b.getNorthEast()) > 5) {
					map.fitBounds(b, { padding: [40, 40], maxZoom: MAXZOOM });
				} else {
					show(c.items, [c.lat, c.lon]);
				}
			});
		});
	}

	map.on('zoomend', draw);
	map.fitBounds(bounds, { padding: [30, 30], maxZoom: MAXZOOM });
	draw();
	setTimeout(function () { map.invalidateSize(); }, 300);
}
