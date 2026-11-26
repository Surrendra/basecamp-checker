// Orthographic orbit camera. Geometry and elevation statistics originate on the server.
export function projectPoint(point, yaw, pitch) {
  const [x, y, z] = point;
  const depth = x * Math.sin(yaw) + y * Math.cos(yaw);
  return [x * Math.cos(yaw) - y * Math.sin(yaw), depth * Math.sin(pitch) - z * Math.cos(pitch), depth];
}

export function createGpxExplorer(loadMap = () => import('./gpx-map.js')) {
  let scene, observer, frame, drag, providers, mapView, mapPromise, destroyed = false;
  return {
    zoom: 1, mode: '2d', yaw: -0.6, pitch: 0.6, exaggeration: 2,
    mapLoading: false, mapError: false, tileError: false, mapZoom: 12, mapMaxZoom: 17,
    get mapActive() { return this.mode === 'topo' || this.mode === 'satellite'; },
    init() {
      // Descendant x-ref bindings must exist before reading the scene or canvas.
      this.$nextTick(() => {
        if (destroyed) return;
        scene = JSON.parse(this.$refs.sceneData.textContent);
        providers = this.$refs.mapData ? JSON.parse(this.$refs.mapData.textContent) : null;
        this.mode = providers?.topo && scene.geo?.length ? 'topo' : (scene.minimum === null ? '2d' : '3d');
        this.$watch('mode', () => this.$nextTick(() => this.syncMap()));
        for (const key of ['mode', 'zoom', 'yaw', 'pitch', 'exaggeration']) this.$watch(key, () => this.$nextTick(() => this.draw()));
        observer = new ResizeObserver(() => { this.draw(); if (this.mapActive) mapView?.resize(); });
        observer.observe(this.$refs.sceneCanvas);
        if (this.$refs.mapViewport) observer.observe(this.$refs.mapViewport);
        this.$nextTick(() => { this.draw(); this.syncMap(); });
      });
    },
    destroy() { destroyed = true; observer?.disconnect(); cancelAnimationFrame(frame); mapView?.destroy(); },
    async syncMap() {
      if (destroyed) return;
      if (!this.mapActive) { mapView?.suspend(); return; }
      if (!providers || !scene.geo?.length || this.mapLoading) return;
      this.mapMaxZoom = providers[this.mode].max_zoom;
      this.tileError = false;
      try {
        if (!mapView) {
          this.mapLoading = true;
          this.mapError = false;
          mapPromise ??= loadMap().then(module => {
            if (destroyed) return null;
            return module.createGpxMap(this.$refs.mapViewport, scene.geo, providers, {
              onZoom: value => { if (!destroyed) this.mapZoom = value; },
              onTileError: () => { if (!destroyed) this.tileError = true; },
            });
          });
          const view = await mapPromise;
          if (!view) return;
          // The Alpine root may have been removed while the dynamic chunk was loading.
          if (destroyed) { view.destroy(); return; }
          mapView = view;
        }
        if (this.mapActive) { this.mapMaxZoom = providers[this.mode].max_zoom; mapView.setBase(this.mode); }
        else mapView.suspend();
      } catch {
        mapPromise = null;
        if (!destroyed) this.mapError = true;
      } finally {
        if (!destroyed) this.mapLoading = false;
      }
    },
    zoomBy(direction) {
      if (this.mapActive) mapView?.zoomBy(direction);
      else this.zoom = Math.max(1, Math.min(4, this.zoom + direction * 0.5));
    },
    retryMap() { this.tileError = false; if (mapView) mapView.retry(); else this.syncMap(); },
    reset() {
      if (this.mapActive) { mapView?.fit(); return; }
      this.zoom = 1; this.yaw = -0.6; this.pitch = 0.6; this.exaggeration = 2;
      this.$refs.routeViewport.scrollTo({ top: 0, left: 0 });
      this.draw();
    },
    pointerDown(event) {
      if (event.button !== 0 && event.pointerType !== 'touch') return;
      drag = [event.clientX, event.clientY];
      event.currentTarget.setPointerCapture(event.pointerId);
    },
    pointerMove(event) {
      if (!drag) return;
      this.yaw += (event.clientX - drag[0]) * 0.008;
      this.pitch = Math.max(0.12, Math.min(1.45, this.pitch + (event.clientY - drag[1]) * 0.006));
      drag = [event.clientX, event.clientY];
    },
    pointerUp() { drag = null; },
    key(event) {
      const actions = {
        ArrowLeft: () => this.yaw -= 0.12, ArrowRight: () => this.yaw += 0.12,
        ArrowUp: () => this.pitch = Math.min(1.45, this.pitch + 0.1),
        ArrowDown: () => this.pitch = Math.max(0.12, this.pitch - 0.1),
        '+': () => this.zoom = Math.min(4, this.zoom + 0.25),
        '-': () => this.zoom = Math.max(1, this.zoom - 0.25),
        Home: () => this.reset(),
      };
      if (actions[event.key]) { event.preventDefault(); actions[event.key](); }
    },
    draw() {
      if (destroyed) return;
      cancelAnimationFrame(frame);
      frame = requestAnimationFrame(() => {
        const canvas = this.$refs.sceneCanvas;
        const context = canvas.getContext('2d');
        if (!context || !canvas.clientWidth || this.mode !== '3d') return;
        const w = canvas.clientWidth, h = canvas.clientHeight;
        const ratio = Math.min(window.devicePixelRatio || 1, 2);
        canvas.width = w * ratio; canvas.height = h * ratio;
        context.scale(ratio, ratio);
        const background = context.createRadialGradient(w * .5, h * .4, 0, w * .5, h * .4, w * .8);
        background.addColorStop(0, '#183e3a'); background.addColorStop(1, '#081d23');
        context.fillStyle = background; context.fillRect(0, 0, w, h);
        const all = scene.ground.flat();
        if (!all.length) return;
        const xs = all.map(p => p[0]), ys = all.map(p => p[1]);
        const minX = Math.min(...xs), maxX = Math.max(...xs), minY = Math.min(...ys), maxY = Math.max(...ys);
        const cx = (minX + maxX) / 2, cy = (minY + maxY) / 2;
        const range = Math.max(0, (scene.maximum ?? 0) - (scene.minimum ?? 0));
        const span = Math.max(maxX - minX, maxY - minY, range * this.exaggeration, 1);
        const scale = Math.min(w * .72, h * .68) / span * this.zoom;
        const transform = (point, ground = false) => {
          const z = ground ? 0 : (point[2] - scene.minimum) * this.exaggeration;
          const [x, y] = projectPoint([point[0] - cx, point[1] - cy, z], this.yaw, this.pitch);
          return [w / 2 + x * scale, h * .6 + y * scale];
        };
        const path = (points, ground = false) => {
          context.beginPath(); points.forEach((p, i) => { const [x,y] = transform(p, ground); if (i) context.lineTo(x,y); else context.moveTo(x,y); });
        };
        const side = Math.max(maxX-minX, maxY-minY, 1) * .65;
        context.strokeStyle = 'rgba(144,198,177,.12)'; context.lineWidth = 1;
        for (let n = -5; n <= 5; n++) {
          const d = n / 5 * side;
          path([[cx-side,cy+d,0],[cx+side,cy+d,0]], true); context.stroke();
          path([[cx+d,cy-side,0],[cx+d,cy+side,0]], true); context.stroke();
        }
        // Full geographic footprints stay on the floor; missing elevations are never invented.
        context.strokeStyle = 'rgba(174,211,192,.24)'; context.lineWidth = 2;
        for (const line of scene.ground) { path(line, true); context.stroke(); }
        const color = altitude => {
          const t = range ? (altitude - scene.minimum) / range : .5;
          return `hsl(${170 - t * 125}, 75%, ${60 + t * 8}%)`;
        };
        const faces = [];
        for (const line of scene.routes) for (let i=1; i<line.length; i++) {
          const a=line[i-1], b=line[i];
          faces.push({ a,b, depth: projectPoint([(a[0]+b[0])/2-cx,(a[1]+b[1])/2-cy,0],this.yaw,this.pitch)[2] });
        }
        faces.sort((a,b) => a.depth-b.depth);
        for (const {a,b} of faces) {
          const topA=transform(a), topB=transform(b), bottomA=transform(a,true), bottomB=transform(b,true);
          context.beginPath(); context.moveTo(...bottomA); context.lineTo(...topA); context.lineTo(...topB); context.lineTo(...bottomB); context.closePath();
          context.globalAlpha=.12; context.fillStyle=color((a[2]+b[2])/2); context.fill(); context.globalAlpha=1;
        }
        context.lineCap='round'; context.lineJoin='round';
        for (const line of scene.routes) {
          path(line); context.strokeStyle='rgba(64,216,178,.16)'; context.lineWidth=11; context.stroke();
          for(let i=1;i<line.length;i++) { path([line[i-1],line[i]]); context.strokeStyle=color(line[i][2]); context.lineWidth=3; context.stroke(); }
          [line[0],line[line.length-1]].forEach((point,index) => {
            const [x,y]=transform(point); context.beginPath(); context.arc(x,y,5,0,Math.PI*2); context.fillStyle=index?'#e6c47f':'#64e5bd'; context.fill(); context.strokeStyle='#0c282b';context.lineWidth=2;context.stroke();
          });
        }
      });
    },
  };
}
