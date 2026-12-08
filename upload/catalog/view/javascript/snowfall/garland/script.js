(function (global) {
    'use strict';

    var STEPS = ['bounce', 'bounce1', 'bounce2', 'bounce3'];
    var ROW_NOTES = [0, 9, 18, 27, 0, 9, 18];
    var NOTE_BALLS = 9;
    var DECOR_BALLS = 6;
    var KEY_ROWS = [
        [49, 50, 51, 52, 53, 54, 55, 56, 57, 48, 189, 187, 81, 87, 69, 82, 84, 89, 85, 73, 79, 80, 219, 221, 65, 83, 68, 70, 71, 72, 74, 75, 76, 186, 222, 220],
        [90, 88, 67, 86, 66, 78, 77, 188, 190, 191]
    ];

    function NewYear(options) {
        var o = this.options = options || {};
        var self = this;
        var holder;

        if (typeof document === 'undefined') {
            return;
        }

        if (!o.mobile && global.matchMedia && !global.matchMedia('(min-width: 992px)').matches) {
            return;
        }

        holder = document.querySelector('.b-page_newyear .b-page__content');

        if (!holder) {
            document.body.insertAdjacentHTML('afterbegin', '<div class="b-page_newyear"><div class="b-page__content"></div></div>');

            holder = document.querySelector('.b-page_newyear .b-page__content');
        }

        if (!holder) {
            return;
        }

        this.base = o.base || 'catalog/view/javascript/snowfall/garland/';
        this.volume = typeof o.volume === 'number' ? Math.max(0, Math.min(1, o.volume)) : 0.6;
        this.holder = holder;
        this.buffers = [];
        this.loading = [];
        this.voices = new WeakMap();
        this.context = null;
        this.unlocked = false;
        this.hoverBall = null;
        this.hoverNote = null;
        this.keyNotes = {};
        this.soundOn = o.sound !== false;
        this.keyboard = !!o.keyboard;
        this.calm = !!o.reducedMotion && !!global.matchMedia && global.matchMedia('(prefers-reduced-motion: reduce)').matches;

        KEY_ROWS.forEach(function (row) {
            row.forEach(function (code, note) {
                self.keyNotes[code] = note;
            });
        });

        holder.innerHTML = this._buildHtml();

        holder.addEventListener('mouseover', function (event) {
            self._onOver(event);
        });

        holder.addEventListener('mouseout', function (event) {
            self._onOut(event);
        });

        ['pointerdown', 'touchstart'].forEach(function (name) {
            document.addEventListener(name, function () {
                self._unlock(true);
            }, { passive: true });
        });

        if (this.keyboard) {
            document.addEventListener('keydown', function (event) {
                self._onKey(event);
            });
        }
    }

    NewYear.prototype._buildHtml = function () {
        var html = '';

        ROW_NOTES.forEach(function (first, row) {
            var n;

            html += '<div class="b-head-decor__inner b-head-decor__inner_n' + (row + 1) + '">';

            for (n = 0; n < NOTE_BALLS; n++) {
                html += NewYear.ballHtml('b-ball_n' + (n + 1) + ' b-ball_bounce', first + n);
            }

            for (n = 0; n < DECOR_BALLS; n++) {
                html += NewYear.ballHtml('b-ball_i' + (n + 1), null);
            }

            html += '</div>';
        });

        var variant = this.options.balls === 'classic' ? ' b-head-decor_classic' : '';

        return '<div class="b-head-decor' + variant + '">' + html + '</div>';
    };

    NewYear.ballHtml = function (className, note) {
        var attr = note === null ? '' : ' data-note="' + note + '"';

        return '<div class="b-ball ' + className + '"' + attr + '><div class="b-ball__right"></div><div class="b-ball__i"></div></div>';
    };

    NewYear.prototype._loadSound = function (index) {
        var self = this;
        var request;

        if (this.buffers[index] || this.loading[index] || !this.context) {
            return;
        }

        this.loading[index] = true;

        request = new XMLHttpRequest();
        request.open('GET', this.base + 'audio/sound' + (index + 1) + '.mp3', true);
        request.responseType = 'arraybuffer';
        request.onload = function () {
            if (request.status !== 200) {
                self.loading[index] = false;

                return;
            }

            self.context.decodeAudioData(request.response, function (decoded) {
                var voice;

                self.buffers[index] = decoded;
                self.loading[index] = false;

                if (self.hoverNote === index && self.hoverBall) {
                    voice = self._playNote(index);

                    if (voice) {
                        self.voices.set(self.hoverBall, voice);
                    }
                }
            }, function () {
                self.loading[index] = false;
            });
        };
        request.onerror = function () {
            self.loading[index] = false;
        };
        request.send();
    };

    NewYear.prototype._unlock = function (playHover) {
        var AudioContextClass = global.AudioContext || global.webkitAudioContext;
        var resumed;

        if (!AudioContextClass) {
            return false;
        }

        if (!this.context) {
            this.context = new AudioContextClass();
        }

        if (this.context.state === 'suspended') {
            resumed = this.context.resume();

            if (resumed && resumed.catch) {
                resumed.catch(function () {});
            }
        }

        this.unlocked = true;

        if (playHover && this.hoverNote !== null) {
            this._playNote(this.hoverNote);
        }

        return true;
    };

    NewYear.prototype._audioAllowed = function () {
        var nav = global.navigator;

        if (!nav) {
            return false;
        }

        if (typeof nav.getAutoplayPolicy === 'function') {
            try {
                return nav.getAutoplayPolicy('audiocontext') === 'allowed';
            } catch (e) {
                return false;
            }
        }

        return !!(nav.userActivation && nav.userActivation.hasBeenActive);
    };

    NewYear.prototype._playNote = function (index) {
        var voice;

        if (!this.soundOn || !this.context) {
            return null;
        }

        if (!this.buffers[index]) {

            this._loadSound(index);

            return null;
        }

        voice = {
            gain: this.context.createGain(),
            source: this.context.createBufferSource()
        };
        voice.source.buffer = this.buffers[index];
        voice.source.connect(voice.gain);
        voice.gain.connect(this.context.destination);
        voice.gain.gain.setValueAtTime(this.volume, this.context.currentTime);
        voice.source.start(this.context.currentTime);

        return voice;
    };

    NewYear.prototype._stopVoice = function (voice) {
        var end = this.context.currentTime + 0.6;

        voice.gain.gain.setTargetAtTime(0.0001, this.context.currentTime, 0.15);
        voice.source.stop(end);
    };

    NewYear.prototype._bounce = function (element) {
        var step = 0;

        if (this.calm) {
            return;
        }

        function next() {
            setTimeout(function () {
                element.classList.remove(STEPS[step]);
                step++;

                if (step < STEPS.length) {
                    element.classList.add(STEPS[step]);
                    next();
                }
            }, 300);
        }

        element.classList.add(STEPS[0]);
        next();
    };

    NewYear.prototype._startBounce = function (element) {
        var busy = STEPS.some(function (name) {
            return element.classList.contains(name);
        });

        if (!busy) {
            this._bounce(element);
        }
    };

    NewYear.prototype._onOver = function (event) {
        var ball = event.target.closest('.b-ball_bounce');
        var right = event.target.closest('.b-ball__right');
        var note, voice;

        if (ball && !ball.contains(event.relatedTarget)) {
            note = parseInt(ball.dataset.note, 10);
            this.hoverBall = ball;
            this.hoverNote = note;

            if (!this.context && this._audioAllowed()) {
                this._unlock(false);
            }

            voice = this._playNote(note);

            if (voice) {
                this.voices.set(ball, voice);
            }

            this._startBounce(ball);
        }

        if (right && !right.contains(event.relatedTarget)) {
            this._startBounce(right);
        }
    };

    NewYear.prototype._onOut = function (event) {
        var ball = event.target.closest('.b-ball_bounce');
        var voice = ball ? this.voices.get(ball) : null;

        if (ball && !ball.contains(event.relatedTarget)) {
            if (this.hoverBall === ball) {
                this.hoverBall = null;
                this.hoverNote = null;
            }
        }

        if (voice && !ball.contains(event.relatedTarget)) {
            this._stopVoice(voice);
            this.voices.delete(ball);
        }
    };

    NewYear.prototype._onKey = function (event) {
        var code = event.which || event.keyCode;
        var note = this.keyNotes[code];
        var balls, i;

        if (note === undefined || event.repeat || event.ctrlKey || event.altKey || event.metaKey || this._isTyping(event.target)) {
            return;
        }

        this._unlock(false);
        this._playNote(note);

        balls = this.holder.querySelectorAll('[data-note="' + note + '"]');

        for (i = 0; i < balls.length; i++) {
            this._startBounce(balls[i]);
        }
    };

    NewYear.prototype._isTyping = function (target) {
        return !!target && (target.isContentEditable || /^(INPUT|TEXTAREA|SELECT)$/.test(target.tagName));
    };

    NewYear.prototype.destroy = function () {
        var page = document.querySelector('.b-page_newyear');

        if (page) {
            page.remove();
        }
    };

    global.NewYear = NewYear;
})(window);
