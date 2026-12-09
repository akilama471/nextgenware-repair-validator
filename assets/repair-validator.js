(function () {
	'use strict';

	var cfg = window.NexErp365RV || {};
	var i18n = cfg.i18n || {};

	function resolveStatusMeta(statusText, stageText) {
		var stage = (stageText || '').toLowerCase().trim();
		if (stage === 'ready') {
			return { step: 4, tone: 'ready' };
		}
		if (stage === 'repairing') {
			return { step: 3, tone: 'repairing' };
		}
		if (stage === 'inspecting') {
			return { step: 2, tone: 'inspecting' };
		}
		if (stage === 'received' || stage === 'recived') {
			return { step: 1, tone: 'received' };
		}

		var s = (statusText || '').toLowerCase();

		if (s.indexOf('cancel') !== -1 || s.indexOf('reject') !== -1 || s.indexOf('unrepair') !== -1) {
			return { step: 0, tone: 'cancelled' };
		}
		if (s.indexOf('finished') !== -1 || s.indexOf('ready') !== -1 || s.indexOf('complete') !== -1 || s.indexOf('done') !== -1 || s.indexOf('deliver') !== -1 || s.indexOf('collect') !== -1) {
			return { step: 4, tone: 'ready' };
		}
		if (s.indexOf('repair') !== -1 || s.indexOf('process') !== -1 || s.indexOf('progress') !== -1 || s.indexOf('fix') !== -1) {
			return { step: 3, tone: 'repairing' };
		}
		if (s.indexOf('inspect') !== -1 || s.indexOf('check') !== -1 || s.indexOf('diagnos') !== -1 || s.indexOf('hold') !== -1 || s.indexOf('wait') !== -1) {
			return { step: 2, tone: 'inspecting' };
		}
		return { step: 1, tone: 'received' };
	}

	function updateProgress(statusText, stageText) {
		var meta = resolveStatusMeta(statusText, stageText);
		var badge = document.getElementById('resStatusBadge');
		var trackerWrap = document.getElementById('smTrackerWrap');

		if (badge) {
			badge.setAttribute('data-tone', meta.tone);
		}

		if (trackerWrap) {
			trackerWrap.classList.toggle('is-cancelled', meta.tone === 'cancelled');
		}

		document.querySelectorAll('.sm-tracker-step').forEach(function (el) {
			var step = parseInt(el.getAttribute('data-step'), 10);
			el.classList.remove('active', 'completed');
			if (meta.step > 0) {
				if (step < meta.step) {
					el.classList.add('completed');
				} else if (step === meta.step) {
					el.classList.add('active');
				}
			}
		});

		document.querySelectorAll('.sm-tracker-line').forEach(function (el) {
			var line = parseInt(el.getAttribute('data-line'), 10);
			el.classList.toggle('active', meta.step > 0 && line < meta.step);
		});
	}

	function renderDetails(data) {
		var grid = document.getElementById('smDetailsGrid');
		if (!grid) {
			return;
		}
		grid.innerHTML = '';

		var fields = [
			{ key: 'device', label: i18n.labelDevice || 'Device' },
			{ key: 'customer', label: i18n.labelCustomer || 'Customer' },
			{ key: 'estimated_cost', label: i18n.labelCost || 'Est. Cost' },
			{ key: 'technician', label: i18n.labelTech || 'Technician' },
			{ key: 'updated_at', label: i18n.labelUpdated || 'Last Updated' },
			{ key: 'notes', label: i18n.labelNotes || 'Notes', full: true }
		];

		var count = 0;
		fields.forEach(function (f) {
			if (data[f.key]) {
				var item = document.createElement('div');
				item.className = 'sm-detail-item' + (f.full ? ' sm-detail-full' : '');

				var lbl = document.createElement('span');
				lbl.className = 'sm-detail-label';
				lbl.textContent = f.label;

				var val = document.createElement('span');
				val.className = 'sm-detail-val';
				val.textContent = data[f.key];

				item.appendChild(lbl);
				item.appendChild(val);
				grid.appendChild(item);
				count++;
			}
		});

		grid.style.display = count > 0 ? 'grid' : 'none';
	}

	function showError(message) {
		var msg = document.getElementById('smMessage');
		var card = document.getElementById('smResultCard');
		if (card) {
			card.style.display = 'none';
		}
		if (msg) {
			msg.className = 'sm-message error';
			msg.textContent = message;
			msg.style.display = 'block';
		}
	}

	function setLoading(isLoading) {
		var btn = document.getElementById('smSearchBtn');
		if (!btn) {
			return;
		}
		btn.disabled = isLoading;
		btn.classList.toggle('is-loading', isLoading);
	}

	function fetchViaRest(jobId) {
		if (!cfg.restUrl) {
			return Promise.reject(new Error('No REST URL'));
		}
		var sep = cfg.restUrl.indexOf('?') !== -1 ? '&' : '?';
		var url = cfg.restUrl + sep + 'job_id=' + encodeURIComponent(jobId);

		return fetch(url, {
			method: 'GET',
			headers: { 'Accept': 'application/json' }
		}).then(function (r) {
			return r.json().then(function (body) {
				if (r.ok && body && body.status) {
					return { ok: true, data: body };
				}
				return {
					ok: false,
					status: r.status,
					message: (body && body.message) ? body.message : (i18n.notFound || 'Not found.')
				};
			});
		});
	}

	function fetchViaAjax(jobId) {
		var data = new FormData();
		data.append('action', 'nexerp365_check_repair');
		data.append('nonce', cfg.nonce || '');
		data.append('job_id', jobId);

		return fetch(cfg.ajaxUrl, { method: 'POST', body: data })
			.then(function (r) { return r.json(); })
			.then(function (res) {
				if (res && res.success && res.data) {
					return { ok: true, data: res.data };
				}
				return {
					ok: false,
					message: (res && res.data && res.data.message) ? res.data.message : (i18n.notFound || 'Not found.')
				};
			});
	}

	function checkRepairStatus() {
		var input = document.getElementById('smJobNumber');
		var msg = document.getElementById('smMessage');
		var card = document.getElementById('smResultCard');
		if (!input) {
			return;
		}

		var jobId = (input.value || '').trim();
		if (msg) {
			msg.style.display = 'none';
		}

		if (!jobId) {
			showError(i18n.emptyJob || 'Please enter a Job Number.');
			return;
		}

		setLoading(true);

		fetchViaRest(jobId)
			.catch(function () {
				return fetchViaAjax(jobId);
			})
			.then(function (result) {
				if (result.ok && result.data) {
					document.getElementById('resJobNo').textContent = result.data.job_id;
					document.getElementById('resStatusBadge').textContent = result.data.status;
					updateProgress(result.data.status, result.data.stage || '');
					renderDetails(result.data);
					if (card) {
						card.style.display = 'block';
					}
				} else {
					showError(result.message || i18n.notFound || 'Repair job not found');
				}
			})
			.catch(function () {
				showError(i18n.networkError || 'Connection error.');
			})
			.finally(function () {
				setLoading(false);
			});
	}

	function extractJobIdFromQr(rawValue) {
		var text = (rawValue || '').trim();
		if (!text) {
			return '';
		}
		try {
			var parsed = new URL(text);
			var qJob = parsed.searchParams.get('job_id') || parsed.searchParams.get('job') || parsed.searchParams.get('id');
			if (qJob) {
				return qJob.trim();
			}
		} catch (e) {
			// Not a URL; treat as raw Job ID if valid.
		}
		return text;
	}

	function initQrScanner() {
		var scanBtn = document.getElementById('smQrScanBtn');
		var dialog = document.getElementById('smQrDialog');
		var closeBtn = document.getElementById('smQrCloseBtn');
		var video = document.getElementById('smQrVideo');
		var statusEl = document.getElementById('smQrStatus');
		var input = document.getElementById('smJobNumber');

		if (!cfg.qrEnabled || !scanBtn || !dialog || !video) {
			return;
		}

		if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
			return;
		}

		scanBtn.style.display = 'inline-flex';

		var stream = null;
		var rafId = null;

		function stopScanner() {
			if (rafId) {
				cancelAnimationFrame(rafId);
				rafId = null;
			}
			if (stream) {
				stream.getTracks().forEach(function (t) { t.stop(); });
				stream = null;
			}
			video.srcObject = null;
			if (dialog.open) {
				dialog.close();
			}
		}

		scanBtn.addEventListener('click', function () {
			if (!('BarcodeDetector' in window)) {
				showError(i18n.qrUnsupported || 'QR camera scanning is not supported in this browser.');
				return;
			}

			var detector = new window.BarcodeDetector({ formats: ['qr_code'] });
			statusEl.textContent = i18n.qrScanning || 'Point camera at QR code...';
			dialog.showModal();

			navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } })
				.then(function (mediaStream) {
					stream = mediaStream;
					video.srcObject = mediaStream;
					return video.play();
				})
				.then(function () {
					function tick() {
						if (!dialog.open) {
							return;
						}
						if (video.readyState >= 2) {
							detector.detect(video).then(function (codes) {
								if (codes && codes.length > 0) {
									var extracted = extractJobIdFromQr(codes[0].rawValue);
									if (extracted && input) {
										input.value = extracted;
										stopScanner();
										checkRepairStatus();
										return;
									}
								}
								rafId = requestAnimationFrame(tick);
							}).catch(function () {
								rafId = requestAnimationFrame(tick);
							});
						} else {
							rafId = requestAnimationFrame(tick);
						}
					}
					rafId = requestAnimationFrame(tick);
				})
				.catch(function () {
					stopScanner();
					showError(i18n.qrCameraDenied || 'Unable to access camera.');
				});
		});

		if (closeBtn) {
			closeBtn.addEventListener('click', stopScanner);
		}
		dialog.addEventListener('cancel', stopScanner);
		dialog.addEventListener('click', function (e) {
			if (e.target === dialog) {
				stopScanner();
			}
		});
	}

	document.addEventListener('DOMContentLoaded', function () {
		var input = document.getElementById('smJobNumber');
		var btn = document.getElementById('smSearchBtn');

		if (btn) {
			btn.addEventListener('click', checkRepairStatus);
		}

		if (input) {
			input.addEventListener('keydown', function (e) {
				if (e.key === 'Enter') {
					e.preventDefault();
					checkRepairStatus();
				}
			});
		}

		initQrScanner();

		var params = new URLSearchParams(window.location.search);
		var qrJob = params.get('job_id') || params.get('job') || params.get('id');
		if (qrJob && input) {
			input.value = qrJob.trim();
			checkRepairStatus();
		}
	});
})();
