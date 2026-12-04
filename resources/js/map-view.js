/**
 * A map of streets that shows a point or a route, for any module that needs one (H51). It wraps Leaflet, which is
 * downloaded the first time a map is created, so the screens without a map do not carry it.
 *
 *     const mapView = await MapView.create(element, { tileUrl, attribution });
 *     mapView.showPoint({ lat, lng, title, lines, muted });
 *     mapView.showRoute([{ lat, lng }, ...]);
 *     mapView.destroy();
 */
export default class MapView {
    static #leaflet = null;

    /**
     * Load Leaflet with its styles, only once.
     */
    static async leaflet() {
        if (MapView.#leaflet === null) {
            const [leaflet] = await Promise.all([import('leaflet'), import('leaflet/dist/leaflet.css')]);
            MapView.#leaflet = leaflet.default ?? leaflet;
        }

        return MapView.#leaflet;
    }

    /**
     * Create a map in the given element. The tiles come from `tileUrl`, with the credit their licence asks for.
     */
    static async create(element, { tileUrl, attribution, zoom = 16 }) {
        return new MapView(await MapView.leaflet(), element, { tileUrl, attribution, zoom });
    }

    constructor(leaflet, element, { tileUrl, attribution, zoom }) {
        this.leaflet = leaflet;
        this.zoom = zoom;
        this.marker = null;
        this.route = null;
        this.map = leaflet.map(element, { attributionControl: true });
        this.map.attributionControl.setPrefix('Leaflet');
        leaflet.tileLayer(tileUrl, { maxZoom: 19, attribution }).addTo(this.map);
    }

    /**
     * Put the marker on the given point, or move it there, and center the map on it with the zoom the user left.
     * Its popup shows the title and the lines as text: they may come from outside, so they never go as HTML.
     */
    showPoint({ lat, lng, title = '', lines = [], muted = false }) {
        const position = [lat, lng];
        const isFirst = this.marker === null;

        if (isFirst) {
            this.marker = this.leaflet.marker(position, { icon: this.#pin(muted), keyboard: true, title }).addTo(this.map);
        } else {
            this.marker.setLatLng(position).setIcon(this.#pin(muted));
        }

        this.marker.bindPopup(this.#popup(title, lines));
        this.refreshSize();
        this.map.setView(position, isFirst ? this.zoom : this.map.getZoom());
    }

    /**
     * Draw a route with the given points and fit the map to it.
     */
    showRoute(points) {
        this.route?.remove();
        this.route = null;

        if (points.length === 0) {
            return;
        }

        this.route = this.leaflet.polyline(points.map(({ lat, lng }) => [lat, lng]), { color: getComputedStyle(document.documentElement).getPropertyValue('--color-brand').trim(), weight: 4 }).addTo(this.map);
        this.refreshSize();
        this.map.fitBounds(this.route.getBounds(), { padding: [24, 24] });
    }

    /**
     * Measure the element again: a map created while its window was opening has the size it had then.
     */
    refreshSize() {
        this.map.invalidateSize();
        setTimeout(() => this.map?.invalidateSize(), 300);
    }

    /**
     * Remove the map and free what it holds.
     */
    destroy() {
        this.map?.remove();
        this.map = null;
        this.marker = null;
        this.route = null;
    }

    #pin(muted) {
        const color = muted ? 'var(--color-ink-muted)' : 'var(--color-brand)';

        return this.leaflet.divIcon({
            className: '',
            iconSize: [34, 44],
            iconAnchor: [17, 44],
            popupAnchor: [0, -40],
            html: `<svg width="34" height="44" viewBox="0 0 34 44" style="color: ${color}" aria-hidden="true"><path d="M17 0C7.6 0 0 7.4 0 16.6 0 29 17 44 17 44s17-15 17-27.4C34 7.4 26.4 0 17 0Z" fill="currentColor"/><circle cx="17" cy="16" r="9" fill="white"/><rect x="12.5" y="15" width="9" height="7" rx="1.5" fill="currentColor"/><path d="M14.3 15v-2.2a2.7 2.7 0 0 1 5.4 0V15" fill="none" stroke="currentColor" stroke-width="1.6"/></svg>`,
        });
    }

    #popup(title, lines) {
        const content = document.createElement('div');
        const heading = document.createElement('strong');
        heading.textContent = title;
        content.append(heading);

        for (const line of lines) {
            content.append(document.createElement('br'), document.createTextNode(line));
        }

        return content;
    }
}

window.MapView = MapView;
