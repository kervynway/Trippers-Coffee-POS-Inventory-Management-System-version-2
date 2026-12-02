/* Dashboard charts and live refresh. No external chart dependency. */
(() => {
    'use strict';

    const payloadNode = document.getElementById('dashboard-payload');
    if (!payloadNode) {
        return;
    }

    let state;
    try {
        state = JSON.parse(payloadNode.textContent);
    } catch (error) {
        return;
    }

    if (!state || !state.chart) {
        return;
    }

    const GOLD = '#e0b45c';
    const ARROW = { down: '↓', flat: '→', up: '↑' };
    let requestToken = 0;
    let hoverIndex = -1;

    const money = (value) => '₱' + Number(value || 0).toLocaleString('en-US', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });

    const compactMoney = (value) => {
        if (value >= 1000000) return '₱' + (value / 1000000).toFixed(1) + 'm';
        if (value >= 1000) return '₱' + (value / 1000).toFixed(value >= 10000 ? 0 : 1) + 'k';
        return '₱' + Math.round(value);
    };

    const niceStep = (raw) => {
        if (!isFinite(raw) || raw <= 0) return 1;
        const exponent = Math.floor(Math.log10(raw));
        const base = Math.pow(10, exponent);
        const fraction = raw / base;
        const nice = fraction <= 1 ? 1 : fraction <= 2 ? 2 : fraction <= 5 ? 5 : 10;
        return nice * base;
    };

    const node = (tag, className, text) => {
        const element = document.createElement(tag);
        if (className) element.className = className;
        if (text !== undefined && text !== null) element.textContent = String(text);
        return element;
    };

    const setText = (selector, text) => {
        const element = document.querySelector(selector);
        if (element) element.textContent = String(text);
    };

    const prepareCanvas = (canvas) => {
        const bounds = canvas.getBoundingClientRect();
        const ratio = window.devicePixelRatio || 1;
        const width = Math.max(1, bounds.width);
        const height = Math.max(1, bounds.height);
        canvas.width = Math.round(width * ratio);
        canvas.height = Math.round(height * ratio);
        const ctx = canvas.getContext('2d');
        ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
        ctx.clearRect(0, 0, width, height);
        return { ctx, width, height };
    };

    function renderCards(data) {
        setText('[data-field="salesText"]', data.salesText);
        setText('[data-field="totalOrdersText"]', data.totalOrdersText);
        setText('[data-field="completedText"]', data.completedText);
        setText('[data-field="completionNote"]', data.completionRate + '% of orders completed');
        setText('[data-field="statusTotal"]', data.statusTotal);

        const lowStockCount = document.querySelector('[data-field="lowStockCount"]');
        if (lowStockCount) {
            lowStockCount.textContent = String(data.lowStockCount);
            lowStockCount.classList.toggle('text-warn', data.lowStockCount > 0);
        }

        document.querySelectorAll('[data-field="comparisonLabel"]').forEach((element) => {
            element.textContent = data.comparisonLabel;
        });
        document.querySelectorAll('[data-period-caption]').forEach((element) => {
            element.textContent = data.periodLabel.toLowerCase();
        });

        [['sales', data.salesTrend], ['orders', data.ordersTrend]].forEach(([key, trend]) => {
            const element = document.querySelector('[data-trend="' + key + '"]');
            if (!element) return;
            element.className = 'dash-trend trend-' + trend.direction;
            const arrow = element.querySelector('[data-trend-arrow]');
            const label = element.querySelector('[data-trend-label]');
            if (arrow) arrow.textContent = ARROW[trend.direction] || '↑';
            if (label) label.textContent = trend.label;
        });
    }

    function renderLegend(data) {
        const list = document.querySelector('[data-field="statusLegend"]');
        if (!list) return;

        list.replaceChildren(...data.statuses.map((status) => {
            const item = node('li');
            const dot = node('span', 'dash-legend-dot');
            dot.style.backgroundColor = status.color;
            item.append(
                dot,
                node('span', 'dash-legend-label', status.label),
                node('strong', '', status.value)
            );
            return item;
        }));
    }

    function renderTopDrinks(data) {
        const container = document.querySelector('[data-field="topDrinks"]');
        if (!container) return;

        if (!data.topDrinks.length) {
            container.replaceChildren(node('div', 'dash-empty', 'No completed sales in this period yet.'));
            return;
        }

        const feature = data.topDrinks[0];
        const featured = node('div', 'dash-feature-drink');
        if (feature.imageUrl) {
            const image = node('img', 'dash-drink-img');
            image.src = feature.imageUrl;
            image.alt = feature.name;
            image.loading = 'lazy';
            featured.append(image);
        } else {
            const placeholder = node('span', 'dash-drink-img dash-drink-placeholder');
            placeholder.setAttribute('aria-hidden', 'true');
            placeholder.textContent = '☕';
            featured.append(placeholder);
        }

        const info = node('div', 'dash-feature-info');
        info.append(
            node('span', 'dash-rank', '#1 BEST SELLER'),
            node('strong', 'dash-drink-name', feature.name),
            node('span', 'dash-drink-meta', feature.qty + ' sold · ' + feature.revenueText)
        );
        featured.append(info);

        const parts = [featured];
        if (data.topDrinks.length > 1) {
            const list = node('ul', 'dash-drink-list');
            data.topDrinks.slice(1).forEach((drink, index) => {
                const item = node('li');
                item.append(
                    node('span', 'dash-rank-small', '#' + (index + 2)),
                    node('span', 'dash-drink-name', drink.name),
                    node('span', 'dash-drink-meta', drink.qty + ' · ' + drink.revenueText)
                );
                list.append(item);
            });
            parts.push(list);
        }

        container.replaceChildren(...parts);
    }

    function renderLowStock(data) {
        const container = document.querySelector('[data-field="lowStock"]');
        if (!container) return;

        if (!data.lowStock.length) {
            container.replaceChildren(node('div', 'dash-empty', 'All ingredients are above their threshold.'));
            return;
        }

        const list = node('ul', 'dash-stock-list');
        data.lowStock.forEach((row) => {
            const item = node('li', 'dash-stock-row');
            const info = node('div', 'dash-stock-info');
            info.append(
                node('strong', '', row.name),
                node('span', '', 'Minimum ' + row.thresholdText)
            );
            item.append(
                node('span', 'dash-stock-icon' + (row.critical ? ' critical' : ''), '!'),
                info,
                node('span', 'dash-stock-qty' + (row.critical ? ' critical' : ''), row.remainingText)
            );
            list.append(item);
        });

        container.replaceChildren(list);
    }

    const salesPoints = [];

    function drawSales() {
        const canvas = document.getElementById('salesChart');
        if (!canvas) return;

        const { ctx, width, height } = prepareCanvas(canvas);
        const values = state.chart.values.map(Number);
        const labels = state.chart.labels;
        const fullLabels = state.chart.fullLabels;
        const pad = { left: 62, right: 14, top: 18, bottom: 34 };
        const plotWidth = Math.max(1, width - pad.left - pad.right);
        const plotHeight = Math.max(1, height - pad.top - pad.bottom);
        const baseline = pad.top + plotHeight;

        const maxValue = Math.max(1, ...values);
        const step = niceStep(maxValue / 4);
        const axisMax = Math.max(step, Math.ceil(maxValue / step) * step);
        const lines = Math.round(axisMax / step);

        ctx.font = '11px "Segoe UI", Roboto, sans-serif';
        ctx.textAlign = 'right';
        ctx.textBaseline = 'middle';
        for (let i = 0; i <= lines; i++) {
            const y = baseline - (i / lines) * plotHeight;
            ctx.beginPath();
            ctx.moveTo(pad.left, y + 0.5);
            ctx.lineTo(width - pad.right, y + 0.5);
            ctx.strokeStyle = 'rgba(247, 236, 218, 0.09)';
            ctx.lineWidth = 1;
            ctx.stroke();
            ctx.fillStyle = 'rgba(185, 165, 142, 0.95)';
            ctx.fillText(compactMoney(i * step), pad.left - 10, y);
        }

        salesPoints.length = 0;
        values.forEach((value, index) => {
            const x = values.length === 1
                ? pad.left + plotWidth / 2
                : pad.left + (index / (values.length - 1)) * plotWidth;
            const y = baseline - (Math.min(value, axisMax) / axisMax) * plotHeight;
            salesPoints.push({ x, y, value, label: labels[index], full: fullLabels[index] });
        });

        if (salesPoints.length) {
            const fill = ctx.createLinearGradient(0, pad.top, 0, baseline);
            fill.addColorStop(0, 'rgba(224, 180, 92, 0.28)');
            fill.addColorStop(1, 'rgba(224, 180, 92, 0)');
            ctx.beginPath();
            ctx.moveTo(salesPoints[0].x, baseline);
            salesPoints.forEach((point) => ctx.lineTo(point.x, point.y));
            ctx.lineTo(salesPoints[salesPoints.length - 1].x, baseline);
            ctx.closePath();
            ctx.fillStyle = fill;
            ctx.fill();

            ctx.beginPath();
            salesPoints.forEach((point, index) => {
                if (index === 0) ctx.moveTo(point.x, point.y);
                else ctx.lineTo(point.x, point.y);
            });
            ctx.strokeStyle = GOLD;
            ctx.lineWidth = 2.5;
            ctx.lineJoin = 'round';
            ctx.stroke();

            salesPoints.forEach((point, index) => {
                ctx.beginPath();
                ctx.arc(point.x, point.y, index === hoverIndex ? 5.5 : 3, 0, Math.PI * 2);
                ctx.fillStyle = index === hoverIndex ? GOLD : '#2a1c13';
                ctx.fill();
                ctx.lineWidth = 2;
                ctx.strokeStyle = GOLD;
                ctx.stroke();
            });
        }

        if (hoverIndex >= 0 && hoverIndex < salesPoints.length) {
            const point = salesPoints[hoverIndex];
            ctx.beginPath();
            ctx.setLineDash([4, 4]);
            ctx.moveTo(point.x, pad.top);
            ctx.lineTo(point.x, baseline);
            ctx.strokeStyle = 'rgba(224, 180, 92, 0.45)';
            ctx.lineWidth = 1;
            ctx.stroke();
            ctx.setLineDash([]);
        }

        ctx.font = '10px "Segoe UI", Roboto, sans-serif';
        ctx.fillStyle = 'rgba(185, 165, 142, 0.95)';
        ctx.textAlign = 'center';
        ctx.textBaseline = 'top';
        const maxLabels = Math.max(2, Math.floor(plotWidth / 62));
        const skip = Math.max(1, Math.ceil(salesPoints.length / maxLabels));
        salesPoints.forEach((point, index) => {
            if (index % skip === 0 || index === salesPoints.length - 1) {
                ctx.fillText(point.label, point.x, baseline + 11);
            }
        });
    }

    function showSalesTooltip(index) {
        const tooltip = document.getElementById('salesTooltip');
        const canvas = document.getElementById('salesChart');
        if (!tooltip || !canvas || index < 0 || index >= salesPoints.length) {
            if (tooltip) tooltip.hidden = true;
            return;
        }

        const point = salesPoints[index];
        tooltip.replaceChildren(
            node('span', 'dash-tooltip-label', point.full || point.label),
            node('strong', 'dash-tooltip-value', money(point.value))
        );
        tooltip.hidden = false;
        const width = canvas.getBoundingClientRect().width;
        tooltip.style.left = Math.min(Math.max(point.x, 70), Math.max(70, width - 70)) + 'px';
        tooltip.style.top = Math.max(4, point.y - 58) + 'px';
    }

    function drawDonut() {
        const canvas = document.getElementById('statusChart');
        if (!canvas) return;

        const { ctx, width, height } = prepareCanvas(canvas);
        const centerX = width / 2;
        const centerY = height / 2;
        const radius = Math.min(width, height) / 2 - 14;

        ctx.lineWidth = 24;
        ctx.lineCap = 'butt';
        const total = Number(state.statusTotal) || 0;
        const segments = state.statuses.filter((status) => Number(status.value) > 0);

        if (!total || !segments.length) {
            ctx.beginPath();
            ctx.arc(centerX, centerY, radius, 0, Math.PI * 2);
            ctx.strokeStyle = 'rgba(247, 236, 218, 0.1)';
            ctx.stroke();
            return;
        }

        let start = -Math.PI / 2;
        segments.forEach((status) => {
            const sweep = (Number(status.value) / total) * Math.PI * 2;
            ctx.beginPath();
            ctx.arc(centerX, centerY, radius, start + 0.02, start + sweep - 0.02);
            ctx.strokeStyle = status.color;
            ctx.stroke();
            start += sweep;
        });
    }

    function renderAll() {
        renderCards(state);
        renderLegend(state);
        renderTopDrinks(state);
        renderLowStock(state);
        drawSales();
        drawDonut();
    }

    const entranceTargets = [
        ...document.querySelectorAll('.dash-welcome'),
        ...document.querySelectorAll('.dash-stat'),
        ...document.querySelectorAll('.dash-analytics .dash-card'),
        ...document.querySelectorAll('.dash-bottom .dash-card'),
    ];
    const entranceDelays = [0, 80, 140, 200, 260, 320, 380, 440, 500];

    function playEntrance() {
        entranceTargets.forEach((element, index) => {
            element.style.setProperty('--dash-delay', (entranceDelays[index] ?? 500) + 'ms');
            element.classList.remove('dash-enter');
        });
        void document.body.offsetWidth;
        entranceTargets.forEach((element) => element.classList.add('dash-enter'));
    }

    function bindPeriods() {
        document.querySelectorAll('[data-period]').forEach((button) => {
            button.addEventListener('click', (event) => {
                event.preventDefault();
                const period = button.dataset.period;
                if (!period || period === state.period) return;

                document.querySelectorAll('[data-period]').forEach((other) => {
                    const active = other === button;
                    other.classList.toggle('active', active);
                    other.setAttribute('aria-pressed', active ? 'true' : 'false');
                });

                try {
                    window.history.replaceState(null, '', '?period=' + encodeURIComponent(period));
                } catch (error) {}

                refresh(period, true);
            });
        });
    }

    async function refresh(period, animate = false) {
        const token = ++requestToken;
        try {
            const base = window.TRIPPERS_BASE || '';
            const response = await fetch(base + 'dashboard/data?period=' + encodeURIComponent(period), {
                headers: { Accept: 'application/json' },
            });
            if (!response.ok || token !== requestToken) return;
            const next = await response.json();
            if (token !== requestToken || !next || !next.chart) return;
            state = next;
            hoverIndex = -1;
            renderAll();
            if (animate) playEntrance();
        } catch (error) {
            // Keep the last known good data if a refresh fails.
        }
    }

    const dateNode = document.querySelector('[data-dash-date]');
    const timeNode = document.querySelector('[data-dash-time]');
    const dateFormatter = new Intl.DateTimeFormat('en-US', {
        timeZone: 'Asia/Manila', weekday: 'long', month: 'long', day: 'numeric', year: 'numeric',
    });
    const timeFormatter = new Intl.DateTimeFormat('en-US', {
        timeZone: 'Asia/Manila', hour: 'numeric', minute: '2-digit', hour12: true,
    });
    const tick = () => {
        const now = new Date();
        if (dateNode) dateNode.textContent = dateFormatter.format(now);
        if (timeNode) timeNode.textContent = timeFormatter.format(now) + ' PHT';
    };

    const salesCanvas = document.getElementById('salesChart');
    if (salesCanvas) {
        salesCanvas.addEventListener('mousemove', (event) => {
            const bounds = salesCanvas.getBoundingClientRect();
            const x = event.clientX - bounds.left;
            let nearest = -1;
            let distance = Infinity;
            salesPoints.forEach((point, index) => {
                const delta = Math.abs(point.x - x);
                if (delta < distance) {
                    distance = delta;
                    nearest = index;
                }
            });
            if (distance > 26) nearest = -1;
            if (nearest !== hoverIndex) {
                hoverIndex = nearest;
                drawSales();
            }
            showSalesTooltip(hoverIndex);
        });
        salesCanvas.addEventListener('mouseleave', () => {
            hoverIndex = -1;
            const tooltip = document.getElementById('salesTooltip');
            if (tooltip) tooltip.hidden = true;
            drawSales();
        });
    }

    let resizeFrame = null;
    window.addEventListener('resize', () => {
        if (resizeFrame) window.cancelAnimationFrame(resizeFrame);
        resizeFrame = window.requestAnimationFrame(() => {
            drawSales();
            drawDonut();
        });
    });

    renderAll();
    playEntrance();
    tick();
    window.setInterval(tick, 1000);
    bindPeriods();
    window.setInterval(() => {
        if (!document.hidden) refresh(state.period);
    }, 30000);
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) refresh(state.period);
    });
})();
