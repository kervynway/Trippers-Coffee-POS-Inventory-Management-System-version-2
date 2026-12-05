/* Reports charts and live refresh. Uses the native canvas API only. */
(() => {
    'use strict';

    const payloadNode = document.getElementById('reports-payload');
    if (!payloadNode) {
        return;
    }

    let state;
    try {
        state = JSON.parse(payloadNode.textContent);
    } catch (error) {
        return;
    }

    if (!state || !state.salesChart) {
        return;
    }

    let requestToken = 0;
    let chartAnimationFrame = null;
    let chartAnimationTimer = null;
    let chartProgress = 1;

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

    const drawEmpty = (ctx, width, height, message) => {
        ctx.font = '12px "Segoe UI", Roboto, sans-serif';
        ctx.fillStyle = getComputedStyle(document.querySelector('.reports-page'))
            .getPropertyValue('--report-chart-axis').trim();
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillText(message, width / 2, height / 2);
    };

    const showTooltip = (id, canvas, x, y, label, value) => {
        const tooltip = document.getElementById(id);
        if (!tooltip) return;
        tooltip.replaceChildren(
            node('span', 'report-tooltip-label', label),
            node('strong', 'report-tooltip-value', value)
        );
        tooltip.hidden = false;
        const width = canvas.getBoundingClientRect().width;
        tooltip.style.left = Math.min(Math.max(x, 70), Math.max(70, width - 70)) + 'px';
        tooltip.style.top = Math.max(4, y - 58) + 'px';
    };

    const hideTooltip = (id) => {
        const tooltip = document.getElementById(id);
        if (tooltip) tooltip.hidden = true;
    };

    function renderStatusLegend() {
        const list = document.querySelector('[data-field="statusLegend"]');
        if (!list) return;

        list.replaceChildren(...state.statuses.map((status) => {
            const item = node('li');
            const dot = node('span', 'report-dot');
            dot.style.backgroundColor = status.color;
            item.append(dot, node('span', 'report-legend-label', status.label), node('strong', '', status.value));
            return item;
        }));
        setText('[data-field="statusTotal"]', state.statusTotal);
    }

    function renderCategoryLegend() {
        const list = document.querySelector('[data-field="categoryLegend"]');
        if (!list) return;

        if (!state.categories.length) {
            list.replaceChildren(node('li', 'report-empty-inline', 'No revenue recorded in this range.'));
        } else {
            list.replaceChildren(...state.categories.map((category) => {
                const item = node('li');
                const dot = node('span', 'report-dot');
                dot.style.backgroundColor = category.color;
                item.append(
                    dot,
                    node('span', 'report-legend-label', category.name),
                    node('strong', '', category.revenueText),
                    node('span', 'report-percent', category.percent + '%')
                );
                return item;
            }));
        }
        setText('[data-field="categoryCount"]', state.categories.length);
    }

    const salesPoints = [];
    let salesHover = -1;

    function drawSalesTrend(progress = chartProgress) {
        const canvas = document.getElementById('salesTrendChart');
        if (!canvas) return;

        const { ctx, width, height } = prepareCanvas(canvas);
        const theme = getComputedStyle(document.querySelector('.reports-page'));
        const chartGrid = theme.getPropertyValue('--report-chart-grid').trim();
        const chartAxis = theme.getPropertyValue('--report-chart-axis').trim();
        const chartFill = theme.getPropertyValue('--report-chart-fill').trim();
        const chartFillEnd = theme.getPropertyValue('--report-chart-fill-end').trim();
        const chartLine = theme.getPropertyValue('--report-chart-line').trim();
        const chartPoint = theme.getPropertyValue('--report-chart-point').trim();
        const values = state.salesChart.values.map(Number);
        const labels = state.salesChart.labels;
        const fullLabels = state.salesChart.fullLabels;
        const pad = { left: 62, right: 14, top: 18, bottom: 34 };
        const plotWidth = Math.max(1, width - pad.left - pad.right);
        const plotHeight = Math.max(1, height - pad.top - pad.bottom);
        const baseline = pad.top + plotHeight;
        const maxValue = Math.max(0, ...values);
        const step = niceStep(maxValue / 4);
        const axisMax = maxValue > 0 ? Math.max(step, Math.ceil(maxValue / step) * step) : 1;
        const lines = Math.round(axisMax / step);

        ctx.font = '11px "Segoe UI", Roboto, sans-serif';
        ctx.textAlign = 'right';
        ctx.textBaseline = 'middle';
        for (let i = 0; i <= lines; i++) {
            const y = baseline - (i / lines) * plotHeight;
            ctx.beginPath();
            ctx.moveTo(pad.left, y + 0.5);
            ctx.lineTo(width - pad.right, y + 0.5);
            ctx.strokeStyle = chartGrid;
            ctx.lineWidth = 1;
            ctx.stroke();
            ctx.fillStyle = chartAxis;
            ctx.fillText(compactMoney(i * step), pad.left - 10, y);
        }

        if (!values.length || values.every((value) => value === 0)) {
            salesPoints.length = 0;
            drawEmpty(ctx, width, height, 'No sales recorded in this range.');
            return;
        }

        salesPoints.length = 0;
        values.forEach((value, index) => {
            const x = values.length === 1
                ? pad.left + plotWidth / 2
                : pad.left + (index / (values.length - 1)) * plotWidth;
            const y = baseline - (value / axisMax) * plotHeight;
            salesPoints.push({ x, y, value, label: labels[index], full: fullLabels[index] });
        });

        const clampedProgress = Math.max(0, Math.min(1, progress));
        let visiblePoints = clampedProgress === 0 ? [] : salesPoints;
        if (salesPoints.length > 1 && clampedProgress > 0 && clampedProgress < 1) {
            const position = (salesPoints.length - 1) * clampedProgress;
            const lastIndex = Math.floor(position);
            const fraction = position - lastIndex;
            visiblePoints = salesPoints.slice(0, lastIndex + 1);
            if (lastIndex < salesPoints.length - 1 && fraction > 0) {
                const from = salesPoints[lastIndex];
                const to = salesPoints[lastIndex + 1];
                visiblePoints.push({
                    x: from.x + (to.x - from.x) * fraction,
                    y: from.y + (to.y - from.y) * fraction,
                });
            }
        }

        if (visiblePoints.length) {
            const fill = ctx.createLinearGradient(0, pad.top, 0, baseline);
            fill.addColorStop(0, chartFill);
            fill.addColorStop(1, chartFillEnd);
            ctx.beginPath();
            ctx.moveTo(visiblePoints[0].x, baseline);
            visiblePoints.forEach((point) => ctx.lineTo(point.x, point.y));
            ctx.lineTo(visiblePoints[visiblePoints.length - 1].x, baseline);
            ctx.closePath();
            ctx.fillStyle = fill;
            ctx.fill();

            ctx.beginPath();
            visiblePoints.forEach((point, index) => {
                if (index === 0) ctx.moveTo(point.x, point.y);
                else ctx.lineTo(point.x, point.y);
            });
            ctx.strokeStyle = chartLine;
            ctx.lineWidth = 2.5;
            ctx.lineJoin = 'round';
            ctx.stroke();

            visiblePoints.forEach((point, index) => {
                ctx.beginPath();
                ctx.arc(point.x, point.y, index === salesHover ? 5.5 : 3, 0, Math.PI * 2);
                ctx.fillStyle = index === salesHover ? chartLine : chartPoint;
                ctx.fill();
                ctx.lineWidth = 2;
                ctx.strokeStyle = chartLine;
                ctx.stroke();
            });
        }

        if (clampedProgress >= 1 && salesHover >= 0 && salesHover < salesPoints.length) {
            const point = salesPoints[salesHover];
            ctx.beginPath();
            ctx.setLineDash([4, 4]);
            ctx.moveTo(point.x, pad.top);
            ctx.lineTo(point.x, baseline);
            ctx.strokeStyle = chartLine;
            ctx.lineWidth = 1;
            ctx.stroke();
            ctx.setLineDash([]);
        }

        ctx.font = '10px "Segoe UI", Roboto, sans-serif';
        ctx.fillStyle = chartAxis;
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

    const donutHits = {};

    function drawDonut(canvasId, items, total, key, emptyMessage, progress = chartProgress) {
        const canvas = document.getElementById(canvasId);
        if (!canvas) return;

        const { ctx, width, height } = prepareCanvas(canvas);
        const geometry = { cx: width / 2, cy: height / 2, radius: Math.min(width, height) / 2 - 14, lineWidth: 24 };
        const hits = [];
        const clampedProgress = Math.max(0, Math.min(1, progress));
        const chartEmpty = getComputedStyle(document.querySelector('.reports-page'))
            .getPropertyValue('--report-chart-empty').trim();
        donutHits[key] = { hits, geometry, progress: clampedProgress };

        if (!total || !items.length) {
            ctx.beginPath();
            ctx.arc(geometry.cx, geometry.cy, geometry.radius, -Math.PI / 2, -Math.PI / 2 + Math.PI * 2 * clampedProgress);
            ctx.strokeStyle = chartEmpty;
            ctx.lineWidth = geometry.lineWidth;
            ctx.stroke();
            drawEmpty(ctx, width, height, emptyMessage);
            return;
        }

        let start = -Math.PI / 2;
        let remainingSweep = Math.PI * 2 * clampedProgress;
        items.forEach((item) => {
            if (!item.value) return;
            const fullSweep = (item.value / total) * Math.PI * 2;
            const sweep = Math.min(fullSweep, remainingSweep);
            if (sweep > 0) {
                const inset = Math.min(0.02, sweep / 4);
                ctx.beginPath();
                ctx.arc(geometry.cx, geometry.cy, geometry.radius, start + inset, start + sweep - inset);
                ctx.strokeStyle = item.color;
                ctx.lineWidth = geometry.lineWidth;
                ctx.stroke();
                hits.push({ start, end: start + sweep, item });
            }
            start += sweep;
            remainingSweep -= sweep;
        });
    }

    function handleDonutHover(key, canvasId, tooltipId, event, formatter) {
        const canvas = document.getElementById(canvasId);
        const data = donutHits[key];
        if (!canvas || !data || data.progress < 1 || !data.hits.length) return;

        const bounds = canvas.getBoundingClientRect();
        const dx = event.clientX - bounds.left - data.geometry.cx;
        const dy = event.clientY - bounds.top - data.geometry.cy;
        const distance = Math.sqrt(dx * dx + dy * dy);
        const inner = data.geometry.radius - data.geometry.lineWidth / 2 - 4;
        const outer = data.geometry.radius + data.geometry.lineWidth / 2 + 4;

        if (distance < inner || distance > outer) {
            hideTooltip(tooltipId);
            return;
        }

        let angle = Math.atan2(dy, dx);
        if (angle < -Math.PI / 2) angle += Math.PI * 2;
        const hit = data.hits.find((segment) => angle >= segment.start && angle < segment.end);
        if (!hit) {
            hideTooltip(tooltipId);
            return;
        }

        showTooltip(tooltipId, canvas, event.clientX - bounds.left, event.clientY - bounds.top, hit.item.tooltipLabel, formatter(hit.item));
    }

    const drinkBars = [];

    function drawTopDrinks(progress = chartProgress) {
        const canvas = document.getElementById('topDrinksChart');
        if (!canvas) return;

        const items = state.topDrinks;
        canvas.style.height = '300px';

        const { ctx, width, height } = prepareCanvas(canvas);
        const theme = getComputedStyle(document.querySelector('.reports-page'));
        const chartGrid = theme.getPropertyValue('--report-chart-grid').trim();
        const chartAxis = theme.getPropertyValue('--report-chart-axis').trim();
        const chartTrack = theme.getPropertyValue('--report-chart-track').trim();
        const chartBar = theme.getPropertyValue('--report-chart-bar').trim();
        drinkBars.length = 0;

        if (!items.length) {
            drawEmpty(ctx, width, height, 'No drink sales recorded in this range.');
            return;
        }

        const pad = { left: 48, right: 14, top: 18, bottom: 54 };
        const plotWidth = Math.max(1, width - pad.left - pad.right);
        const plotHeight = Math.max(1, height - pad.top - pad.bottom);
        const baseline = pad.top + plotHeight;
        const max = Math.max(...items.map((item) => Number(item.qty)), 0);
        const step = max <= 50 ? 10 : 25;
        const axisMax = max <= 50 ? 50 : Math.max(100, Math.ceil(max / step) * step);
        const tickCount = axisMax / step;
        const groupWidth = plotWidth / items.length;
        const barWidth = Math.min(34, groupWidth * 0.58);
        const clampedProgress = Math.max(0, Math.min(1, progress));

        ctx.font = '10px "Segoe UI", Roboto, sans-serif';
        ctx.textAlign = 'right';
        ctx.textBaseline = 'middle';
        for (let tick = 0; tick <= tickCount; tick++) {
            const value = tick * step;
            const y = baseline - (value / axisMax) * plotHeight;
            ctx.beginPath();
            ctx.moveTo(pad.left, y + 0.5);
            ctx.lineTo(width - pad.right, y + 0.5);
            ctx.strokeStyle = chartGrid;
            ctx.lineWidth = 1;
            ctx.stroke();
            ctx.fillStyle = chartAxis;
            ctx.fillText(String(value), pad.left - 8, y);
        }

        ctx.font = '11px "Segoe UI", Roboto, sans-serif';
        items.forEach((item, index) => {
            const centerX = pad.left + groupWidth * (index + 0.5);
            const barHeight = (Number(item.qty) / axisMax) * plotHeight * clampedProgress;
            const x = centerX - barWidth / 2;
            const y = baseline - barHeight;

            ctx.fillStyle = chartTrack;
            ctx.fillRect(x, pad.top, barWidth, plotHeight);
            if (barHeight > 0) {
                ctx.fillStyle = chartBar;
                ctx.fillRect(x, y, barWidth, barHeight);
            }

            if (clampedProgress >= 1) {
                ctx.fillStyle = chartAxis;
                ctx.textAlign = 'center';
                ctx.textBaseline = 'bottom';
                ctx.fillText(String(item.qty), centerX, Math.max(pad.top + 10, y - 4));
            }

            ctx.fillStyle = chartAxis;
            ctx.textAlign = 'center';
            ctx.textBaseline = 'top';
            let label = item.name;
            const labelMaxWidth = Math.max(10, groupWidth - 4);
            while (label.length > 2 && ctx.measureText(label).width > labelMaxWidth) {
                label = label.slice(0, -2) + '…';
            }
            ctx.fillText(label, centerX, baseline + 10);

            drinkBars.push({ x, y: pad.top, width: barWidth, height: plotHeight, item });
        });
    }

    function drawCharts(progress = chartProgress, statusItems, categoryItems) {
        drawSalesTrend(progress);
        drawDonut('orderStatusChart', statusItems, state.statusTotal, 'status', 'No orders recorded in this range.', progress);
        drawTopDrinks(progress);
        drawDonut('categoryChart', categoryItems, state.categories.reduce((sum, item) => sum + item.value, 0), 'category', 'No revenue recorded in this range.', progress);
    }

    function animateCharts(statusItems, categoryItems) {
        if (chartAnimationFrame !== null) {
            window.cancelAnimationFrame(chartAnimationFrame);
            chartAnimationFrame = null;
        }
        if (chartAnimationTimer !== null) {
            window.clearTimeout(chartAnimationTimer);
            chartAnimationTimer = null;
        }

        const centers = document.querySelectorAll('.report-donut-center');
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            chartProgress = 1;
            drawCharts(1, statusItems, categoryItems);
            centers.forEach((center) => center.classList.remove('report-center-waiting', 'report-center-reveal'));
            return;
        }

        chartProgress = 0;
        centers.forEach((center) => {
            center.classList.remove('report-center-reveal');
            center.classList.add('report-center-waiting');
        });
        drawCharts(0, statusItems, categoryItems);

        chartAnimationTimer = window.setTimeout(() => {
            chartAnimationTimer = null;
            const duration = 950;
            const startedAt = performance.now();
            const frame = (now) => {
                const rawProgress = Math.min(1, (now - startedAt) / duration);
                chartProgress = 1 - Math.pow(1 - rawProgress, 3);
                drawCharts(chartProgress, statusItems, categoryItems);

                if (rawProgress < 1) {
                    chartAnimationFrame = window.requestAnimationFrame(frame);
                    return;
                }

                chartAnimationFrame = null;
                centers.forEach((center) => {
                    center.classList.remove('report-center-waiting');
                    center.classList.add('report-center-reveal');
                });
            };
            chartAnimationFrame = window.requestAnimationFrame(frame);
        }, 3000);
    }

    function renderAll(animate = false) {
        renderStatusLegend();
        renderCategoryLegend();
        document.querySelectorAll('[data-report-range]').forEach((element) => {
            element.textContent = state.rangeLabel;
        });

        const statusItems = state.statuses.map((status) => ({
            value: status.value,
            color: status.color,
            tooltipLabel: status.label,
        }));
        const categoryItems = state.categories.map((category) => ({
            value: category.value,
            color: category.color,
            tooltipLabel: category.name,
            category,
        }));

        if (animate) {
            animateCharts(statusItems, categoryItems);
        } else {
            if (chartAnimationTimer !== null) {
                window.clearTimeout(chartAnimationTimer);
                chartAnimationTimer = null;
            }
            if (chartAnimationFrame !== null) {
                window.cancelAnimationFrame(chartAnimationFrame);
                chartAnimationFrame = null;
            }
            chartProgress = 1;
            drawCharts(1, statusItems, categoryItems);
            document.querySelectorAll('.report-donut-center').forEach((center) => {
                center.classList.remove('report-center-waiting', 'report-center-reveal');
            });
        }

        hideTooltip('salesTrendTooltip');
        hideTooltip('topDrinksTooltip');
        hideTooltip('orderStatusTooltip');
        hideTooltip('categoryTooltip');
    }

    function stateParams() {
        const params = { period: state.period };
        if (state.period === 'custom') {
            params.start = state.startText;
            params.end = state.endText;
        }
        return params;
    }

    function setActivePeriod(period) {
        document.querySelectorAll('[data-period]').forEach((button) => {
            const active = button.dataset.period === period;
            button.classList.toggle('active', active);
            button.setAttribute('aria-pressed', active ? 'true' : 'false');
        });
    }

    function setCustomRangeOpen(range, isOpen) {
        if (isOpen) {
            range.hidden = false;
            range.removeAttribute('inert');
            range.removeAttribute('aria-hidden');
            range.classList.remove('is-closing');
            return;
        }
        if (range.hidden || range.classList.contains('is-closing')) return;

        range.setAttribute('inert', '');
        range.setAttribute('aria-hidden', 'true');
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            range.hidden = true;
            return;
        }
        range.classList.add('is-closing');
    }

    async function refresh(params, animate = false) {
        const token = ++requestToken;
        const query = new URLSearchParams(params).toString();
        try {
            const response = await fetch((window.TRIPPERS_BASE || '') + 'admin/reports/data?' + query, {
                headers: { Accept: 'application/json' },
            });
            if (!response.ok || token !== requestToken) return;
            const next = await response.json();
            if (token !== requestToken || !next || !next.salesChart) return;
            state = next;
            setActivePeriod(state.period);
            salesHover = -1;
            renderAll(animate);

            try {
                const queryParams = new URLSearchParams(stateParams()).toString();
                window.history.replaceState(null, '', '?' + queryParams);
            } catch (error) {}
        } catch (error) {
            // Keep the last known good data when a refresh fails.
        }
    }

    const salesCanvas = document.getElementById('salesTrendChart');
    if (salesCanvas) {
        salesCanvas.addEventListener('mousemove', (event) => {
            if (chartProgress < 1) {
                hideTooltip('salesTrendTooltip');
                return;
            }
            if (!salesPoints.length) return;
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
            if (nearest !== salesHover) {
                salesHover = nearest;
                drawSalesTrend();
            }
            if (nearest >= 0) {
                const point = salesPoints[nearest];
                showTooltip('salesTrendTooltip', salesCanvas, point.x, point.y, point.full || point.label, money(point.value));
            } else {
                hideTooltip('salesTrendTooltip');
            }
        });
        salesCanvas.addEventListener('mouseleave', () => {
            salesHover = -1;
            hideTooltip('salesTrendTooltip');
            drawSalesTrend();
        });
    }

    const drinksCanvas = document.getElementById('topDrinksChart');
    if (drinksCanvas) {
        drinksCanvas.addEventListener('mousemove', (event) => {
            if (chartProgress < 1) {
                hideTooltip('topDrinksTooltip');
                return;
            }
            const bounds = drinksCanvas.getBoundingClientRect();
            const x = event.clientX - bounds.left;
            const y = event.clientY - bounds.top;
            const hit = drinkBars.find((bar) => x >= bar.x && x <= bar.x + bar.width && y >= bar.y && y <= bar.y + bar.height);
            if (hit) {
                showTooltip('topDrinksTooltip', drinksCanvas, x, y, hit.item.name, hit.item.qty + ' sold');
            } else {
                hideTooltip('topDrinksTooltip');
            }
        });
        drinksCanvas.addEventListener('mouseleave', () => hideTooltip('topDrinksTooltip'));
    }

    const statusCanvas = document.getElementById('orderStatusChart');
    if (statusCanvas) {
        statusCanvas.addEventListener('mousemove', (event) => handleDonutHover('status', 'orderStatusChart', 'orderStatusTooltip', event, (item) => item.value + ' orders'));
        statusCanvas.addEventListener('mouseleave', () => hideTooltip('orderStatusTooltip'));
    }

    const categoryCanvas = document.getElementById('categoryChart');
    if (categoryCanvas) {
        categoryCanvas.addEventListener('mousemove', (event) => handleDonutHover('category', 'categoryChart', 'categoryTooltip', event, (item) => item.category.revenueText + ' · ' + item.category.percent + '%'));
        categoryCanvas.addEventListener('mouseleave', () => hideTooltip('categoryTooltip'));
    }

    const customRange = document.querySelector('[data-custom-range]');
    if (customRange) {
        const finishRangeClose = (event) => {
            if (event.target !== customRange || !customRange.classList.contains('is-closing')) return;
            customRange.hidden = true;
            customRange.classList.remove('is-closing');
        };
        customRange.addEventListener('animationend', finishRangeClose);
        customRange.addEventListener('animationcancel', finishRangeClose);
    }

    document.querySelectorAll('[data-period]').forEach((button) => {
        button.addEventListener('click', (event) => {
            event.preventDefault();
            const period = button.dataset.period;
            if (!period) return;
            const range = document.querySelector('[data-custom-range]');
            if (period === 'custom') {
                if (!range) return;
                const isOpen = !range.hidden && !range.classList.contains('is-closing');
                setCustomRangeOpen(range, !isOpen);
                button.setAttribute('aria-expanded', !isOpen ? 'true' : 'false');
                if (!isOpen) {
                    setActivePeriod(period);
                } else if (state.period !== 'custom') {
                    setActivePeriod(state.period);
                }
                return;
            }
            setActivePeriod(period);
            if (range) setCustomRangeOpen(range, false);
            document.querySelector('.report-calendar-toggle')?.setAttribute('aria-expanded', 'false');
            refresh({ period }, true);
        });
    });

    const applyButton = document.querySelector('[data-apply-range]');
    if (applyButton) {
        applyButton.addEventListener('click', () => {
            const start = document.querySelector('[data-range-start]')?.value;
            const end = document.querySelector('[data-range-end]')?.value;
            if (!start || !end) return;
            refresh({ period: 'custom', start, end }, true);
        });
    }

    let resizeFrame = null;
    window.addEventListener('resize', () => {
        if (resizeFrame) window.cancelAnimationFrame(resizeFrame);
        resizeFrame = window.requestAnimationFrame(renderAll);
    });

    const themeObserver = new MutationObserver(() => {
        const statusItems = state.statuses.map((status) => ({
            value: status.value,
            color: status.color,
            tooltipLabel: status.label,
        }));
        const categoryItems = state.categories.map((category) => ({
            value: category.value,
            color: category.color,
            tooltipLabel: category.name,
            category,
        }));
        drawCharts(chartProgress, statusItems, categoryItems);
    });
    themeObserver.observe(document.documentElement, {
        attributes: true,
        attributeFilter: ['data-theme'],
    });

    renderAll(true);
    window.setInterval(() => {
        if (!document.hidden) refresh(stateParams());
    }, 30000);
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) refresh(stateParams());
    });
})();
