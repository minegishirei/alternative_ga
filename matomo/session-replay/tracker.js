(function () {
    function initialize() {
        if (!window.Matomo || typeof window.Matomo.on !== 'function') {
            return;
        }

        window.Matomo.on('TrackerSetup', function (tracker) {
            tracker.enableSessionReplay = function () {
                if (tracker.sessionReplayStarted || !navigator.sendBeacon) {
                    return;
                }

                var trackerUrl = tracker.getTrackerUrl();
                var root = trackerUrl.replace(/matomo\.php(?:\?.*)?$/, '');
                var script = document.createElement('script');
                tracker.sessionReplayStarted = true;
                script.src = root + 'plugins/SessionReplay/assets/recorder.js';
                script.onload = function () {
                    if (window.SessionReplayRecorder) {
                        startRecording(tracker, root);
                    }
                };
                script.onerror = function () {
                    tracker.sessionReplayStarted = false;
                };
                document.head.appendChild(script);
            };
        });
    }

    function createSessionId() {
        var bytes = new Uint8Array(16);
        window.crypto.getRandomValues(bytes);
        return Array.prototype.map.call(bytes, function (byte) {
            return byte.toString(16).padStart(2, '0');
        }).join('');
    }

    function startRecording(tracker, root) {
        var storageKey = 'matomo-session-replay-' + tracker.getSiteId();
        var sessionId = sessionStorage.getItem(storageKey);
        if (!sessionId || !/^[a-f0-9]{32}$/.test(sessionId)) {
            sessionId = createSessionId();
            sessionStorage.setItem(storageKey, sessionId);
        }

        var endpoint = root + 'index.php?module=SessionReplay&action=record';
        var pagePath = window.location.pathname.slice(0, 2048);
        var chunkIndex = 0;
        var events = [];
        var stopRecording = window.SessionReplayRecorder({
            emit: function (event) {
                events.push(event);
            },
            maskAllInputs: true,
            maskTextSelector: '.session-replay-mask',
            blockSelector: '.session-replay-block',
            ignoreSelector: '.session-replay-ignore',
            recordCanvas: false,
            checkoutEveryNms: 15000
        });

        function sendEvents(batch) {
            if (!batch.length || chunkIndex >= 60) {
                return;
            }
            var body = JSON.stringify({
                siteId: tracker.getSiteId(),
                sessionId: sessionId,
                chunkIndex: chunkIndex,
                pagePath: pagePath,
                events: batch
            });
            if (body.length > 60000) {
                if (batch.length > 1) {
                    var middle = Math.floor(batch.length / 2);
                    sendEvents(batch.slice(0, middle));
                    sendEvents(batch.slice(middle));
                }
                return;
            }
            if (navigator.sendBeacon(endpoint, body)) {
                chunkIndex += 1;
            }
        }

        function flush() {
            var pending = events;
            events = [];
            sendEvents(pending);
        }

        var flushTimer = window.setInterval(flush, 5000);
        var maxDurationTimer = window.setTimeout(function () {
            window.clearInterval(flushTimer);
            flush();
            stopRecording();
        }, 300000);

        window.addEventListener('pagehide', function () {
            window.clearInterval(flushTimer);
            window.clearTimeout(maxDurationTimer);
            flush();
            stopRecording();
        }, { once: true });
    }

    if (typeof window.Matomo === 'object') {
        initialize();
    } else {
        window.matomoPluginAsyncInit = window.matomoPluginAsyncInit || [];
        window.matomoPluginAsyncInit.push(initialize);
    }
})();
