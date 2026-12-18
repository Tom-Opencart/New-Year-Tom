(function (global) {
    'use strict';

    var TAU = Math.PI * 2;
    var SPRITE_SIZE = 64;
    var CELL = 2;

    var DEFAULTS = {
        targets: '',
        images: [],
        sizes: [],
        colors: [],
        flakeCount: 120,
        cursor: false,
        color: '#ffffff',
        minSize: 8,
        maxSize: 20,
        spin: 40,
        fps: 30,
        maxDpr: 2,
        speed: 70,
        wind: 7,
        swing: 26,
        opacity: 0.88,
        pileDepth: 26,
        zIndex: 9990,
        mobile: true,
        reducedMotion: true,
        cursorOptions: {}
    };

    var CURSOR_DEFAULTS = {
        shape: 'flake',
        color: '',
        size: 0,
        gap: 40,
        life: 1.8,
        max: 60,
        piles: true,
        touch: true,
        mobile: true
    };

    function rand(min, max) { return min + Math.random() * (max - min); }
    function clamp(v, min, max) { return v < min ? min : (v > max ? max : v); }

    function Snowfall(options) {
        if (!(this instanceof Snowfall)) return new Snowfall(options);

        var o = this.options = Object.assign({}, DEFAULTS, options || {});
        o.cursorOptions = Object.assign({}, CURSOR_DEFAULTS, o.cursorOptions || {});

        if (o.reducedMotion && global.matchMedia && global.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            return;
        }

        var narrow = global.innerWidth < 768;
        var snow = Number(o.flakeCount) > 0 && (!narrow || !!o.mobile);
        var cursor = !!o.cursor && (!narrow || !!o.cursorOptions.mobile);

        if (!snow && !cursor) {
            return;
        }

        o.flakeCount = snow ? Number(o.flakeCount) : 0;
        o.cursor = cursor;

        var speed = Number(o.speed) > 0 ? Number(o.speed) : 70;

        this.minSpeed = speed * 0.55;
        this.maxSpeed = speed * 1.35;

        this.piles = [];
        this.sprites = [];
        this.cursorSprites = [];
        this.flakes = [];
        this.cursorFlakes = [];
        this.cursorNext = 0;
        this.cursorLast = 0;
        this.running = true;
        this.raf = 0;
        this.last = 0;
        this.width = global.innerWidth;
        this.height = global.innerHeight;
        this.nextFrame = 0;

        this._makeCanvas();
        this._loadImages();

        if (o.cursor && o.cursorOptions.shape === 'flake' && (o.cursorOptions.color || !o.images.length)) {
            this._loadImages(this.cursorSprites, o.cursorOptions.color, o.cursorOptions.images);
        }

        this._buildPiles();
        this._buildFlakes();

        if (o.cursor) {
            this._buildCursor();
        }

        this._onResize = this._resize.bind(this);
        global.addEventListener('resize', this._onResize);

        this._onScroll = this._scroll.bind(this);
        global.addEventListener('scroll', this._onScroll, { passive: true });

        this._frame = this._frame.bind(this);
        this.raf = requestAnimationFrame(this._frame);
    }

    Snowfall.prototype._makeCanvas = function () {
        var o = this.options;
        var canvas = document.createElement('canvas');

        canvas.className = 'snowfall-flakes';
        canvas.setAttribute('aria-hidden', 'true');
        Object.assign(canvas.style, {
            position: 'fixed',
            top: '0',
            left: '0',
            width: '100%',
            height: '100%',
            pointerEvents: 'none',
            zIndex: String(o.zIndex)
        });
        document.body.appendChild(canvas);

        this.canvas = canvas;
        this.ctx = canvas.getContext('2d');
        this._sizeCanvas();
    };

    Snowfall.prototype._sizeCanvas = function () {
        var dpr = Math.min(global.devicePixelRatio || 1, this.options.maxDpr || 2);

        this.width = global.innerWidth;
        this.height = global.innerHeight;
        this.canvas.width = Math.round(this.width * dpr);
        this.canvas.height = Math.round(this.height * dpr);
        this.ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    };

    Snowfall.prototype._randomSprite = function () {
        return this.sprites.length ? Math.floor(Math.random() * this.sprites.length) : -1;
    };

    Snowfall.prototype._flakeSize = function (sprite) {
        var o = this.options;
        var sizes = o.sizes || [];
        var size = sprite >= 0 ? sizes[sprite] : 0;

        return size > 0 ? size : rand(o.minSize, o.maxSize);
    };

    Snowfall.prototype._seed = function (f) {
        var o = this.options;
        var sprite = this._randomSprite();

        f.sprite = sprite;
        f.size = this._flakeSize(sprite);
        f.speed = rand(this.minSpeed, this.maxSpeed);
        f.step = rand(0, TAU);
        f.stepSize = rand(0.6, 1.9);
        f.angle = rand(0, 360);
        f.spin = rand(-o.spin, o.spin);

        return f;
    };

    Snowfall.prototype._buildFlakes = function () {
        var o = this.options;

        this.flakes.length = 0;

        for (var i = 0; i < o.flakeCount; i++) {
            this.flakes.push(this._seed({
                x: rand(-40, this.width + 40),
                y: rand(-this.height, this.height)
            }));
        }
    };

    Snowfall.prototype._loadImages = function (store, color, urls) {
        urls = urls && urls.length ? urls : (this.options.images || []);

        var colors = this.options.colors || [];
        var target = store || this.sprites;

        for (var i = 0; i < urls.length; i++) {
            var sprite = {
                ready: false,
                canvas: document.createElement('canvas')
            };

            target.push(sprite);
            this._loadSprite(urls[i], sprite, color || colors[i] || this.options.color);
        }
    };

    Snowfall.prototype._loadSprite = function (url, sprite, color) {
        var self = this;
        var image = new Image();

        image.onload = function () {
            var canvas = sprite.canvas;
            var ctx = canvas.getContext('2d');

            canvas.width = SPRITE_SIZE;
            canvas.height = SPRITE_SIZE;

            ctx.drawImage(image, 0, 0, SPRITE_SIZE, SPRITE_SIZE);
            ctx.globalCompositeOperation = 'source-in';
            ctx.fillStyle = color || self.options.color;
            ctx.fillRect(0, 0, SPRITE_SIZE, SPRITE_SIZE);

            sprite.ready = true;
        };

        image.src = url;
    };

    Snowfall.prototype._buildCursor = function () {
        var self = this;
        var co = this.options.cursorOptions;
        var pool = clamp(Math.round(co.max) || 60, 10, 200);
        var i;

        for (i = 0; i < pool; i++) {
            this.cursorFlakes.push({
                alive: false,
                x: 0, y: 0, size: 0,
                speed: 0, step: 0, stepSize: 0,
                sprite: -1, angle: 0, spin: 0,
                ttl: 0
            });
        }

        this._onMove = function (event) {
            var now = Date.now();

            if (event.pointerType === 'touch' && !co.touch) {
                return;
            }

            if (now - self.cursorLast < co.gap) {
                return;
            }

            self.cursorLast = now;
            self._spawnCursor(event.clientX, event.clientY);
        };

        global.addEventListener('pointermove', this._onMove, { passive: true });
    };

    Snowfall.prototype._spawnCursor = function (x, y) {
        var co = this.options.cursorOptions;
        var f = this.cursorFlakes[this.cursorNext];
        var sprite = this.cursorSprites.length ? Math.floor(Math.random() * this.cursorSprites.length) : this._randomSprite();

        this.cursorNext = (this.cursorNext + 1) % this.cursorFlakes.length;

        f.alive = true;
        f.x = x + rand(-5, 5);
        f.y = y + rand(-3, 3);
        f.sprite = sprite;
        f.size = co.size > 0 ? co.size : this._flakeSize(sprite) * 0.7;
        f.speed = rand(this.minSpeed, this.maxSpeed);
        f.step = rand(0, TAU);
        f.stepSize = rand(1.2, 3);
        f.angle = rand(0, 360);
        f.spin = rand(-this.options.spin, this.options.spin);
        f.ttl = co.life;
    };

    Snowfall.prototype._pileHost = function () {
        if (!this.pileHost || !this.pileHost.parentNode) {
            var host = document.createElement('div');

            host.className = 'snowfall-piles';
            host.setAttribute('aria-hidden', 'true');
            Object.assign(host.style, {
                position: 'absolute',
                top: '0',
                left: '0',
                width: '100%',
                height: '0',
                overflowX: 'clip',
                overflowY: 'visible',
                pointerEvents: 'none'
            });
            document.body.appendChild(host);
            this.pileHost = host;
        }

        return this.pileHost;
    };

    Snowfall.prototype._buildPiles = function () {
        var o = this.options;
        var els = o.targets ? document.querySelectorAll(o.targets) : [];

        this._removePiles();

        var scrollX = global.scrollX || 0;
        var scrollY = global.scrollY || 0;
        var dpr = Math.min(global.devicePixelRatio || 1, o.maxDpr || 2);

        for (var i = 0; i < els.length; i++) {
            var el = els[i];
            var rect = el.getBoundingClientRect();
            var width = Math.round(rect.width);
            var depth = o.pileDepth;

            if (width < 2 || rect.height < 0.5) continue;
            if (depth < 2) continue;

            var cell = CELL;
            var cols = Math.max(1, Math.ceil(width / cell));
            var canvas = document.createElement('canvas');

            canvas.className = 'snowfall-pile';
            canvas.setAttribute('aria-hidden', 'true');
            canvas.width = Math.round(cols * cell * dpr);
            canvas.height = Math.round(depth * dpr);
            Object.assign(canvas.style, {
                position: 'absolute',
                left: Math.round(rect.left + scrollX) + 'px',
                top: Math.round(rect.top + scrollY - depth) + 'px',
                width: (cols * cell) + 'px',
                height: depth + 'px',
                pointerEvents: 'none',
                zIndex: String(o.zIndex - 1)
            });

            var ctx = canvas.getContext('2d');

            ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
            ctx.fillStyle = o.color;
            ctx.shadowColor = o.color;
            ctx.shadowBlur = 4;
            ctx.globalAlpha = 0.95;

            this._pileHost().appendChild(canvas);

            this.piles.push({
                el: el,
                canvas: canvas,
                ctx: ctx,
                left: rect.left + scrollX,
                top: rect.top + scrollY - depth,
                width: cols * cell,
                elWidth: width,
                cols: cols,
                cell: cell,
                depth: depth,
                heights: new Float32Array(cols),
                dirty: false
            });
        }

        this._observePiles();
    };

    Snowfall.prototype._observePiles = function () {
        var self = this;

        if (!global.ResizeObserver) {
            return;
        }

        if (!this._observer) {
            this._observer = new global.ResizeObserver(function () {
                self._layoutPiles();
            });
        }

        for (var i = 0; i < this.piles.length; i++) {
            this._observer.observe(this.piles[i].el);
        }
    };

    Snowfall.prototype._removePiles = function () {
        if (this._observer) {
            this._observer.disconnect();
        }

        for (var i = 0; i < this.piles.length; i++) {
            this.piles[i].canvas.remove();
        }

        this.piles.length = 0;
    };

    Snowfall.prototype._layoutPiles = function () {
        var scrollX = global.scrollX || 0;
        var scrollY = global.scrollY || 0;

        for (var i = 0; i < this.piles.length; i++) {
            var pile = this.piles[i];
            var rect = pile.el.getBoundingClientRect();
            var width = Math.round(rect.width);

            if (width < 2 || rect.height < 0.5) continue;

            if (width !== pile.elWidth) {
                this._buildPiles();

                return;
            }

            pile.left = rect.left + scrollX;
            pile.top = rect.top + scrollY - pile.depth;
            pile.canvas.style.left = Math.round(pile.left) + 'px';
            pile.canvas.style.top = Math.round(pile.top) + 'px';
        }
    };

    Snowfall.prototype._scroll = function () {
        var self = this;

        if (this._scrollTimer) return;

        this._scrollTimer = setTimeout(function () {
            self._scrollTimer = 0;
            self._layoutPiles();
        }, 120);
    };

    Snowfall.prototype._frame = function (now) {
        if (!this.running) return;

        if (now < this.nextFrame) {
            this.raf = requestAnimationFrame(this._frame);
            return;
        }

        this.nextFrame = now + 1000 / Math.max(1, this.options.fps || 30);

        var dt = this.last ? Math.min((now - this.last) / 1000, 0.05) : 0.016;

        this.last = now;

        this._update(dt);
        this._draw();

        this.raf = requestAnimationFrame(this._frame);
    };

    Snowfall.prototype._update = function (dt) {
        var o = this.options;
        var W = this.width;
        var H = this.height;
        var scrollY = global.scrollY || 0;
        var piles = this.piles;
        var i, j;

        for (i = 0; i < this.flakes.length; i++) {
            var f = this.flakes[i];

            f.step += f.stepSize * dt;
            f.angle += f.spin * dt;
            f.x += (Math.cos(f.step) * o.swing + o.wind) * dt;
            f.y += f.speed * dt;

            var caught = false;

            for (j = 0; j < piles.length; j++) {
                if (this._hitPile(f, piles[j], scrollY)) { caught = true; break; }
            }

            if (caught) { this._resetFlake(f); continue; }

            if (f.y > H + 24) { this._resetFlake(f); continue; }
            if (f.x < -60) f.x = W + 40;
            else if (f.x > W + 60) f.x = -40;
        }

        var pool = this.cursorFlakes;
        var co = o.cursorOptions;
        var c, hit;

        for (i = 0; i < pool.length; i++) {
            c = pool[i];

            if (!c.alive) continue;

            c.ttl -= dt;

            if (c.ttl <= 0) { c.alive = false; continue; }

            c.step += c.stepSize * dt;
            c.angle += c.spin * dt;
            c.x += (Math.cos(c.step) * o.swing * 0.6 + o.wind * 0.4) * dt;
            c.y += c.speed * dt;

            hit = false;

            if (co.piles) {
                for (j = 0; j < piles.length; j++) {
                    if (this._hitPile(c, piles[j], scrollY)) { hit = true; break; }
                }
            }

            if (hit || c.y > H + 24 || c.x < -60 || c.x > W + 60) {
                c.alive = false;
            }
        }
    };

    Snowfall.prototype._hitPile = function (f, pile, scrollY) {
        var bx = pile.left - (global.scrollX || 0);
        var by = pile.top - scrollY;
        var relY = f.y - by;

        if (f.x < bx || f.x >= bx + pile.width) return false;
        if (relY < 0 || relY > pile.depth + pile.cell * 3) return false;

        var col = clamp(Math.floor((f.x - bx) / pile.cell), 0, pile.cols - 1);

        if (relY + f.size * 0.3 < pile.depth - pile.heights[col]) return false;

        this._snow(pile, col, f);

        return true;
    };

    Snowfall.prototype._snow = function (pile, col, f) {
        var cell = pile.cell;
        var cols = pile.cols;
        var depth = pile.depth;
        var heights = pile.heights;
        var mass = clamp(f.size * 0.15, 1.4, 3.4);
        var radius = Math.round(clamp(f.size * 0.6, 7, 18) / cell);
        var i, c, k;

        for (i = -radius; i <= radius; i++) {
            c = col + i;

            if (c < 0 || c >= cols) continue;

            k = 1 - Math.abs(i) / radius;
            heights[c] = Math.min(depth, heights[c] + mass * k * k);
        }

        this._relax(pile, col, radius);
        pile.dirty = true;
    };

    Snowfall.prototype._relax = function (pile, col, radius) {
        var heights = pile.heights;
        var depth = pile.depth;
        var maxStep = pile.cell * 1.4;
        var from = Math.max(0, col - radius - 6);
        var to = Math.min(pile.cols - 1, col + radius + 6);
        var pass, c, diff, move;

        for (pass = 0; pass < 3; pass++) {
            for (c = from; c < to; c++) {
                diff = heights[c] - heights[c + 1];

                if (diff <= maxStep) continue;

                move = (diff - maxStep) / 2;
                heights[c] -= move;
                heights[c + 1] = Math.min(depth, heights[c + 1] + move);
            }
        }
    };

    Snowfall.prototype._drawPile = function (pile) {
        var ctx = pile.ctx;
        var heights = pile.heights;
        var cols = pile.cols;
        var cell = pile.cell;
        var depth = pile.depth;
        var c, h;

        ctx.clearRect(0, 0, cols * cell, depth);

        ctx.beginPath();
        ctx.moveTo(0, depth - heights[0]);

        for (c = 1; c < cols; c++) {
            h = depth - heights[c - 1];
            ctx.quadraticCurveTo((c - 1) * cell, h, (c - 0.5) * cell, (h + depth - heights[c]) / 2);
        }

        ctx.lineTo(cols * cell, depth - heights[cols - 1]);
        ctx.lineTo(cols * cell, depth);
        ctx.lineTo(0, depth);
        ctx.closePath();
        ctx.fill();

        pile.dirty = false;
    };

    Snowfall.prototype._resetFlake = function (f) {
        f.x = rand(-40, this.width + 40);
        f.y = rand(-70, -10);
        this._seed(f);
    };

    Snowfall.prototype._paint = function (f) {
        var ctx = this.ctx;
        var sprite = f.sprite >= 0 ? this.sprites[f.sprite] : null;

        if (sprite && sprite.ready) {
            ctx.save();
            ctx.translate(f.x, f.y);
            ctx.rotate(f.angle * Math.PI / 180);
            ctx.drawImage(sprite.canvas, -f.size / 2, -f.size / 2, f.size, f.size);
            ctx.restore();
        } else {
            ctx.beginPath();
            ctx.arc(f.x, f.y, f.size * 0.5, 0, TAU);
            ctx.fill();
        }
    };

    Snowfall.prototype._paintCursor = function (f) {
        var ctx = this.ctx;
        var shape = this.options.cursorOptions.shape;
        var sprite = f.sprite >= 0 ? this.cursorSprites[f.sprite] || this.sprites[f.sprite] : null;

        if (shape === 'flake' && sprite && sprite.ready) {
            ctx.save();
            ctx.translate(f.x, f.y);
            ctx.rotate(f.angle * Math.PI / 180);
            ctx.drawImage(sprite.canvas, -f.size / 2, -f.size / 2, f.size, f.size);
            ctx.restore();

            return;
        }

        var radius = f.size * 0.5;

        if (shape === 'star') {
            var inner = radius * 0.45;
            var i, angle, rad;

            ctx.save();
            ctx.translate(f.x, f.y);
            ctx.beginPath();

            for (i = 0; i < 10; i++) {
                rad = i % 2 ? inner : radius;
                angle = Math.PI / 5 * i - Math.PI / 2;
                ctx[i ? 'lineTo' : 'moveTo'](Math.cos(angle) * rad, Math.sin(angle) * rad);
            }

            ctx.closePath();
            ctx.fill();
            ctx.restore();

            return;
        }

        ctx.beginPath();
        ctx.arc(f.x, f.y, radius, 0, TAU);
        ctx.fill();
    };

    Snowfall.prototype._draw = function () {
        var ctx = this.ctx;
        var flakes = this.flakes;
        var cursor = this.cursorFlakes;
        var co = this.options.cursorOptions;
        var i;

        ctx.clearRect(0, 0, this.width, this.height);

        if (flakes.length) {
            ctx.fillStyle = this.options.color;
            ctx.globalAlpha = clamp(this.options.opacity, 0.05, 1);

            for (i = 0; i < flakes.length; i++) {
                this._paint(flakes[i]);
            }
        }

        if (this.options.cursor) {
            ctx.fillStyle = co.color || this.options.color;
            ctx.globalAlpha = clamp((this.options.opacity || 0.88) + 0.07, 0.05, 1);

            for (i = 0; i < cursor.length; i++) {
                if (cursor[i].alive) this._paintCursor(cursor[i]);
            }
        }

        ctx.globalAlpha = 1;

        for (i = 0; i < this.piles.length; i++) {
            if (this.piles[i].dirty) this._drawPile(this.piles[i]);
        }
    };

    Snowfall.prototype._resize = function () {
        if (this._resizeTimer) clearTimeout(this._resizeTimer);

        var self = this;
        var width = this.width;

        this._resizeTimer = setTimeout(function () {
            var next = global.innerWidth;

            self._sizeCanvas();

            if (next !== width) {
                self._buildPiles();
            } else {
                self._layoutPiles();
            }
        }, 150);
    };

    Snowfall.prototype.clearPiles = function () {
        for (var i = 0; i < this.piles.length; i++) {
            var pile = this.piles[i];

            pile.heights.fill(0);
            pile.dirty = false;
            pile.ctx.clearRect(0, 0, pile.width, pile.depth);
        }
    };

    Snowfall.prototype.destroy = function () {
        this.running = false;
        cancelAnimationFrame(this.raf);
        global.removeEventListener('resize', this._onResize);
        global.removeEventListener('scroll', this._onScroll);

        if (this._onMove) {
            global.removeEventListener('pointermove', this._onMove);
        }

        clearTimeout(this._resizeTimer);
        clearTimeout(this._scrollTimer);

        if (this.canvas) {
            this.canvas.remove();
        }

        this._removePiles();

        if (this.pileHost) {
            this.pileHost.remove();
            this.pileHost = null;
        }

        this.flakes.length = 0;
        this.cursorFlakes.length = 0;
    };

    global.Snowfall = Snowfall;
})(window);
