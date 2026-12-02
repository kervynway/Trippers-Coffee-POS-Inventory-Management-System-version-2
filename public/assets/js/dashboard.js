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

    const ARROW = { down: '↓', flat: '→', up: '↑' };
    let requestToken = 0;
    let hoverIndex = -1;
    let chartAnimationFrame = null;
    let chartAnimationTimer = null;
    let salesProgress = 1;
    let donutProgress = 1;

    const money = (value) => '₱' + Number(value || 0).toLocaleString('en-US', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });

    const compactMoney = (value) => {
        if (value >= 1000000) return '₱' + (value / 1000000).toFixed(1) + 'm';
        if (value >= 10000) return '₱' + (value / 1000).toFixed(0) + 'k';
        return '₱' + Math.round(value).toLocaleString('en-US');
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
            element.textContent = data.periodCaption || data.periodLabel.toLowerCase();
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

    function drawSales(progress = salesProgress) {
        const canvas = document.getElementById('salesChart');
        if (!canvas) return;

        const { ctx, width, height } = prepareCanvas(canvas);
        const theme = getComputedStyle(document.querySelector('.dashboard-page'));
        const chartGrid = theme.getPropertyValue('--dash-chart-grid').trim();
        const chartAxis = theme.getPropertyValue('--dash-chart-axis').trim();
        const chartFill = theme.getPropertyValue('--dash-chart-fill').trim();
        const chartFillEnd = theme.getPropertyValue('--dash-chart-fill-end').trim();
        const chartPoint = theme.getPropertyValue('--dash-chart-point').trim();
        const chartLine = theme.getPropertyValue('--dash-chart-line').trim();
        const values = state.chart.values.map(Number);
        const labels = state.chart.labels;
        const fullLabels = state.chart.fullLabels;
        const pad = { left: 62, right: 14, top: 18, bottom: 34 };
        const plotWidth = Math.max(1, width - pad.left - pad.right);
        const plotHeight = Math.max(1, height - pad.top - pad.bottom);
        const baseline = pad.top + plotHeight;

        const maxValue = Math.max(0, ...values, Number(state.chart.scaleMax) || 0);
        let axisMax;
        let ticks;
        if (maxValue <= 500) {
            axisMax = 500;
            ticks = [0, 100, 200, 300, 400, 500];
        } else if (maxValue <= 1000) {
            axisMax = 1000;
            ticks = [0, 250, 500, 750, 1000];
        } else if (maxValue <= 3000) {
            const step = 250;
            axisMax = Math.ceil(maxValue / step) * step;
            ticks = Array.from({ length: axisMax / step + 1 }, (_, index) => index * step);
        } else {
            const step = niceStep(maxValue / 8);
            axisMax = Math.max(step, Math.ceil(maxValue / step) * step);
            ticks = Array.from({ length: Math.round(axisMax / step) + 1 }, (_, index) => index * step);
        }

        ctx.font = '11px "Segoe UI", Roboto, sans-serif';
        ctx.textAlign = 'right';
        ctx.textBaseline = 'middle';
        ticks.forEach((tick) => {
            const y = baseline - (tick / axisMax) * plotHeight;
            ctx.beginPath();
            ctx.moveTo(pad.left, y + 0.5);
            ctx.lineTo(width - pad.right, y + 0.5);
            ctx.strokeStyle = chartGrid;
            ctx.lineWidth = 1;
            ctx.stroke();
            ctx.fillStyle = chartAxis;
            ctx.fillText(compactMoney(tick), pad.left - 10, y);
        });

        salesPoints.length = 0;
        values.forEach((value, index) => {
            const x = values.length === 1
                ? pad.left + plotWidth / 2
                : pad.left + (index / (values.length - 1)) * plotWidth;
            const y = baseline - (Math.min(value, axisMax) / axisMax) * plotHeight;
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
                ctx.arc(point.x, point.y, index === hoverIndex ? 5.5 : 3, 0, Math.PI * 2);
                ctx.fillStyle = index === hoverIndex ? chartLine : chartPoint;
                ctx.fill();
                ctx.lineWidth = 2;
                ctx.strokeStyle = chartLine;
                ctx.stroke();
            });
        }

        if (clampedProgress >= 1 && hoverIndex >= 0 && hoverIndex < salesPoints.length) {
            const point = salesPoints[hoverIndex];
            ctx.beginPath();
            ctx.setLineDash([4, 4]);
            ctx.moveTo(point.x, pad.top);
            ctx.lineTo(point.x, baseline);
            ctx.strokeStyle = chartLine;
            ctx.globalAlpha = 0.45;
            ctx.lineWidth = 1;
            ctx.stroke();
            ctx.setLineDash([]);
            ctx.globalAlpha = 1;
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

    function drawDonut(progress = donutProgress) {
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
        const clampedProgress = Math.max(0, Math.min(1, progress));

        if (!total || !segments.length) {
            ctx.beginPath();
            ctx.arc(centerX, centerY, radius, -Math.PI / 2, -Math.PI / 2 + Math.PI * 2 * clampedProgress);
            ctx.strokeStyle = getComputedStyle(document.querySelector('.dashboard-page'))
                .getPropertyValue('--dash-chart-empty').trim();
            ctx.stroke();
            return;
        }

        let start = -Math.PI / 2;
        let remainingSweep = Math.PI * 2 * clampedProgress;
        segments.forEach((status) => {
            const fullSweep = (Number(status.value) / total) * Math.PI * 2;
            const sweep = Math.min(fullSweep, remainingSweep);
            if (sweep > 0) {
                const inset = Math.min(0.02, sweep / 4);
                ctx.beginPath();
                ctx.arc(centerX, centerY, radius, start + inset, start + sweep - inset);
                ctx.strokeStyle = status.color;
                ctx.stroke();
            }
            start += sweep;
            remainingSweep -= sweep;
        });
    }

    function resetChartsForAnimation() {
        drawSales(0);
        drawDonut(0);
        const tooltip = document.getElementById('salesTooltip');
        if (tooltip) tooltip.hidden = true;
    }

    function animateCharts() {
        if (chartAnimationFrame !== null) {
            window.cancelAnimationFrame(chartAnimationFrame);
            chartAnimationFrame = null;
        }
        if (chartAnimationTimer !== null) {
            window.clearTimeout(chartAnimationTimer);
            chartAnimationTimer = null;
        }

        const center = document.querySelector('.dash-donut-center');
        const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (prefersReducedMotion) {
            salesProgress = 1;
            donutProgress = 1;
            drawSales();
            drawDonut();
            center?.classList.remove('dash-center-waiting', 'dash-center-reveal');
            return;
        }

        salesProgress = 0;
        donutProgress = 0;
        if (center) {
            center.classList.remove('dash-center-reveal');
            center.classList.add('dash-center-waiting');
        }
        resetChartsForAnimation();

        chartAnimationTimer = window.setTimeout(() => {
            chartAnimationTimer = null;
            const duration = 950;
            const startedAt = performance.now();
            const frame = (now) => {
                const rawProgress = Math.min(1, (now - startedAt) / duration);
                const progress = 1 - Math.pow(1 - rawProgress, 3);
                salesProgress = progress;
                donutProgress = progress;
                drawSales(progress);
                drawDonut(progress);

                if (rawProgress < 1) {
                    chartAnimationFrame = window.requestAnimationFrame(frame);
                    return;
                }

                chartAnimationFrame = null;
                if (center) {
                    center.classList.remove('dash-center-waiting');
                    center.classList.add('dash-center-reveal');
                }
            };
            chartAnimationFrame = window.requestAnimationFrame(frame);
        }, 3000);
    }

    function renderAll(animate = false) {
        renderCards(state);
        renderLegend(state);
        renderTopDrinks(state);
        renderLowStock(state);
        if (animate) {
            animateCharts();
        } else {
            if (chartAnimationTimer !== null) {
                window.clearTimeout(chartAnimationTimer);
                chartAnimationTimer = null;
            }
            if (chartAnimationFrame !== null) {
                window.cancelAnimationFrame(chartAnimationFrame);
                chartAnimationFrame = null;
            }
            salesProgress = 1;
            donutProgress = 1;
            drawSales();
            drawDonut();
            document.querySelector('.dash-donut-center')?.classList.remove('dash-center-waiting', 'dash-center-reveal');
        }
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

    async function refresh(period, animate = false, manual = false) {
        const token = ++requestToken;
        const refreshButton = document.getElementById('dashboardRefresh');
        const refreshLabel = refreshButton?.querySelector('[data-refresh-label]');
        const refreshStatus = document.getElementById('dashboardRefreshStatus');
        if (manual && refreshButton) {
            refreshButton.disabled = true;
            refreshButton.classList.add('is-loading');
            if (refreshLabel) refreshLabel.textContent = 'Refreshing…';
            if (refreshStatus) refreshStatus.textContent = 'Refreshing dashboard data.';
        }

        try {
            const base = window.TRIPPERS_BASE || '';
            const response = await fetch(base + 'dashboard/data?period=' + encodeURIComponent(period), {
                headers: { Accept: 'application/json' },
            });
            if (!response.ok) throw new Error('Dashboard refresh failed with HTTP ' + response.status + '.');
            const next = await response.json();
            if (token !== requestToken || !next || !next.chart) return;
            state = next;
            hoverIndex = -1;
            renderAll(animate);
            if (animate) playEntrance();
            if (manual && refreshStatus) refreshStatus.textContent = 'Dashboard data refreshed.';
        } catch (error) {
            if (manual && refreshStatus) refreshStatus.textContent = 'Refresh failed. The last displayed data is unchanged.';
        } finally {
            if (manual && refreshButton) {
                refreshButton.disabled = false;
                refreshButton.classList.remove('is-loading');
                if (refreshLabel) refreshLabel.textContent = 'Refresh';
                if (refreshStatus && refreshStatus.textContent === 'Refreshing dashboard data.') {
                    refreshStatus.textContent = 'Dashboard refresh stopped.';
                }
            }
        }
    }

    const refreshButton = document.getElementById('dashboardRefresh');
    refreshButton?.addEventListener('click', () => refresh(state.period, true, true));

    const salesCanvas = document.getElementById('salesChart');
    if (salesCanvas) {
        salesCanvas.addEventListener('mousemove', (event) => {
            if (salesProgress < 1) return;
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

    const themeObserver = new MutationObserver(() => {
        drawSales();
        drawDonut();
    });
    themeObserver.observe(document.documentElement, {
        attributes: true,
        attributeFilter: ['data-theme'],
    });

    renderAll(true);
    playEntrance();
    bindPeriods();
    window.setInterval(() => {
        if (!document.hidden) refresh(state.period);
    }, 30000);
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) refresh(state.period);
    });
})();
